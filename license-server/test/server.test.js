import assert from 'node:assert/strict';
import { after, beforeEach, test } from 'node:test';
import worker from '../src/index.js';
import { licenseKey, normalizeKey } from '../src/crypto.js';
import { normalizeSite } from '../src/licenses.js';
import { DAY, database, environment, now, services, signedEvent, world } from './fakes.js';

const HOST  = 'https://license.example.com';
const state = {};
let env;
let remote;

beforeEach( async () => {
	remote?.close();
	Object.assign( state, world() );
	state.requests = [];
	remote         = await services( state );
	env            = environment( remote.origin, database() );
	console.error  = () => {};
} );

after( () => remote.close() );

const call = ( path, init ) => worker.fetch( new Request( path.startsWith( 'http' ) ? path : HOST + path, init ), env );
const post = ( path, data ) => call( path, { method: 'POST', body: JSON.stringify( data ) } );
const hook = ( type, object, stamp ) => call( '/webhook', { method: 'POST', ...signedEvent( env.STRIPE_WEBHOOK_SECRET, { type, data: { object } }, stamp ) } );
const update = async ( key, site ) => ( await call( '/v1/update?version=1.0.0&site=' + encodeURIComponent( site ), key ? { headers: { Authorization: 'Bearer ' + key } } : {} ) ).json();

async function purchase( id = 'one', plan = 'eingeparkt_single' ) {
	state.buy( id, plan );
	assert.equal( ( await hook( 'checkout.session.completed', state.sessions[ 'cs_test_' + id ] ) ).status, 200 );

	return licenseKey( env.LICENSE_SECRET, 'sub_' + id );
}

test( 'a key is stable per subscription and forgiving to type', async () => {
	const key = await licenseKey( 'secret', 'sub_1' );

	assert.match( key, /^EP(-[0-9A-HJKMNP-TV-Z]{5}){5}$/ );
	assert.equal( key, await licenseKey( 'secret', 'sub_1' ) );
	assert.notEqual( key, await licenseKey( 'secret', 'sub_2' ) );
	assert.notEqual( key, await licenseKey( 'other', 'sub_1' ) );
	assert.equal( normalizeKey( key ), normalizeKey( ' ' + key.toLowerCase().replaceAll( '-', ' ' ).replaceAll( '0', 'o' ).replaceAll( '1', 'l' ) ) );
} );

test( 'a site is its address without protocol, www and trailing slash', () => {
	assert.equal( normalizeSite( 'https://www.Example.com/' ), 'example.com' );
	assert.equal( normalizeSite( 'http://example.com/shop/' ), 'example.com/shop' );
	assert.equal( normalizeSite( 'user@example.com' ), '' );
	assert.equal( normalizeSite( '' ), '' );
} );

test( 'the buy page shows what Stripe charges, in the configured order', async () => {
	const html = await ( await call( '/buy' ) ).text();

	assert.ok( html.includes( '€99 ' ) && html.includes( '€299 ' ) );
	assert.ok( html.indexOf( 'Buy Dealer' ) < html.indexOf( 'Buy Agency' ) );

	state.prices.length = 0;
	assert.equal( ( await call( '/buy' ) ).status, 503 );
} );

test( 'checkout leads to Stripe and refuses unknown plans', async () => {
	const order = ( plan ) => call( '/checkout', { method: 'POST', body: new URLSearchParams( { plan } ) } );

	assert.equal( ( await order( 'eingeparkt_single' ) ).status, 303 );
	const sent = new URLSearchParams( state.requests.at( -1 ).body );
	assert.equal( sent.get( 'mode' ), 'subscription' );
	assert.equal( sent.get( 'line_items[0][price]' ), 'price_single' );
	assert.equal( sent.get( 'success_url' ), HOST + '/success?session_id={CHECKOUT_SESSION_ID}' );
	assert.equal( ( await order( 'unknown' ) ).status, 404 );
} );

