// Loaded only in the disposable Playground CLI process. Its port probe and
// Express listener otherwise bind every interface, even with a local site URL.
import { Server } from 'node:net';
import { isMainThread } from 'node:worker_threads';

// Leave the PHP workers' internal loopback sockets alone.
if ( isMainThread ) {
	const expected = Number( process.env.WPSE_MCP_PORT ?? 8892 );
	const listen = Server.prototype.listen;
	Server.prototype.listen = function( port, callback ) {
		if ( ! Number.isInteger( expected ) || expected < 1024 || expected > 65535 || Number( port ) !== expected || ( callback !== undefined && typeof callback !== 'function' ) ) {
			throw new Error( 'Unexpected MCP demo listener. Review the Playground CLI before binding.' );
		}
		return listen.call( this, expected, '127.0.0.1', callback );
	};
}
