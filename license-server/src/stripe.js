const VERSION = '2025-09-30.clover';

export class StripeError extends Error {
	constructor( status, message ) {
		super( message );
		this.status = status;
	}
}

async function request( env, method, path, params = {} ) {
	const query = new URLSearchParams();
	for ( const [ name, value ] of Object.entries( params ) ) {
		for ( const item of [ value ].flat() ) {
			query.append( name, item );
		}
	}

	const reading  = 'GET' === method;
	const response = await fetch( ( env.STRIPE_API || 'https://api.stripe.com' ) + path + ( reading && query.size ? '?' + query : '' ), {
		method,
		headers: {
			Authorization: 'Bearer ' + env.STRIPE_SECRET_KEY,
			'Stripe-Version': VERSION,
			...( reading ? {} : { 'Content-Type': 'application/x-www-form-urlencoded' } ),
		},
		body: reading ? undefined : query.toString(),
	} );

	const data = await response.json().catch( () => ( {} ) );
	if ( ! response.ok ) {
		throw new StripeError( response.status, data.error?.message || 'Stripe answered with HTTP ' + response.status );
	}

	return data;
}

export async function plans( env ) {
	const keys   = env.PLANS.split( ',' ).map( ( key ) => key.trim() ).filter( Boolean );
	const prices = await request( env, 'GET', '/v1/prices', {
		active: 'true',
		'lookup_keys[]': keys,
		'expand[]': 'data.product',
	} );

	return keys.map( ( key ) => prices.data.find( ( price ) => key === price.lookup_key ) ).filter( Boolean );
}

export function createCheckout( env, price, origin ) {
	const params = {
		mode: 'subscription',
		'line_items[0][price]': price.id,
		'line_items[0][quantity]': '1',
		'metadata[product]': 'eingeparkt',
		'subscription_data[metadata][product]': 'eingeparkt',
		billing_address_collection: 'required',
		'tax_id_collection[enabled]': 'true',
		allow_promotion_codes: 'true',
		success_url: origin + '/success?session_id={CHECKOUT_SESSION_ID}',
		cancel_url: origin + '/buy',
	};

	if ( 'true' === env.AUTOMATIC_TAX ) {
		params[ 'automatic_tax[enabled]' ] = 'true';
	}
	if ( env.TERMS_URL ) {
		params[ 'consent_collection[terms_of_service]' ] = 'required';
	}

	return request( env, 'POST', '/v1/checkout/sessions', params );
}

export const checkoutSession = ( env, id ) => request( env, 'GET', '/v1/checkout/sessions/' + encodeURIComponent( id ) );

export const subscription = ( env, id ) => request( env, 'GET', '/v1/subscriptions/' + encodeURIComponent( id ), {
	'expand[]': [ 'customer', 'items.data.price.product' ],
} );

export const rememberKey = ( env, id, key ) => request( env, 'POST', '/v1/subscriptions/' + encodeURIComponent( id ), {
	'metadata[license_key]': key,
} );

export const portal = ( env, customer ) => request( env, 'POST', '/v1/billing_portal/sessions', { customer } );