test( 'a paid checkout delivers the key once', async () => {
	const key = await purchase();
	await hook( 'checkout.session.completed', state.sessions.cs_test_one );

	assert.equal( state.mails.length, 1 );
	assert.ok( state.mails[ 0 ].textContent.includes( key ) );
	assert.equal( state.subscriptions.sub_one.metadata.license_key, key );
	assert.ok( ( await ( await call( '/success?session_id=cs_test_one' ) ).text() ).includes( key ) );

	const row = env.DB.sqlite.prepare( 'SELECT * FROM licenses' ).get();
	assert.ok( ! JSON.stringify( row ).includes( key ) );
} );

test( 'a refused mail makes Stripe deliver the event again', async () => {
	state.buy( 'one', 'eingeparkt_single' );
	state.mailStatus = 500;
	assert.equal( ( await hook( 'checkout.session.completed', state.sessions.cs_test_one ) ).status, 502 );

	state.mailStatus = 201;
	assert.equal( ( await hook( 'checkout.session.completed', state.sessions.cs_test_one ) ).status, 200 );
	assert.equal( state.mails.length, 2 );
} );

test( 'a payment still under way gets no key', async () => {
	state.buy( 'one', 'eingeparkt_single', { payment_status: 'unpaid' } );
	await hook( 'checkout.session.completed', state.sessions.cs_test_one );

	const waiting = await call( '/success?session_id=cs_test_one' );
	assert.equal( waiting.status, 202 );
	assert.ok( ! ( await waiting.text() ).includes( 'EP-' ) );
	assert.equal( state.mails.length, 0 );

	state.sessions.cs_test_one.payment_status = 'paid';
	await hook( 'checkout.session.async_payment_succeeded', state.sessions.cs_test_one );
	assert.equal( state.mails.length, 1 );
} );

test( 'purchases of other products in the same Stripe account are left alone', async () => {
	state.buy( 'other', 'eingeparkt_single', { metadata: {} } );
	state.requests = [];

	assert.equal( ( await hook( 'checkout.session.completed', state.sessions.cs_test_other ) ).status, 200 );
	assert.equal( ( await hook( 'customer.subscription.updated', state.subscriptions.sub_other ) ).status, 200 );
	assert.equal( state.requests.length, 0 );
	assert.equal( ( await call( '/success?session_id=cs_test_other' ) ).status, 404 );
	assert.equal( ( await call( '/success?session_id=cs_test_none' ) ).status, 404 );
	assert.equal( ( await call( '/success?session_id=../prices' ) ).status, 404 );
} );

test( 'an unsigned, forged or old webhook is refused', async () => {
	state.buy( 'one', 'eingeparkt_single' );
	const event  = { type: 'checkout.session.completed', data: { object: state.sessions.cs_test_one } };
	const forged = signedEvent( 'wrong', event );

	assert.equal( ( await call( '/webhook', { method: 'POST', body: '{}' } ) ).status, 400 );
	assert.equal( ( await call( '/webhook', { method: 'POST', ...forged } ) ).status, 400 );
	assert.equal( ( await hook( event.type, event.data.object, now() - 600 ) ).status, 400 );
	assert.equal( state.mails.length, 0 );
} );

test( 'a key works on as many sites as were paid for', async () => {
	const key = await purchase();

	const first = await ( await post( '/v1/activate', { key, site: 'https://one.example.com' } ) ).json();
	assert.deepEqual( [ first.license.status, first.license.used, first.license.sites ], [ 'active', 1, 1 ] );
	assert.equal( ( await post( '/v1/activate', { key, site: 'https://www.one.example.com/' } ) ).status, 200 );

	const second = await post( '/v1/activate', { key, site: 'https://two.example.com' } );
	assert.equal( second.status, 409 );
	assert.equal( ( await second.json() ).error, 'limit' );

	await post( '/v1/deactivate', { key, site: 'https://one.example.com' } );
	assert.equal( ( await post( '/v1/activate', { key, site: 'https://two.example.com' } ) ).status, 200 );
	assert.equal( ( await post( '/v1/activate', { key: 'EP-NOPE', site: 'https://two.example.com' } ) ).status, 404 );
	assert.equal( ( await post( '/v1/activate', { key, site: '' } ) ).status, 400 );
} );

