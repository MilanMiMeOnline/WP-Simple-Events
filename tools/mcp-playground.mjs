import { strict as assert } from 'node:assert';
import { spawn } from 'node:child_process';
import { createHash, randomBytes, randomUUID } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { cp, glob, mkdtemp, open, readFile, rm, writeFile } from 'node:fs/promises';
import { createRequire } from 'node:module';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve( dirname( fileURLToPath( import.meta.url ) ), '..' );
const adapters = JSON.parse( readFileSync( join( root, 'tools/mcp-adapter.json' ), 'utf8' ) );
const requestedAdapter = process.env.WPSE_MCP_ADAPTER_VERSION ?? adapters.default;
const adapter = adapters.releases.find( ( release ) => release.version === requestedAdapter );
assert.ok( adapter, 'Select an explicitly qualified MCP Adapter version.' );
const directory = await mkdtemp( join( tmpdir(), 'mime-mcp-qualification-' ) );
process.stdout.write( 'Qualifying WordPress MCP Adapter ' + adapter.version + '\n' );
const token = randomBytes( 32 ).toString( 'hex' );
const port = Number( process.env.WPSE_MCP_PORT ?? 8892 );
assert.ok( Number.isInteger( port ) && port >= 1024 && port <= 65535 );
const base = `http://127.0.0.1:${ port }`;
const keep = process.argv.includes( '--keep' );
const core = process.env.WPSE_MCP_CORE ?? 'WordPress/WordPress#7.2';
const runtime = process.env.WPSE_MCP_RUNTIME ?? 'playground';
assert.ok( [ 'playground', 'docker' ].includes( runtime ) );
const environment = { ...process.env, WP_ENV_HOME: join( directory, 'wp-env' ) };
const wpEnv = join( root, 'node_modules/.bin/wp-env' );
assert.ok( ! keep || runtime === 'playground', 'Only the loopback Playground demo may be retained.' );
let retained = false;
let dockerStarted = false;
const executable = join( dirname( createRequire( import.meta.url ).resolve( '@wp-playground/cli/package.json' ) ), 'wp-playground.js' );
let server;
let serverError;
const sessions = new Map();

/**
 * Wait for blueprint completion without sending HTTP into a half-installed site.
 * wp-env's HTTP-only readiness can race core/plugin setup (observed DB errors).
 * @param {string} logPath Private server log.
 */
async function ready( logPath ) {
	const deadline = Date.now() + 120000;
	while ( Date.now() < deadline ) {
		if ( serverError ) {
			throw serverError;
		}
		assert.equal( server.exitCode, null, `Playground exited during setup; inspect ${ logPath }.` );
		const log = await readFile( logPath, 'utf8' );
		assert.ok( ! log.includes( 'Error when executing the blueprint' ), `Playground setup failed; inspect ${ logPath }.` );
		if ( log.includes( 'Ready! WordPress is running on' ) ) {
			const response = await fetch( base, { headers: { Connection: 'close' }, signal: AbortSignal.timeout( 10000 ) } );
			assert.equal( response.status, 200, 'WordPress health check failed.' );
			await response.text();
			return;
		}
		await new Promise( ( resolveWait ) => setTimeout( resolveWait, 250 ) );
	}
	throw new Error( `Playground setup did not complete; inspect ${ logPath }.` );
}

/**
 * Execute a fixed local test command without shell interpolation.
 * @param {string}   command       Test input.
 * @param {string[]} args          Test input.
 * @param {boolean}  ignoreFailure Test input.
 */
function run( command, args, ignoreFailure = false ) {
	return new Promise( ( resolveCommand, reject ) => {
		const child = spawn( command, args, { cwd: directory, env: environment, stdio: 'inherit' } );
		child.once( 'error', reject );
		child.once( 'exit', ( code ) => code === 0 || ignoreFailure ? resolveCommand() : reject( new Error( `${ command } failed (${ code }).` ) ) );
	} );
}

