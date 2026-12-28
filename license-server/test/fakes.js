import { createHmac } from 'node:crypto';
import { readdirSync, readFileSync } from 'node:fs';
import { createServer } from 'node:http';
import { DatabaseSync } from 'node:sqlite';

export const DAY = 86400;
export const now = () => Math.floor( Date.now() / 1000 );

export function database() {
	const sqlite = new DatabaseSync( ':memory:' );
	const folder = new URL( '../migrations/', import.meta.url );
	readdirSync( folder ).sort().forEach( ( file ) => sqlite.exec( readFileSync( new URL( file, folder ), 'utf8' ) ) );

	return {
		sqlite,
		prepare( sql ) {
			const statement = sqlite.prepare( sql );
			const bound     = ( values ) => ( {
				bind: ( ...next ) => bound( next ),
				first: async () => statement.get( ...values ) ?? null,
				run: async () => statement.run( ...values ),
			} );

			return bound( [] );
		},
	};
}

export function world() {
	const product = ( name ) => ( { name } );
	const prices  = [
		{ id: 'price_agency', lookup_key: 'eingeparkt_agency', unit_amount: 29900, sites: '10', product: product( 'Agency' ) },
		{ id: 'price_single', lookup_key: 'eingeparkt_single', unit_amount: 9900, sites: '1', product: product( 'Dealer' ) },
	].map( ( { sites, ...price } ) => ( { currency: 'eur', recurring: { interval: 'year' }, tax_behavior: 'exclusive', metadata: { sites }, ...price } ) );

	return {
		prices,
		sessions: {},
		subscriptions: {},
		mails: [],
		mailStatus: 201,
		version: '9.9.9',
		requests: [],
		zip: Buffer.from( 'zip' ),
		buy( id, lookup, session = {} ) {
			const price = prices.find( ( entry ) => lookup === entry.lookup_key );

			this.subscriptions[ 'sub_' + id ] = {
				id: 'sub_' + id,
				status: 'active',
				cancel_at_period_end: false,
				cancel_at: null,
				metadata: {},
				customer: { id: 'cus_' + id, email: 'dealer@example.com' },
				items: { data: [ { price, current_period_end: now() + 365 * DAY } ] },
			};
			this.sessions[ 'cs_test_' + id ] = {
				id: 'cs_test_' + id,
				status: 'complete',
				payment_status: 'paid',
				subscription: 'sub_' + id,
				metadata: { product: 'eingeparkt' },
				...session,
			};
		},
	};
}

export async function services( state ) {
	const server = createServer( async ( request, response ) => {
		let body = '';
		for await ( const chunk of request ) {
			body += chunk;
		}

		const url  = new URL( request.url, 'http://' + request.headers.host );
		const path = url.pathname;
		const send = ( data, status = 200 ) => {
			response.writeHead( status, { 'Content-Type': 'application/json' } );
			response.end( JSON.stringify( data ) );
		};

		state.requests.push( { method: request.method, path, body, headers: request.headers } );

		if ( '/v1/prices' === path ) {
			return send( { data: state.prices.filter( ( price ) => url.searchParams.getAll( 'lookup_keys[]' ).includes( price.lookup_key ) ) } );
		}
		if ( '/v1/checkout/sessions' === path ) {
			const form  = new URLSearchParams( body );
			const id    = 'demo' + ( Object.keys( state.sessions ).length + 1 );
			const price = state.prices.find( ( entry ) => form.get( 'line_items[0][price]' ) === entry.id );
			state.buy( id, price.lookup_key );

			return send( { url: form.get( 'success_url' ).replace( '{CHECKOUT_SESSION_ID}', 'cs_test_' + id ) } );
		}
		if ( path.startsWith( '/v1/checkout/sessions/' ) ) {
			const session = state.sessions[ path.split( '/' )[ 4 ] ];

			return session ? send( session ) : send( { error: { message: 'No such checkout session' } }, 404 );
		}
		if ( path.startsWith( '/v1/subscriptions/' ) ) {
			const subscription = state.subscriptions[ path.split( '/' )[ 3 ] ];
			if ( 'POST' === request.method ) {
				subscription.metadata.license_key = new URLSearchParams( body ).get( 'metadata[license_key]' );
			}

			return send( subscription );
		}
		if ( '/v1/billing_portal/sessions' === path ) {
			return send( { url: 'https://billing.stripe.com/p/session/' + new URLSearchParams( body ).get( 'customer' ) } );
		}
		if ( '/v3/smtp/email' === path ) {
			state.mails.push( JSON.parse( body ) );

			return send( {}, state.mailStatus );
		}
		if ( path.endsWith( '/releases/latest' ) ) {
			return send( {
				tag_name: 'v' + state.version,
				draft: false,
				prerelease: false,
				published_at: '2026-12-28T10:00:00Z',
				body: '## New\n- Something\n\nRequires PHP: 7.0\nTested up to: 6.9\n',
				assets: [ { name: 'eingeparkt.zip', url: url.origin + '/asset' } ],
			} );
		}
		if ( '/asset' === path ) {
			response.writeHead( 302, { Location: url.origin + '/zip' } );

			return response.end();
		}
		if ( '/zip' === path ) {
			response.writeHead( 200, { 'Content-Type': 'application/zip' } );

			return response.end( state.zip );
		}

		return send( {}, 404 );
	} );

	await new Promise( ( done ) => server.listen( 0, '127.0.0.1', done ) );

	return { origin: 'http://127.0.0.1:' + server.address().port, close: () => server.close() };
}

export const environment = ( origin, db ) => ( {
	DB: db,
	PLANS: 'eingeparkt_single,eingeparkt_agency',
	GITHUB_REPO: 'dmnktoe/eingeparkt',
	STRIPE_SECRET_KEY: 'example',
	STRIPE_WEBHOOK_SECRET: 'example-webhook',
	LICENSE_SECRET: 'example-license',
	BREVO_API_KEY: 'example',
	MAIL_FROM: 'shop@example.com',
	STRIPE_API: origin,
	GITHUB_API: origin,
	BREVO_API: origin,
} );

export function signedEvent( secret, event, stamp = now() ) {
	const body = JSON.stringify( event );

	return {
		body,
		headers: { 'Stripe-Signature': `t=${ stamp },v1=${ createHmac( 'sha256', secret ).update( stamp + '.' + body ).digest( 'hex' ) },v0=ignored` },
	};
}