test( 'a site that has not asked for a month gives its place away', async () => {
	const key = await purchase();
	await post( '/v1/activate', { key, site: 'https://gone.example.com' } );
	env.DB.sqlite.prepare( 'UPDATE activations SET seen_at = ?' ).run( now() - 31 * DAY );

	assert.equal( ( await post( '/v1/activate', { key, site: 'https://new.example.com' } ) ).status, 200 );
	assert.equal( ( await update( key, 'https://gone.example.com' ) ).license.status, 'inactive' );
} );

test( 'everybody learns of a new version, only a licensed site can download it', async () => {
	const key  = await purchase();
	const site = 'https://one.example.com';

	const without = await update( '', site );
	assert.equal( without.license, null );
	assert.equal( without.release.tag_name, 'v9.9.9' );
	assert.deepEqual( without.release.assets, [] );
	assert.equal( ( await update( 'EP-NOPE', site ) ).license.status, 'unknown' );
	assert.deepEqual( ( await update( key, site ) ).release.assets, [] );

	await post( '/v1/activate', { key, site } );
	const licensed = await update( key, site );
	assert.equal( licensed.license.status, 'active' );

	const link     = licensed.release.assets[ 0 ].browser_download_url;
	const download = await call( link );
	assert.equal( download.status, 302 );
	assert.equal( download.headers.get( 'Location' ), remote.origin + '/zip' );
	assert.equal( ( await call( link.replace( /.(?=\/eingeparkt)/, ( char ) => 'a' === char ? 'b' : 'a' ) ) ).status, 403 );
	assert.equal( ( await call( '/v1/download/nonsense/eingeparkt.zip' ) ).status, 403 );

	await post( '/v1/deactivate', { key, site } );
	assert.equal( ( await call( link ) ).status, 403 );
} );

test( 'a cancelled subscription ends the licence, a late payment does not', async () => {
	const key          = await purchase();
	const site         = 'https://one.example.com';
	const subscription = state.subscriptions.sub_one;
	await post( '/v1/activate', { key, site } );

	subscription.status = 'past_due';
	await hook( 'customer.subscription.updated', subscription );
	assert.equal( ( await update( key, site ) ).license.status, 'active' );

	subscription.cancel_at_period_end = true;
	await hook( 'customer.subscription.updated', subscription );
	assert.equal( ( await update( key, site ) ).license.ends, true );

	subscription.status = 'canceled';
	await hook( 'customer.subscription.deleted', subscription );
	const ended = await update( key, site );
	assert.equal( ended.license.status, 'expired' );
	assert.deepEqual( ended.release.assets, [] );
	assert.equal( ( await post( '/v1/activate', { key, site } ) ).status, 403 );
} );

test( 'a licence ends on its own when the renewal never arrives', async () => {
	const key  = await purchase();
	const site = 'https://one.example.com';
	await post( '/v1/activate', { key, site } );

	env.DB.sqlite.prepare( 'UPDATE licenses SET expires_at = ?' ).run( now() - 13 * DAY );
	assert.equal( ( await update( key, site ) ).license.status, 'active' );
	env.DB.sqlite.prepare( 'UPDATE licenses SET expires_at = ?' ).run( now() - 15 * DAY );
	assert.equal( ( await update( key, site ) ).license.status, 'expired' );
} );

test( 'a larger plan brings more sites', async () => {
	const key = await purchase();

	state.subscriptions.sub_one.items.data[ 0 ].price = state.prices[ 0 ];
	await hook( 'customer.subscription.updated', state.subscriptions.sub_one );
	assert.equal( ( await ( await post( '/v1/activate', { key, site: 'https://one.example.com' } ) ).json() ).license.sites, 10 );
} );

test( 'the portal opens for the owner of the key', async () => {
	const key = await purchase();

	assert.equal( ( await ( await post( '/v1/portal', { key } ) ).json() ).url, 'https://billing.stripe.com/p/session/cus_one' );
	assert.equal( ( await post( '/v1/portal', { key: '' } ) ).status, 404 );
} );