/**
 * Authenticated local fixture controls, unavailable outside this disposable site.
 * @param {string} action Test input.
 */
async function control( action ) {
	const response = await fetch( `${ base }/wp-json/wpse-mcp-test/v1/control`, {
		method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Wpse-Test': token, Connection: 'close' },
		body: JSON.stringify( { action } ), signal: AbortSignal.timeout( 120000 ),
	} );
	const data = await response.json();
	assert.equal( response.ok, true, data?.message ?? 'Fixture request failed.' );
	return data;
}

/**
 * Send a real MCP HTTP request using the selected limited account.
 * @param {string} method        Test input.
 * @param {Object} params        Test input.
 * @param {string} authorization Test input.
 * @param {string} route         Test input.
 */
async function rpc( method, params, authorization, route = 'wpse-mcp/v1/events' ) {
	const response = await fetch( `${ base }/wp-json/${ route }`, {
		method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream', Connection: 'close', 'MCP-Protocol-Version': '2025-11-25', ...( authorization ? { Authorization: authorization } : {} ), ...( method !== 'initialize' && sessions.has( route ) ? { 'Mcp-Session-Id': sessions.get( route ) } : {} ) },
		body: JSON.stringify( { jsonrpc: '2.0', ...( method.startsWith( 'notifications/' ) ? {} : { id: randomUUID() } ), method, params } ), signal: AbortSignal.timeout( 60000 ),
	} );
	if ( response.headers.has( 'mcp-session-id' ) ) {
		sessions.set( route, response.headers.get( 'mcp-session-id' ) );
	}
	const text = await response.text();
	return { status: response.status, body: text ? JSON.parse( text ) : {} };
}

/**
 * Extract a tool result without accepting protocol or application errors.
 * @param {Object} response Test input.
 */
function result( response ) {
	assert.equal( response.status, 200, JSON.stringify( response.body ) );
	assert.equal( response.body.error, undefined, JSON.stringify( response.body ) );
	assert.notEqual( response.body.result?.isError, true, JSON.stringify( response.body.result ) );
	const value = response.body.result;
	return value.structuredContent ?? JSON.parse( value.content[ 0 ].text );
}

