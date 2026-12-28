import { readToken, signToken, verifyStripeSignature } from './crypto.js';
import { activate, byId, byKey, deactivate, deliver, describe, entitled, fulfil, isActivated, normalizeSite, now, seen, sync } from './licenses.js';
import { buyPage, messagePage, successPage } from './pages.js';
import { describeRelease, downloadUrl, latest } from './releases.js';
import { createCheckout, plans, portal, StripeError } from './stripe.js';

const DOWNLOAD_TTL = 86400;

const json = ( data, status = 200 ) => new Response( JSON.stringify( data ), {
	status,
	headers: { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' },
} );

const redirect = ( location, status = 303 ) => new Response( null, { status, headers: { Location: location, 'Cache-Control': 'no-store' } } );

const refuse = ( code, status, license ) => json( { error: code, license }, status );

async function buy( request, env ) {
	return buyPage( env, await plans( env ) );
}

async function checkout( request, env, url ) {
	const form  = await request.formData();
	const price = ( await plans( env ) ).find( ( plan ) => plan.lookup_key === form.get( 'plan' ) );

	if ( ! price ) {
		return messagePage( env, 'This plan is not available', 'Choose one of the plans on the previous page.', 404 );
	}

	return redirect( ( await createCheckout( env, price, url.origin ) ).url );
}

async function success( request, env, url ) {
	const id     = url.searchParams.get( 'session_id' ) || '';
	const result = /^cs_\w+$/.test( id )
		? await fulfil( env, id ).catch( ( error ) => {
			if ( error instanceof StripeError && 404 === error.status ) {
				return { state: 'unknown' };
			}
			throw error;
		} )
		: { state: 'unknown' };

	if ( 'pending' === result.state ) {
		return messagePage( env, 'Payment on its way', 'Your bank still has to confirm the payment. Reload this page later, your licence key appears here as soon as the money has arrived.', 202 );
	}
	if ( 'paid' !== result.state ) {
		return messagePage( env, 'No purchase here', 'This address does not belong to a finished purchase.', 404 );
	}

	return successPage( env, result );
}

async function webhook( request, env, url ) {
	const body = await request.text();

	if ( ! await verifyStripeSignature( env.STRIPE_WEBHOOK_SECRET, request.headers.get( 'Stripe-Signature' ), body, now() ) ) {
		return json( { error: 'signature' }, 400 );
	}

	const event  = JSON.parse( body );
	const object = event.data.object;

	switch ( event.type ) {
		case 'checkout.session.completed':
		case 'checkout.session.async_payment_succeeded': {
			if ( 'eingeparkt' === object.metadata?.product ) {
				const result = await fulfil( env, object.id );
				if ( 'paid' === result.state ) {
					await deliver( env, result, url.origin );
				}
			}
			break;
		}
		case 'customer.subscription.updated':
		case 'customer.subscription.deleted':
			if ( await byId( env, object.id ) ) {
				await sync( env, object.id );
			}
			break;
	}

	return json( { received: true } );
}

async function readApi( request ) {
	const data = await request.json().catch( () => ( {} ) );

	return { key: data?.key, site: normalizeSite( data?.site ), version: String( data?.version || '' ).slice( 0, 20 ) };
}

async function apiActivate( request, env ) {
	const { key, site, version } = await readApi( request );
	const license                = await byKey( env, key );

	if ( ! site ) {
		return refuse( 'site', 400 );
	}
	if ( ! license ) {
		return refuse( 'unknown', 404 );
	}
	if ( ! entitled( license ) ) {
		return refuse( 'expired', 403, await describe( env, license, 'expired' ) );
	}
	if ( ! await activate( env, license, site, version ) ) {
		return refuse( 'limit', 409, await describe( env, license, 'inactive' ) );
	}

	return json( { license: await describe( env, license, 'active' ) } );
}

async function apiDeactivate( request, env ) {
	const { key, site } = await readApi( request );
	const license       = await byKey( env, key );

	if ( ! license ) {
		return refuse( 'unknown', 404 );
	}

	await deactivate( env, license.id, site );

	return json( { license: await describe( env, license, 'inactive' ) } );
}

async function apiPortal( request, env ) {
	const license = await byKey( env, ( await readApi( request ) ).key );

	return license ? json( { url: ( await portal( env, license.customer ) ).url } ) : refuse( 'unknown', 404 );
}

async function apiUpdate( request, env, url ) {
	const key     = ( request.headers.get( 'Authorization' ) || '' ).replace( /^Bearer\s+/i, '' );
	const site    = normalizeSite( url.searchParams.get( 'site' ) );
	const version = ( url.searchParams.get( 'version' ) || '' ).slice( 0, 20 );
	const release = await latest( env );
	const license = await byKey( env, key );

	if ( ! license ) {
		return json( { license: key ? { status: 'unknown' } : null, release: describeRelease( release ) } );
	}

	const active = await isActivated( env, license.id, site );
	const status = ! entitled( license ) ? 'expired' : active ? 'active' : 'inactive';

	if ( active ) {
		await seen( env, license.id, site, version );
	}

	const download = 'active' === status
		? url.origin + '/v1/download/' + await signToken( env.LICENSE_SECRET, { license: license.id, site, until: now() + DOWNLOAD_TTL } ) + '/eingeparkt.zip'
		: '';

	return json( { license: await describe( env, license, status ), release: describeRelease( release, download ) } );
}

async function apiDownload( request, env, url ) {
	const token   = await readToken( env.LICENSE_SECRET, url.pathname.split( '/' )[ 3 ] );
	const license = token && token.until > now() ? await byId( env, token.license ) : null;

	if ( ! license || ! entitled( license ) || ! await isActivated( env, license.id, token.site ) ) {
		return refuse( 'download', 403 );
	}

	return redirect( await downloadUrl( env ), 302 );
}

const routes = {
	'GET /': async () => redirect( '/buy' ),
	'GET /buy': buy,
	'POST /checkout': checkout,
	'GET /success': success,
	'POST /webhook': webhook,
	'POST /v1/activate': apiActivate,
	'POST /v1/deactivate': apiDeactivate,
	'POST /v1/portal': apiPortal,
	'GET /v1/update': apiUpdate,
};

export default {
	async fetch( request, env ) {
		const url   = new URL( request.url );
		const page  = ! /^\/(v1\/|webhook$)/.test( url.pathname );
		const route = url.pathname.startsWith( '/v1/download/' ) && 'GET' === request.method
			? apiDownload
			: routes[ request.method + ' ' + url.pathname ];

		if ( ! route ) {
			return page ? messagePage( env, 'Nothing parked here', 'This page does not exist.', 404 ) : json( { error: 'not_found' }, 404 );
		}

		try {
			return await route( request, env, url );
		} catch ( error ) {
			console.error( url.pathname, error.message );

			return page
				? messagePage( env, 'That did not work', 'Please try again in a few minutes. If you have already paid, your purchase is safe.', 502 )
				: json( { error: 'server' }, 502 );
		}
	},
};
