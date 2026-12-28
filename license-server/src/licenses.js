import { hashKey, licenseKey } from './crypto.js';
import { checkoutSession, rememberKey, subscription } from './stripe.js';
import { sendKey } from './mail.js';

const DAY       = 86400;
const GRACE     = 14 * DAY;
const FORGOTTEN = 30 * DAY;
const PAYING    = [ 'active', 'trialing', 'past_due' ];

export const now = () => Math.floor( Date.now() / 1000 );

export function normalizeSite( input ) {
	const site = String( input || '' ).trim().toLowerCase().replace( /^[a-z]+:\/\//, '' ).replace( /[?#].*$/, '' ).replace( /^www\./, '' ).replace( /\/+$/, '' );

	return /^[^\s/@]+(\/\S*)?$/.test( site ) && site.length <= 255 ? site : '';
}

export const entitled = ( license ) => PAYING.includes( license.status ) && license.expires_at + GRACE > now();

export const byId = ( env, id ) => env.DB.prepare( 'SELECT * FROM licenses WHERE id = ?' ).bind( id ).first();

export async function byKey( env, key ) {
	return key ? env.DB.prepare( 'SELECT * FROM licenses WHERE key_hash = ?' ).bind( await hashKey( key ) ).first() : null;
}

export async function sync( env, id ) {
	const current = await subscription( env, id );
	const item    = current.items.data[ 0 ];
	const key     = await licenseKey( env.LICENSE_SECRET, id );

	await env.DB.prepare(
		`INSERT INTO licenses (id, key_hash, customer, email, plan, sites, status, expires_at, ends, created_at)
		VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
		ON CONFLICT (id) DO UPDATE SET email = excluded.email, plan = excluded.plan, sites = excluded.sites,
			status = excluded.status, expires_at = excluded.expires_at, ends = excluded.ends`
	).bind(
		id,
		await hashKey( key ),
		current.customer.id,
		current.customer.email || '',
		item.price.product.name,
		Math.max( 1, Number( item.price.metadata.sites ) || 1 ),
		current.status,
		item.current_period_end,
		current.cancel_at_period_end || current.cancel_at ? 1 : 0,
		now()
	).run();

	return { key, license: await byId( env, id ) };
}

export async function fulfil( env, sessionId ) {
	const session = await checkoutSession( env, sessionId );

	if ( 'eingeparkt' !== session.metadata?.product || 'complete' !== session.status || ! session.subscription ) {
		return { state: 'unknown' };
	}
	if ( 'unpaid' === session.payment_status ) {
		return { state: 'pending' };
	}

	return { state: 'paid', ...( await sync( env, session.subscription ) ) };
}

export async function deliver( env, { key, license }, origin ) {
	if ( license.delivered_at ) {
		return;
	}

	await rememberKey( env, license.id, key );
	await sendKey( env, license, key, origin );
	await env.DB.prepare( 'UPDATE licenses SET delivered_at = ? WHERE id = ?' ).bind( now(), license.id ).run();
}

export async function activate( env, license, site, version ) {
	const stamp = now();

	await env.DB.prepare( 'DELETE FROM activations WHERE license_id = ? AND site <> ? AND seen_at < ?' ).bind( license.id, site, stamp - FORGOTTEN ).run();
	await env.DB.prepare(
		`INSERT INTO activations (license_id, site, version, activated_at, seen_at)
		SELECT ?1, ?2, ?3, ?4, ?4
		WHERE EXISTS (SELECT 1 FROM activations WHERE license_id = ?1 AND site = ?2)
			OR (SELECT COUNT(*) FROM activations WHERE license_id = ?1) < ?5
		ON CONFLICT (license_id, site) DO UPDATE SET version = excluded.version, seen_at = excluded.seen_at`
	).bind( license.id, site, version, stamp, license.sites ).run();

	return isActivated( env, license.id, site );
}

export async function isActivated( env, id, site ) {
	return null !== await env.DB.prepare( 'SELECT site FROM activations WHERE license_id = ? AND site = ?' ).bind( id, site ).first();
}

export const seen = ( env, id, site, version ) =>
	env.DB.prepare( 'UPDATE activations SET seen_at = ?, version = ? WHERE license_id = ? AND site = ?' ).bind( now(), version, id, site ).run();

export const deactivate = ( env, id, site ) =>
	env.DB.prepare( 'DELETE FROM activations WHERE license_id = ? AND site = ?' ).bind( id, site ).run();

export async function describe( env, license, status ) {
	const used = await env.DB.prepare( 'SELECT COUNT(*) AS used FROM activations WHERE license_id = ?' ).bind( license.id ).first();

	return {
		status,
		plan: license.plan,
		sites: license.sites,
		used: used.used,
		expires: license.expires_at,
		ends: Boolean( license.ends ),
	};
}