try {
	const archive = join( directory, 'adapter.zip' );
	if ( process.env.WPSE_MCP_ADAPTER_ZIP ) {
		await writeFile( archive, await readFile( process.env.WPSE_MCP_ADAPTER_ZIP ) );
	} else {
		const response = await fetch( adapter.url, { signal: AbortSignal.timeout( 60000 ) } );
		assert.equal( response.ok, true, 'Official adapter download failed.' );
		await writeFile( archive, Buffer.from( await response.arrayBuffer() ) );
	}
	assert.equal( createHash( 'sha256' ).update( await readFile( archive ) ).digest( 'hex' ), adapter.sha256, 'Adapter package checksum mismatch.' );
	await run( 'unzip', [ '-q', archive, '-d', directory ] );
	const config = JSON.parse( readFileSync( join( root, '.wp-env.json' ), 'utf8' ) );
	config.core = core;
	config.port = port;
	config.plugins = [ process.env.WPSE_MCP_PLUGIN_PATH ?? join( root, '.release/mime-simple-events-calendar' ), join( directory, 'mcp-adapter' ), join( root, 'tests/Mcp/fixtures/wpse-mcp-fixtures' ) ];
	if ( keep ) {
		const snapshot = join( directory, 'mime-simple-events-calendar' );
		await cp( config.plugins[ 0 ], snapshot, { recursive: true } );
		config.plugins[ 0 ] = snapshot;
	}
	config.config = { ...config.config, WP_HOME: base, WP_SITEURL: base, WPSE_MCP_TEST_TOKEN: token };
	if ( runtime === 'docker' ) {
		await writeFile( join( directory, '.wp-env.json' ), JSON.stringify( config ), { mode: 0o600 } );
		dockerStarted = true;
		await run( wpEnv, [ 'start' ] );
	} else {
		const version = core.replace( /^WordPress\/WordPress#/, '' );
		assert.match( version, /^\d+\.\d+(?:\.\d+)?$/, 'Use an explicit WordPress release.' );
		const slugs = [ 'mime-simple-events-calendar', 'mcp-adapter', 'wpse-mcp-fixtures' ];
		const blueprint = {
			preferredVersions: { php: '8.2', wp: version },
			steps: [
				{ step: 'defineWpConfigConsts', consts: config.config },
				{ step: 'login', username: 'admin', password: 'password' },
				...slugs.map( ( slug ) => ( { step: 'activatePlugin', pluginPath: `/wordpress/wp-content/plugins/${ slug }` } ) ),
			],
		};
		const blueprintPath = join( directory, 'blueprint.json' );
		const logPath = join( directory, 'playground.log' );
		await writeFile( blueprintPath, JSON.stringify( blueprint ), { mode: 0o600 } );
		const log = await open( logPath, 'w', 0o600 );
		server = spawn( process.execPath, [ '--import', join( root, 'tools/mcp-loopback.mjs' ), executable, 'server', '--port', String( port ), '--php', '8.2', '--wp', version, '--blueprint', blueprintPath, '--workers=1', ...config.plugins.flatMap( ( path, index ) => [ '--mount-dir', path, `/wordpress/wp-content/plugins/${ slugs[ index ] }` ] ) ], { cwd: directory, env: environment, detached: true, stdio: [ 'ignore', log.fd, log.fd ] } );
		server.once( 'error', ( error ) => {
			serverError = error;
		} );
		server.unref();
		await log.close();
		await writeFile( join( directory, 'server.pid' ), String( server.pid ), { mode: 0o600 } );
		process.stdout.write( `MCP test environment: ${ directory }\n` );
		await ready( logPath );
	}
	process.stdout.write( 'Seeding the limited MCP test account.\n' );
	const fixture = await control( 'seed' );
	assert.ok( fixture.admin_password.length >= 32, 'Administrator password rotation failed.' );
	process.stdout.write( 'Testing MCP initialization.\n' );
	const authorization = `Basic ${ Buffer.from( `${ fixture.username }:${ fixture.password }` ).toString( 'base64' ) }`;
	const initialized = await rpc( 'initialize', { protocolVersion: '2025-11-25', capabilities: {}, clientInfo: { name: 'mime-qualification', version: '1.0.0' } }, authorization );
	assert.equal( initialized.status, 200, JSON.stringify( initialized.body ) );
	assert.equal( initialized.body.result.protocolVersion, '2025-11-25' );
	await rpc( 'notifications/initialized', {}, authorization );
	const listed = await rpc( 'tools/list', {}, authorization );
	assert.equal( listed.status, 200, JSON.stringify( listed.body ) );
	const names = listed.body.result.tools.map( ( tool ) => tool.name ).sort();
	assert.deepEqual( names, [ 'create-draft', 'get-context', 'get-event', 'list-terms', 'publish-event', 'search-events', 'update-event' ].map( ( name ) => 'wpse-events-' + name ) );
	process.stdout.write( `MCP tools: ${ names.join( ', ' ) }\n` );
	const toolName = ( suffix ) => {
		const matches = names.filter( ( name ) => name.endsWith( suffix ) );
		assert.equal( matches.length, 1 );
		return matches[ 0 ];
	};
	const context = result( await rpc( 'tools/call', { name: toolName( 'get-context' ), arguments: {} }, authorization ) );
	assert.equal( context.data.timezone, 'Europe/Brussels' );
	assert.match( context.data.new_request_id, /^\d{4}-\d{2}-\d{2}:[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/ );
	const input = { request_id: context.data.new_request_id, title: 'MCP protocol event', all_day: false, start_local: '2026-12-12T19:00', description: 'Protocol fixture', timezone: 'Europe/Brussels' };
	const invalid = await rpc( 'tools/call', { name: toolName( 'create-draft' ), arguments: { ...input, all_day: 'false' } }, authorization );
	assert.ok( invalid.body.error || invalid.body.result?.isError, 'A text value for all_day was accepted.' );
	const created = result( await rpc( 'tools/call', { name: toolName( 'create-draft' ), arguments: input }, authorization ) );
	assert.equal( created.data.event.publication_status, 'draft' );
	assert.equal( created.data.event.end_local, '' );
	const read = result( await rpc( 'tools/call', { name: toolName( 'get-event' ), arguments: { id: created.data.event.id } }, authorization ) );
	assert.equal( read.data.id, created.data.event.id );
	const published = result( await rpc( 'tools/call', { name: toolName( 'search-events' ), arguments: { scope: 'published' } }, authorization ) );
	assert.deepEqual( published.data.items.map( ( item ) => item.id ), [ fixture.public ] );
	const own = result( await rpc( 'tools/call', { name: toolName( 'search-events' ), arguments: { scope: 'own_drafts' } }, authorization ) );
	assert.deepEqual( own.data.items.map( ( item ) => item.id ), [ created.data.event.id ] );
	const terms = result( await rpc( 'tools/call', { name: toolName( 'list-terms' ), arguments: { taxonomy: 'category' } }, authorization ) );
	assert.equal( terms.data.items[ 0 ].id, fixture.category );
	assert.equal( terms.data.items[ 0 ].count, undefined );
	for ( const hidden of [ fixture.private, fixture.protected, fixture.other_draft ] ) {
		const denied = await rpc( 'tools/call', { name: toolName( 'get-event' ), arguments: { id: hidden } }, authorization );
		assert.equal( denied.body.result.isError, true, 'Protected object disclosed over MCP.' );
	}
	const concurrentInput = { ...input, request_id: `${ context.data.request_date_utc }:${ randomUUID() }`, title: 'Parallel MCP creation' };
	const concurrent = await Promise.all( [ 1, 2 ].map( () => rpc( 'tools/call', { name: toolName( 'create-draft' ), arguments: concurrentInput }, authorization ) ) );
	const successful = concurrent.filter( ( response ) => response.body.result && ! response.body.result.isError );
	assert.ok( successful.length >= 1, 'Neither concurrent create completed.' );
	const saved = result( successful[ 0 ] ).data.event.id;
	for ( const response of successful ) {
		assert.equal( result( response ).data.event.id, saved );
	}
	const parallelSearch = result( await rpc( 'tools/call', { name: toolName( 'search-events' ), arguments: { scope: 'own_drafts', search: 'Parallel MCP creation' } }, authorization ) );
	assert.deepEqual( parallelSearch.data.items.map( ( item ) => item.id ), [ saved ], 'Parallel creates produced duplicate events.' );
	const repeated = await Promise.all( [ 1, 2 ].map( () => rpc( 'tools/call', { name: toolName( 'create-draft' ), arguments: input }, authorization ) ) );
	for ( const response of repeated ) {
		assert.equal( result( response ).data.event.id, created.data.event.id );
	}
	assert.ok( [ 401, 403 ].includes( ( await rpc( 'tools/list', {}, '' ) ).status ), 'Anonymous HTTP access.' );
	assert.ok( [ 401, 403 ].includes( ( await rpc( 'tools/list', {}, 'Basic aW52YWxpZDppbnZhbGlk' ) ).status ), 'Invalid credential accepted.' );
	await rpc( 'initialize', { protocolVersion: '2025-11-25', capabilities: {}, clientInfo: { name: 'mime-qualification', version: '1.0.0' } }, authorization, 'mcp/mcp-adapter-default-server' );
	await rpc( 'notifications/initialized', {}, authorization, 'mcp/mcp-adapter-default-server' );
	const defaultTools = await rpc( 'tools/list', {}, authorization, 'mcp/mcp-adapter-default-server' );
	assert.ok( defaultTools.body.result.tools.some( ( tool ) => tool.name === 'mcp-adapter-execute-ability' ), 'Default bypass test must target a real registered tool.' );
	const defaultResult = await rpc( 'tools/call', { name: 'mcp-adapter-execute-ability', arguments: { ability_name: 'wpse-events/get-context', parameters: {} } }, authorization, 'mcp/mcp-adapter-default-server' );
	assert.ok( defaultResult.body.error || defaultResult.body.result?.isError, 'Default server bypassed private exposure.' );
	const direct = await fetch( `${ base }/wp-json/wp-abilities/v1/abilities/wpse-events/get-context/run`, { method: 'GET', headers: { Authorization: authorization } } );
	assert.ok( [ 403, 404 ].includes( direct.status ), 'Generic ability REST exposure.' );
	process.stdout.write( 'MCP initialization, discovery, write, replay and transport boundaries passed.\n' );
	const suite = await control( 'suite' );
	process.stdout.write( `WordPress integration passed: ${ suite.passed.join( '; ' ) }.\n` );
	await control( 'reset-requests' );
	const call = ( action, args ) => rpc( 'tools/call', { name: toolName( action ), arguments: args }, authorization );
	const deniedWrite = async ( action, args ) => {
		const response = await call( action, args );
		assert.ok( response.body.error || response.body.result?.isError, 'Unexpected write by ' + action );
	};
	const write = ( event ) => ( { id: event.id, expected_version: event.version, request_id: context.data.request_date_utc + ':' + randomUUID() } );
	assert.equal( context.data.can_update, false );
	assert.equal( context.data.can_publish, false );
	await deniedWrite( 'update-event', { ...write( read.data ), expected_version: '0'.repeat( 64 ), title: 'Denied' } );
	await control( 'editing' );
	const original = result( await call( 'get-event', { id: read.data.id } ) ).data;
	assert.match( original.version, /^[a-f0-9]{64}$/ );
	await deniedWrite( 'publish-event', { ...write( original ), confirm_live: true } );
	const edit = { ...write( original ), start_local: '2027-01-15T20:00', end_local: '2027-01-16T10:00', venue: 'Main hall', category_ids: [ fixture.category ] };
	const edited = result( await call( 'update-event', edit ) ).data.event;
	assert.equal( edited.publication_status, 'draft' );
	assert.equal( edited.start_local, '2027-01-15T20:00:00' );
	assert.equal( edited.end_local, '2027-01-16T10:00:00' );
	assert.equal( edited.description, original.description );
	assert.equal( edited.title, original.title );
	assert.equal( result( await call( 'update-event', edit ) ).data.replayed, true );
	await deniedWrite( 'update-event', { ...write( original ), title: 'Stale' } );
	await deniedWrite( 'update-event', { ...write( edited ), end_local: '2027-01-15T19:00' } );
	await control( 'publisher' );
	assert.equal( result( await call( 'get-context', {} ) ).data.can_publish, true );
	for ( const id of [ fixture.public, fixture.private, fixture.other_draft, fixture.protected ] ) {
		await deniedWrite( 'update-event', { ...write( edited ), id, confirm_live: true, title: 'Denied' } );
		await deniedWrite( 'publish-event', { ...write( edited ), id, confirm_live: true } );
	}
	const incomplete = result( await call( 'create-draft', { request_id: write( edited ).request_id, title: 'Missing date', all_day: false } ) ).data.event;
	await deniedWrite( 'publish-event', { ...write( incomplete ), confirm_live: true } );
	await deniedWrite( 'publish-event', { ...write( edited ), confirm_live: 'true' } );
	await deniedWrite( 'publish-event', { ...write( edited ), confirm_live: false } );
	await deniedWrite( 'publish-event', { ...write( edited ), confirm_live: true, title: 'Smuggled edit' } );
	const publication = { ...write( edited ), confirm_live: true };
	const live = result( await call( 'publish-event', publication ) ).data.event;
	assert.equal( live.publication_status, 'publish' );
	assert.equal( live.title, original.title );
	assert.equal( result( await call( 'publish-event', publication ) ).data.replayed, true );
	await deniedWrite( 'update-event', { ...write( live ), title: 'Unconfirmed edit' } );
	const changed = result( await call( 'update-event', { ...write( live ), title: 'Public MCP concert', end_local: '', confirm_live: true } ) ).data.event;
	assert.equal( changed.end_local, '' );
	assert.equal( changed.venue, 'Main hall' );
	assert.equal( changed.publication_status, 'publish' );
	assert.equal( new URL( changed.public_url ).origin, base );
	const page = await fetch( changed.public_url );
	assert.equal( page.status, 200 );
	assert.match( await page.text(), /Public MCP concert/ );
	const competing = await Promise.all( [ 'Hall A', 'Hall B' ].map( ( venue ) => call( 'update-event', { ...write( changed ), venue, confirm_live: true } ) ) );
	const accepted = competing.filter( ( response ) => response.status === 200 && ! response.body.error && ! response.body.result?.isError );
	assert.equal( accepted.length, 1, 'Only one writer may use a reviewed version.' );
	assert.equal( result( await call( 'get-event', { id: changed.id } ) ).data.venue, result( accepted[ 0 ] ).data.event.venue );
	process.stdout.write( 'MCP editing, publication, retries, conflict handling and public page passed.\n' );
	await control( 'disable' );
	assert.ok( [ 401, 403, 404 ].includes( ( await rpc( 'tools/list', {}, authorization ) ).status ), 'Disabled server remains accessible.' );
	await control( 'enable' );
	if ( keep ) {
		await control( 'reset-requests' );
		await writeFile( join( directory, 'admin.json' ), JSON.stringify( { username: 'admin', password: fixture.admin_password } ), { mode: 0o600 } );
		await writeFile( join( directory, 'connection.json' ), JSON.stringify( { url: `${ base }/wp-json/wpse-mcp/v1/events`, authorization, username: fixture.username }, null, 2 ), { mode: 0o600 } );
		const configSnippet = `[mcp_servers.mime_events_test]\nurl = ${ JSON.stringify( `${ base }/wp-json/wpse-mcp/v1/events` ) }\nhttp_headers = { Authorization = ${ JSON.stringify( authorization ) } }\nenabled_tools = ${ JSON.stringify( names ) }\n`;
		await writeFile( join( directory, 'codex-mcp.toml' ), configSnippet, { mode: 0o600 } );
		retained = true;
		process.stdout.write( `Owner test site retained at ${ base }. Private connection details: ${ join( directory, 'connection.json' ) }\n` );
		process.stdout.write( runtime === 'docker' ? `Stop from ${ directory } with WP_ENV_HOME=${ environment.WP_ENV_HOME } ${ wpEnv } stop.\n` : `Stop this test server with: kill -TERM -- -${ server.pid }\n` );
	} else {
		await control( 'revoke-password' );
		assert.ok( [ 401, 403 ].includes( ( await rpc( 'tools/list', {}, authorization ) ).status ), 'Revoked credential accepted.' );
		await control( 'uninstall-retain' );
		process.stdout.write( 'Credential revocation and retained-content uninstall passed.\n' );
	}
} finally {
	if ( dockerStarted ) {
		// Only this disposable project's containers/volumes, never shared images.
		const composeFiles = await Array.fromAsync( glob( '*/docker-compose.yml', { cwd: environment.WP_ENV_HOME } ) );
		assert.ok( composeFiles.length <= 1, 'Unexpected Docker projects in the isolated test directory.' );
		for ( const file of composeFiles ) {
			await run( 'docker', [ 'compose', '-f', join( environment.WP_ENV_HOME, file ), 'down', '--volumes', '--remove-orphans' ] );
		}
	}
	if ( server?.pid && ! retained && server.exitCode === null ) {
		server.ref();
		const stopped = new Promise( ( resolveStop ) => server.once( 'exit', resolveStop ) );
		process.kill( -server.pid, 'SIGTERM' );
		await stopped;
	}
	if ( ! retained ) {
		await rm( directory, { recursive: true, force: true } );
	}
}
