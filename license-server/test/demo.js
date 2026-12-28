import { readFileSync } from 'node:fs';
import { createServer } from 'node:http';
import worker from '../src/index.js';
import { database, environment, services, world } from './fakes.js';

const port  = Number( process.env.PORT || 8787 );
const state = world();

if ( process.env.DEMO_ZIP ) {
	state.zip     = readFileSync( process.env.DEMO_ZIP );
	state.version = process.env.DEMO_VERSION;
}

const env = environment( ( await services( state ) ).origin, database() );

createServer( async ( request, response ) => {
	if ( '/anton.woff2' === request.url ) {
		response.writeHead( 200, { 'Content-Type': 'font/woff2' } );

		return response.end( readFileSync( new URL( '../../site/fonts/anton.woff2', import.meta.url ) ) );
	}

	const chunks = [];
	for await ( const chunk of request ) {
		chunks.push( chunk );
	}

	const reading = 'GET' === request.method || 'HEAD' === request.method;
	const answer  = await worker.fetch( new Request( `http://localhost:${ port }${ request.url }`, {
		method: request.method,
		headers: request.headers,
		body: reading ? undefined : Buffer.concat( chunks ),
	} ), env );

	response.writeHead( answer.status, Object.fromEntries( answer.headers ) );
	response.end( Buffer.from( await answer.arrayBuffer() ) );
} ).listen( port, () => console.log( `Shop with a pretend Stripe: http://localhost:${ port }/buy` ) );
