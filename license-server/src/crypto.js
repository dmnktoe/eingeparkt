const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
const encoder = new TextEncoder();

const hex = ( bytes ) => [ ...bytes ].map( ( byte ) => byte.toString( 16 ).padStart( 2, '0' ) ).join( '' );

async function hmac( secret, message ) {
	const key = await crypto.subtle.importKey( 'raw', encoder.encode( secret ), { name: 'HMAC', hash: 'SHA-256' }, false, [ 'sign' ] );

	return new Uint8Array( await crypto.subtle.sign( 'HMAC', key, encoder.encode( message ) ) );
}

function same( a, b ) {
	if ( a.length !== b.length ) {
		return false;
	}

	let difference = 0;
	for ( let i = 0; i < a.length; i++ ) {
		difference |= a.charCodeAt( i ) ^ b.charCodeAt( i );
	}

	return 0 === difference;
}

export async function licenseKey( secret, subscription ) {
	const bytes = await hmac( secret, 'license:' + subscription );
	const chars = [ ...bytes.slice( 0, 25 ) ].map( ( byte ) => ALPHABET[ byte & 31 ] ).join( '' );

	return 'EP-' + chars.match( /.{5}/g ).join( '-' );
}

export function normalizeKey( input ) {
	const plain = String( input || '' ).toUpperCase().replace( /[^0-9A-Z]/g, '' );

	return plain.replace( /^EP(?=.{25}$)/, '' ).replace( /O/g, '0' ).replace( /[IL]/g, '1' );
}

export async function hashKey( input ) {
	return hex( new Uint8Array( await crypto.subtle.digest( 'SHA-256', encoder.encode( normalizeKey( input ) ) ) ) );
}

export async function signToken( secret, payload ) {
	const body = btoa( JSON.stringify( payload ) ).replace( /\+/g, '-' ).replace( /\//g, '_' ).replace( /=+$/, '' );

	return body + '.' + hex( await hmac( secret, 'download:' + body ) );
}

export async function readToken( secret, token ) {
	const [ body, signature ] = String( token ).split( '.' );

	if ( ! body || ! signature || ! same( signature, hex( await hmac( secret, 'download:' + body ) ) ) ) {
		return null;
	}

	return JSON.parse( atob( body.replace( /-/g, '+' ).replace( /_/g, '/' ) ) );
}

export async function verifyStripeSignature( secret, header, body, now ) {
	const parts = String( header || '' ).split( ',' ).map( ( part ) => part.split( '=' ) );
	const stamp = ( parts.find( ( [ name ] ) => 't' === name ) || [] )[ 1 ];

	if ( ! secret || ! stamp || ! ( Math.abs( now - Number( stamp ) ) <= 300 ) ) {
		return false;
	}

	const expected = hex( await hmac( secret, stamp + '.' + body ) );

	return parts.some( ( [ name, value ] ) => 'v1' === name && same( value || '', expected ) );
}
