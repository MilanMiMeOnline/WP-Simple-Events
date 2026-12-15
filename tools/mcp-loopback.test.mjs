import { strict as assert } from 'node:assert';
import { createServer } from 'node:http';
import { test } from 'node:test';
import { Server } from 'node:net';

test( 'the demo restricts both port probes and HTTP to loopback and fails closed on unexpected bindings', async () => {
	const original = Server.prototype.listen;
	const calls = [];
	try {
		Server.prototype.listen = ( ...args ) => calls.push( args );
		await import( './mcp-loopback.mjs' );
		const server = createServer();
		const ready = () => {};
		server.listen( 8892 );
		server.listen( 8892, ready );
		assert.deepEqual( calls, [ [ 8892, '127.0.0.1', undefined ], [ 8892, '127.0.0.1', ready ] ] );
		assert.throws( () => server.listen( 8892, '0.0.0.0' ), /Unexpected MCP/ );
		assert.throws( () => server.listen( 8893 ), /Unexpected MCP/ );
	} finally {
		Server.prototype.listen = original;
	}
} );
