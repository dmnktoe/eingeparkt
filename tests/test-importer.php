<?php

define( 'ABSPATH', __DIR__ . '/wp-stubs/' );
define( 'FAHRZEUGSYNC_CPT', 'fahrzeuge' );
define( 'FAHRZEUGSYNC_CRON_HOOK', 'fahrzeugsync_import_event' );

require_once __DIR__ . '/bootstrap.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-str.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-num.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-date.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-client.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-creole.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-refdata.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-json-mapper.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-sync-plan.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-log.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-images.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-price-history.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-settings.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-vehicle.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-signals.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-importer.php';
require_once __DIR__ . '/wp-fake.php';

/**
 * @param string $id
 * @param string $modified
 * @param array  $overrides
 * @return array
 */
function fahrzeugsync_ad( $id, $modified = '2026-07-28T18:29:13+02:00', array $overrides = array() ) {
	return array_merge(
		array(
			'mobileAdId'        => $id,
			'modificationDate'  => $modified,
			'vehicleClass'      => 'Car',
			'category'          => 'EstateCar',
			'make'              => 'AUDI',
			'model'             => 'A4',
			'modelDescription'  => 'A4 Avant 40 TDI quattro',
			'condition'         => 'USED',
			'firstRegistration' => '2021-03',
			'mileage'           => 78000,
			'power'             => 150,
			'gearbox'           => 'AUTOMATIC_GEAR',
			'fuel'              => 'DIESEL',
			'price'             => array(
				'consumerPriceGross' => '32.900 €',
				'consumerPriceNet'   => '27.647 €',
				'currency'           => 'EUR',
				'vatRate'            => '19',
			),
			'images'            => array(
				array(
					'hash' => 'hash-' . $id . '-1',
					'xxxl' => 'https://img.example.invalid/' . $id . '-1.jpg',
				),
			),
			'seller'            => array( 'companyName' => 'Example Motors' ),
		),
		$overrides
	);
}

/**
 * @param string $id
 * @return array
 */
function fahrzeugsync_detail( $id ) {
	return array(
		'mobileAdId'           => $id,
		'description'          => 'First line\\\\Second line',
		'plainTextDescription' => "First line\nSecond line",
		'seller'               => array(
			'companyName' => 'Example Motors',
			'email'       => 'kontakt@example.invalid',
			'phones'      => array(
				array(
					'internationalPrefix' => 49,
					'nationalPrefix'      => '069',
					'number'              => '1234567',
				),
			),
		),
	);
}

/**
 * @param array $ads
 * @param array $overrides
 * @return array
 */
function fahrzeugsync_setup( array $ads, array $overrides = array() ) {
	$client        = new Fahrzeugsync_Fake_Client();
	$client->pages = array(
		1 => array(
			'ads'       => $ads,
			'max_pages' => 1,
			'capped'    => false,
		),
	);

	foreach ( $ads as $ad ) {
		$client->details[ (string) $ad['mobileAdId'] ] = fahrzeugsync_detail( (string) $ad['mobileAdId'] );
	}

	foreach ( $overrides as $key => $value ) {
		$client->$key = $value;
	}

	$mapper = new Fahrzeugsync_Json_Mapper( new Fahrzeugsync_Fake_Refdata() );

	return array( new Fahrzeugsync_Importer( $client, $mapper ), $client );
}

function fahrzeugsync_post_for( $ad_id ) {
	foreach ( fahrzeugsync_fake( 'meta' ) as $post_id => $meta ) {
		if ( isset( $meta[ Fahrzeugsync_Importer::META_AD_ID ] ) && (string) $ad_id === (string) $meta[ Fahrzeugsync_Importer::META_AD_ID ] ) {
			return $post_id;
		}
	}

	return 0;
}

fahrzeugsync_section( 'Preconditions' );

fahrzeugsync_fake_reset();
list( $importer ) = fahrzeugsync_setup( array(), array( 'credentials' => false ) );
$result           = $importer->run();
fahrzeugsync_assert( 'no credentials: error', 'fahrzeugsync_no_credentials', $result->get_error_code() );

fahrzeugsync_fake_reset();
list( $importer ) = fahrzeugsync_setup( array(), array( 'seller' => false ) );
$result           = $importer->run();
fahrzeugsync_assert( 'no seller ID: error', 'fahrzeugsync_no_seller', $result->get_error_code() );

fahrzeugsync_fake_reset();
set_transient( Fahrzeugsync_Importer::LOCK, time(), 900 );
list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '1' ) ) );
$result                    = $importer->run();
fahrzeugsync_assert( 'import already running: error', 'fahrzeugsync_locked', $result->get_error_code() );
fahrzeugsync_assert( 'a locked run does not call the API', 0, count( $client->searched ) );

fahrzeugsync_section( 'Initial import: empty site, two vehicles in the feed' );

fahrzeugsync_fake_reset();
list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '111' ), fahrzeugsync_ad( '222' ) ) );
$stats                     = $importer->run();

fahrzeugsync_assert( 'no error', false, is_wp_error( $stats ) );
fahrzeugsync_assert( 'two seen', 2, $stats['seen'] );
fahrzeugsync_assert( 'two created', 2, $stats['created'] );
fahrzeugsync_assert( 'nothing updated', 0, $stats['updated'] );
fahrzeugsync_assert( 'nothing removed', 0, $stats['removed'] );
fahrzeugsync_assert( 'nothing pending', 0, $stats['pending'] );
fahrzeugsync_assert( 'counted as a full sync', true, $stats['full'] );
fahrzeugsync_assert( 'two posts exist', 2, count( fahrzeugsync_fake( 'posts' ) ) );

$post_111 = fahrzeugsync_post_for( '111' );
fahrzeugsync_assert( 'post for 111 exists', true, $post_111 > 0 );
fahrzeugsync_assert(
	'title from make and modelDescription',
	'L:AUDI A4 Avant 40 TDI quattro',
	fahrzeugsync_fake( 'posts' )[ $post_111 ]['post_title']
);
fahrzeugsync_assert( 'ad ID in meta', '111', get_post_meta( $post_111, Fahrzeugsync_Importer::META_AD_ID, true ) );
fahrzeugsync_assert( 'mileage in meta', '78,000', get_post_meta( $post_111, 'mileage', true ) );
fahrzeugsync_assert( 'raw value for the facet', 78000, get_post_meta( $post_111, 'mileage_raw', true ) );

fahrzeugsync_section( 'Initial import: detail call, description, images' );

fahrzeugsync_assert( 'details fetched for both', 2, count( $client->fetched ) );
fahrzeugsync_assert_contains(
	'description from the detail call in the post content',
	'First line',
	fahrzeugsync_fake( 'posts' )[ $post_111 ]['post_content']
);
fahrzeugsync_assert_contains(
	'CREOLE break became <br> in the rendered field',
	'First line<br>Second line',
	get_post_meta( $post_111, 'enriched_description', true )
);
fahrzeugsync_assert( 'phone number from the detail call', '1234567', get_post_meta( $post_111, 'seller_phone_number', true ) );
fahrzeugsync_assert( 'seller name from the detail call', 'Example Motors', get_post_meta( $post_111, 'seller', true ) );
fahrzeugsync_assert( 'two images downloaded', 2, $stats['images'] );
fahrzeugsync_assert( 'featured image set', true, has_post_thumbnail( $post_111 ) );
fahrzeugsync_assert(
	'image hashes remembered',
	array( 'hash-111-1' ),
	get_post_meta( $post_111, Fahrzeugsync_Images::META_LIST, true )
);

fahrzeugsync_section( 'Initial import: state after the run' );

fahrzeugsync_assert( 'lock released again', false, get_transient( Fahrzeugsync_Importer::LOCK ) );
fahrzeugsync_assert( 'watermark set', true, '' !== (string) get_option( Fahrzeugsync_Importer::OPT_WATERMARK, '' ) );
fahrzeugsync_assert( 'statistics stored', 2, get_option( Fahrzeugsync_Importer::OPT_LAST_RUN )['created'] );
fahrzeugsync_assert_contains( 'log entry written', 'Full sync', Fahrzeugsync_Log::entries()[0]['message'] );
fahrzeugsync_assert( 'exactly one inventory query', 1, $GLOBALS['wpdb']->queries );
fahrzeugsync_assert( 'no follow-up scheduled', 0, count( fahrzeugsync_fake( 'scheduled' ) ) );

fahrzeugsync_section( 'Follow-up run: nothing changed' );

$GLOBALS['wpdb']->queries  = 0;
list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '111' ), fahrzeugsync_ad( '222' ) ) );
$stats                     = $importer->run();

fahrzeugsync_assert( 'both skipped', 2, $stats['skipped'] );
fahrzeugsync_assert( 'nothing created', 0, $stats['created'] );
fahrzeugsync_assert( 'nothing updated', 0, $stats['updated'] );
fahrzeugsync_assert( 'no detail call', 0, count( $client->fetched ) );
fahrzeugsync_assert( 'no images re-downloaded', 0, $stats['images'] );
fahrzeugsync_assert( 'still two posts', 2, count( fahrzeugsync_fake( 'posts' ) ) );
fahrzeugsync_assert( 'watermark was sent along', true, '' !== $client->searched[0]['since'] );

fahrzeugsync_section( 'A vehicle changed on mobile.de' );

$before                    = get_post_meta( fahrzeugsync_post_for( '111' ), Fahrzeugsync_Importer::META_HASH, true );
list( $importer, $client ) = fahrzeugsync_setup(
	array(
		fahrzeugsync_ad( '111', '2026-07-29T10:00:00+02:00', array( 'mileage' => 79500 ) ),
		fahrzeugsync_ad( '222' ),
	)
);
$stats                     = $importer->run();

fahrzeugsync_assert( 'one updated', 1, $stats['updated'] );
fahrzeugsync_assert( 'one skipped', 1, $stats['skipped'] );
fahrzeugsync_assert( 'only the changed one is fetched', array( '111' ), $client->fetched );
fahrzeugsync_assert( 'new mileage', '79,500', get_post_meta( fahrzeugsync_post_for( '111' ), 'mileage', true ) );
fahrzeugsync_assert( 'content hash changed', true, get_post_meta( fahrzeugsync_post_for( '111' ), Fahrzeugsync_Importer::META_HASH, true ) !== $before );
fahrzeugsync_assert( 'same images, no reload', 0, $stats['images'] );
fahrzeugsync_assert( 'no second post for 111', 2, count( fahrzeugsync_fake( 'posts' ) ) );

fahrzeugsync_section( 'The price drops' );

$post_111 = fahrzeugsync_post_for( '111' );
fahrzeugsync_assert( 'the price seen at the import is remembered', 1, count( Fahrzeugsync_Price_History::load( $post_111 ) ) );

update_post_meta( $post_111, Fahrzeugsync_Price_History::META, array( array( time() - 40 * 86400, 34900 ) ) );
list( $importer, $client ) = fahrzeugsync_setup(
	array(
		fahrzeugsync_ad( '111', '2026-07-29T10:30:00+02:00', array( 'price' => array( 'consumerPriceGross' => '31900' ) ) ),
		fahrzeugsync_ad( '222' ),
	)
);
$importer->run();

fahrzeugsync_assert( 'the new price joins the history', array( 34900, 31900 ), array_column( Fahrzeugsync_Price_History::load( $post_111 ), 1 ) );
fahrzeugsync_assert( 'the previous price is written for the page', '34,900', get_post_meta( $post_111, 'price_reference', true ) );
fahrzeugsync_assert( 'with the day of the reduction', true, '' !== get_post_meta( $post_111, 'price_reduced', true ) );

list( $importer, $client ) = fahrzeugsync_setup(
	array(
		fahrzeugsync_ad( '111', '2026-07-29T11:00:00+02:00', array( 'price' => array( 'consumerPriceGross' => '33900' ) ) ),
		fahrzeugsync_ad( '222' ),
	)
);
$importer->run();

fahrzeugsync_assert( 'a rise takes the reduction back', '', get_post_meta( $post_111, 'price_reference', true ) );

fahrzeugsync_section( 'The dealer swaps a photo' );

list( $importer, $client ) = fahrzeugsync_setup(
	array(
		fahrzeugsync_ad(
			'111',
			'2026-07-29T12:00:00+02:00',
			array(
				'images' => array(
					array(
						'hash' => 'hash-111-NEW',
						'xxxl' => 'https://img.example.invalid/111-new.jpg',
					),
				),
			)
		),
	)
);
$stats                     = $importer->run();

fahrzeugsync_assert( 'image re-downloaded', 1, $stats['images'] );
fahrzeugsync_assert(
	'new hash stored',
	array( 'hash-111-NEW' ),
	get_post_meta( fahrzeugsync_post_for( '111' ), Fahrzeugsync_Images::META_LIST, true )
);
fahrzeugsync_assert( 'only one attachment on the post', 1, count( fahrzeugsync_fake( 'attachments' )[ fahrzeugsync_post_for( '111' ) ] ) );

fahrzeugsync_section( 'More work than fits into one pass' );

fahrzeugsync_fake_reset();
list( $importer, $client ) = fahrzeugsync_setup(
	array( fahrzeugsync_ad( '1' ), fahrzeugsync_ad( '2' ), fahrzeugsync_ad( '3' ), fahrzeugsync_ad( '4' ), fahrzeugsync_ad( '5' ) )
);
$stats                     = $importer->run( array( 'batch' => 2 ) );

fahrzeugsync_assert( 'two in this pass', 2, $stats['created'] );
fahrzeugsync_assert( 'three remain pending', 3, $stats['pending'] );
fahrzeugsync_assert( 'follow-up scheduled, on a hook of its own', array( Fahrzeugsync_Importer::FOLLOWUP_HOOK ), fahrzeugsync_fake( 'scheduled' ) );

Fahrzeugsync_Importer::schedule_followup();
fahrzeugsync_assert( 'and only once, however often a pass asks', array( Fahrzeugsync_Importer::FOLLOWUP_HOOK ), fahrzeugsync_fake( 'scheduled' ) );
fahrzeugsync_assert(
	'watermark is held back',
	'',
	(string) get_option( Fahrzeugsync_Importer::OPT_WATERMARK, '' )
);

$stats = $importer->run( array( 'batch' => 2 ) );
fahrzeugsync_assert( 'next two', 2, $stats['created'] );
fahrzeugsync_assert( 'one remains pending', 1, $stats['pending'] );

$stats = $importer->run( array( 'batch' => 2 ) );
fahrzeugsync_assert( 'last vehicle', 1, $stats['created'] );
fahrzeugsync_assert( 'nothing pending any more', 0, $stats['pending'] );
fahrzeugsync_assert( 'all five created', 5, count( fahrzeugsync_fake( 'posts' ) ) );
fahrzeugsync_assert( 'only now the watermark', true, '' !== (string) get_option( Fahrzeugsync_Importer::OPT_WATERMARK, '' ) );

fahrzeugsync_section( 'The API answers with an error' );

fahrzeugsync_fake_reset();
fahrzeugsync_fake_seed_vehicle( '111' );
fahrzeugsync_fake_seed_vehicle( '222' );

list( $importer, $client ) = fahrzeugsync_setup(
	array(),
	array( 'search_error' => new WP_Error( 'fahrzeugsync_http_503', 'Service Unavailable' ) )
);
$result                    = $importer->run( array( 'full' => true ) );

fahrzeugsync_assert( 'run ends with a WP_Error', true, is_wp_error( $result ) );
fahrzeugsync_assert( 'nothing moved to trash', 0, count( fahrzeugsync_fake( 'trashed' ) ) );
fahrzeugsync_assert( 'inventory untouched', 2, count( fahrzeugsync_fake( 'posts' ) ) );
fahrzeugsync_assert_contains( 'reason in the log', 'Service Unavailable', Fahrzeugsync_Log::entries()[0]['message'] );
fahrzeugsync_assert( 'lock released regardless', false, get_transient( Fahrzeugsync_Importer::LOCK ) );

fahrzeugsync_section( 'The detail call fails, the vehicle is left alone' );

fahrzeugsync_fake_reset();
list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '111' ) ) );
$client->details           = array();
$stats                     = $importer->run();

fahrzeugsync_assert( 'nothing is created from a listing alone', 0, $stats['created'] );
fahrzeugsync_assert( 'it counts as failed', 1, $stats['failed'] );
fahrzeugsync_assert( 'no post written', 0, count( fahrzeugsync_fake( 'posts' ) ) );
fahrzeugsync_assert( 'the watermark stays, so the next run lists it again', '', (string) get_option( Fahrzeugsync_Importer::OPT_WATERMARK, '' ) );
fahrzeugsync_assert_contains( 'failure logged', 'Detail call failed', Fahrzeugsync_Log::entries()[1]['message'] );

fahrzeugsync_fake_reset();
$post_id = fahrzeugsync_fake_seed_vehicle( '111', '2026-07-01T00:00:00+02:00' );
update_post_meta( $post_id, 'power', '108 kW' );
list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '111' ) ) );
$client->details           = array();
$stats                     = $importer->run();

fahrzeugsync_assert( 'an existing vehicle keeps what only the detail call knows', '108 kW', get_post_meta( $post_id, 'power', true ) );
fahrzeugsync_assert( 'and is not marked as current', '2026-07-01T00:00:00+02:00', get_post_meta( $post_id, Fahrzeugsync_Importer::META_MODIFIED, true ) );

fahrzeugsync_section( 'One image cannot be downloaded' );

fahrzeugsync_fake_reset();
$GLOBALS['wp_fake']['unloadable'] = array( 'https://img.example.invalid/111-2.jpg' );

list( $importer, $client ) = fahrzeugsync_setup(
	array(
		fahrzeugsync_ad(
			'111',
			'2026-07-28T18:29:13+02:00',
			array(
				'images' => array(
					array(
						'hash' => 'a',
						'xxxl' => 'https://img.example.invalid/111-1.jpg',
					),
					array(
						'hash' => 'b',
						'xxxl' => 'https://img.example.invalid/111-2.jpg',
					),
				),
			)
		),
	)
);
$stats                     = $importer->run();

fahrzeugsync_assert( 'vehicle created', 1, $stats['created'] );
fahrzeugsync_assert( 'one image instead of two', 1, $stats['images'] );
fahrzeugsync_assert( 'featured image set regardless', true, has_post_thumbnail( fahrzeugsync_post_for( '111' ) ) );
fahrzeugsync_assert_contains( 'noted in the log', 'Image could not be downloaded', Fahrzeugsync_Log::entries()[1]['message'] );

fahrzeugsync_section( 'The API reports more vehicles than it hands out' );

fahrzeugsync_fake_reset();
list( $importer, $client )  = fahrzeugsync_setup( array( fahrzeugsync_ad( '111' ) ) );
$client->pages[1]['capped'] = true;
$importer->run();

fahrzeugsync_assert_contains(
	'warning in the log',
	'This reconciliation is incomplete',
	Fahrzeugsync_Log::entries()[1]['message']
);

fahrzeugsync_section( 'Removal: the normal case after a full sync' );

fahrzeugsync_fake_reset();
foreach ( array( '1', '2', '3', '4', '5', '6', '7', '8', '9', '10' ) as $id ) {
	fahrzeugsync_fake_seed_vehicle( $id );
}
$sold = fahrzeugsync_post_for( '10' );
update_post_meta( $sold, Fahrzeugsync_Price_History::META, array( array( time() - 40 * 86400, 34900 ) ) );

$ads = array();
foreach ( array( '1', '2', '3', '4', '5', '6', '7', '8', '9' ) as $id ) {
	$ads[] = fahrzeugsync_ad( $id );
}
list( $importer, $client ) = fahrzeugsync_setup( $ads );
$stats                     = $importer->run( array( 'full' => true ) );

fahrzeugsync_assert( 'one removed', 1, $stats['removed'] );
fahrzeugsync_assert( 'exactly the sold post', array( $sold ), fahrzeugsync_fake( 'trashed' ) );
fahrzeugsync_assert( 'trashed, not deleted', 'trash', fahrzeugsync_fake( 'posts' )[ $sold ]['post_status'] );
fahrzeugsync_assert( 'all posts still present', 10, count( fahrzeugsync_fake( 'posts' ) ) );
fahrzeugsync_assert( 'its price history is forgotten, so a return is no reduction', array(), Fahrzeugsync_Price_History::load( $sold ) );

fahrzeugsync_section( 'Guard 1: never remove after a partial pass' );

fahrzeugsync_fake_reset();
foreach ( array( '1', '2', '3', '4', '5' ) as $id ) {
	fahrzeugsync_fake_seed_vehicle( $id );
}
update_option( Fahrzeugsync_Importer::OPT_WATERMARK, '2026-07-01T00:00:00Z' );

list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '1' ) ) );
$stats                     = $importer->run();

fahrzeugsync_assert( 'recognised as an incremental sync', false, $stats['full'] );
fahrzeugsync_assert( 'nothing removed', 0, $stats['removed'] );
fahrzeugsync_assert( 'trash empty', 0, count( fahrzeugsync_fake( 'trashed' ) ) );

fahrzeugsync_section( 'Guard 2: a run that saw no vehicle at all' );

fahrzeugsync_fake_reset();
foreach ( array( '1', '2', '3', '4', '5' ) as $id ) {
	fahrzeugsync_fake_seed_vehicle( $id );
}
list( $importer, $client ) = fahrzeugsync_setup( array() );
$stats                     = $importer->run( array( 'full' => true ) );

fahrzeugsync_assert( 'no vehicle seen', 0, $stats['seen'] );
fahrzeugsync_assert( 'nothing removed', 0, $stats['removed'] );
fahrzeugsync_assert( 'inventory complete', 5, count( fahrzeugsync_fake( 'posts' ) ) );
fahrzeugsync_assert_contains(
	'abort explained',
	'did not see a single vehicle',
	Fahrzeugsync_Log::entries()[1]['message']
);

fahrzeugsync_section( 'Guard 3: more than 30 percent at once' );

fahrzeugsync_fake_reset();
foreach ( range( 1, 20 ) as $id ) {
	fahrzeugsync_fake_seed_vehicle( (string) $id );
}
$ads = array();
foreach ( range( 1, 12 ) as $id ) {
	$ads[] = fahrzeugsync_ad( (string) $id );
}
list( $importer, $client ) = fahrzeugsync_setup( $ads );
$stats                     = $importer->run(
	array(
		'full'  => true,
		'batch' => 100,
	)
);

fahrzeugsync_assert( 'eight of 20 would have gone', 0, $stats['removed'] );
fahrzeugsync_assert( 'nothing in the trash', 0, count( fahrzeugsync_fake( 'trashed' ) ) );
fahrzeugsync_assert_contains(
	'abort states the count and the limit',
	'8 of 20 vehicles would be removed (limit 6)',
	Fahrzeugsync_Log::entries()[1]['message']
);

fahrzeugsync_section( 'Floor: small inventories stay workable' );

fahrzeugsync_fake_reset();
foreach ( array( '1', '2', '3', '4' ) as $id ) {
	fahrzeugsync_fake_seed_vehicle( $id );
}
list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '1' ), fahrzeugsync_ad( '2' ), fahrzeugsync_ad( '3' ) ) );
$stats                     = $importer->run( array( 'full' => true ) );

fahrzeugsync_assert( 'a quarter exceeds 30 percent but stays under the floor', 1, $stats['removed'] );

fahrzeugsync_section( 'A vehicle reappears' );

fahrzeugsync_fake_reset();
$post_id = fahrzeugsync_fake_seed_vehicle( '111' );
wp_trash_post( $post_id );
$GLOBALS['wp_fake']['trashed'] = array();

list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '111' ) ) );
$stats                     = $importer->run( array( 'full' => true ) );

fahrzeugsync_assert( 'no second post', 1, count( fahrzeugsync_fake( 'posts' ) ) );
fahrzeugsync_assert( 'the existing one was updated', 1, $stats['updated'] );
fahrzeugsync_assert( 'published again', 'publish', fahrzeugsync_fake( 'posts' )[ $post_id ]['post_status'] );

fahrzeugsync_section( 'A badge that has run its time' );

fahrzeugsync_fake_reset();
list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '111', '2026-07-28T18:29:13+02:00', array( 'creationDate' => '2026-07-28T09:00:00+02:00' ) ), fahrzeugsync_ad( '222' ) ) );
$importer->run();
$arrived = fahrzeugsync_post_for( '111' );

fahrzeugsync_assert( 'a vehicle that has just arrived is remembered as showing it', 'new', get_post_meta( $arrived, Fahrzeugsync_Signals::META, true ) );
fahrzeugsync_assert( 'one without a badge is not', '', get_post_meta( fahrzeugsync_post_for( '222' ), Fahrzeugsync_Signals::META, true ) );
fahrzeugsync_assert( 'while the badge still shows, nothing is saved again', 0, Fahrzeugsync_Signals::refresh() );

update_post_meta( $arrived, 'creationDate', '2026-07-01' );
$GLOBALS['wp_fake']['updated'] = array();
update_option( Fahrzeugsync_Importer::OPT_WATERMARK, '' );

list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '111', '2026-07-28T18:29:13+02:00', array( 'creationDate' => '2026-07-28T09:00:00+02:00' ) ), fahrzeugsync_ad( '222' ) ) );
$stats                     = $importer->run( array( 'full' => true ) );

fahrzeugsync_assert( 'the vehicle itself did not change', 2, $stats['skipped'] );
fahrzeugsync_assert( 'but the full sync noticed the badge has ended', '', get_post_meta( $arrived, Fahrzeugsync_Signals::META, true ) );
fahrzeugsync_assert( 'and saved that post again, for the page caches', array( $arrived ), fahrzeugsync_fake( 'updated' ) );
fahrzeugsync_assert( 'once: the next look finds nothing to do', 0, Fahrzeugsync_Signals::refresh() );

fahrzeugsync_section( 'force: re-read unchanged vehicles anyway' );

fahrzeugsync_fake_reset();
fahrzeugsync_fake_seed_vehicle( '111', '2026-07-28T18:29:13+02:00' );

list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '111' ) ) );
$stats                     = $importer->run( array( 'force' => true ) );

fahrzeugsync_assert( 'nothing skipped', 0, $stats['skipped'] );
fahrzeugsync_assert( 'updated', 1, $stats['updated'] );
fahrzeugsync_assert( 'detail call happened', array( '111' ), $client->fetched );

fahrzeugsync_section( 'A partial image failure is not recorded as complete' );

fahrzeugsync_fake_reset();
$GLOBALS['wp_fake']['unloadable'] = array( 'https://img.example.invalid/111-b.jpg' );

$three_images = array(
	array(
		'hash' => 'a',
		'xxxl' => 'https://img.example.invalid/111-a.jpg',
	),
	array(
		'hash' => 'b',
		'xxxl' => 'https://img.example.invalid/111-b.jpg',
	),
	array(
		'hash' => 'c',
		'xxxl' => 'https://img.example.invalid/111-c.jpg',
	),
);

list( $importer, $client ) = fahrzeugsync_setup(
	array( fahrzeugsync_ad( '111', '2026-07-28T18:29:13+02:00', array( 'images' => $three_images ) ) )
);
$stats                     = $importer->run();
$post_id                   = fahrzeugsync_post_for( '111' );

fahrzeugsync_assert( 'two of three landed', 2, $stats['images'] );
fahrzeugsync_assert( 'only the successful hashes stored', array( 'a', 'c' ), get_post_meta( $post_id, Fahrzeugsync_Images::META_LIST, true ) );
fahrzeugsync_assert(
	'the gap is still visible to the next run',
	true,
	Fahrzeugsync_Sync_Plan::images_changed( get_post_meta( $post_id, Fahrzeugsync_Images::META_LIST, true ), $three_images )
);

fahrzeugsync_section( 'The next run repairs it' );

$GLOBALS['wp_fake']['unloadable'] = array();
$GLOBALS['wp_fake']['downloaded'] = array();

list( $importer, $client ) = fahrzeugsync_setup(
	array( fahrzeugsync_ad( '111', '2026-07-28T18:29:13+02:00', array( 'images' => $three_images ) ) )
);
$stats                     = $importer->run( array( 'force' => true ) );

fahrzeugsync_assert( 'only the missing one is fetched', 1, $stats['images'] );
fahrzeugsync_assert( 'all three attached, in order', array( 'a', 'b', 'c' ), get_post_meta( fahrzeugsync_post_for( '111' ), Fahrzeugsync_Images::META_LIST, true ) );
fahrzeugsync_assert( 'complete set on file', array( 'a', 'b', 'c' ), get_post_meta( $post_id, Fahrzeugsync_Images::META_LIST, true ) );

fahrzeugsync_section( 'A complete set is not fetched again' );

$GLOBALS['wp_fake']['downloaded'] = array();
list( $importer, $client )        = fahrzeugsync_setup(
	array( fahrzeugsync_ad( '111', '2026-07-28T18:29:13+02:00', array( 'images' => $three_images ) ) )
);
$stats                            = $importer->run();

fahrzeugsync_assert( 'nothing re-downloaded', 0, count( fahrzeugsync_fake( 'downloaded' ) ) );
fahrzeugsync_assert( 'skipped as unchanged', 1, $stats['skipped'] );

fahrzeugsync_section( 'More images than the cap does not loop forever' );

fahrzeugsync_fake_reset();
$many = array();
foreach ( range( 1, Fahrzeugsync_Images::MAX + 5 ) as $n ) {
	$many[] = array(
		'hash' => 'h' . $n,
		'xxxl' => 'https://img.example.invalid/111-' . $n . '.jpg',
	);
}

list( $importer, $client ) = fahrzeugsync_setup(
	array( fahrzeugsync_ad( '111', '2026-07-28T18:29:13+02:00', array( 'images' => $many ) ) )
);
$stats                     = $importer->run();
$post_id                   = fahrzeugsync_post_for( '111' );

fahrzeugsync_assert( 'capped at MAX_IMAGES', Fahrzeugsync_Images::MAX, $stats['images'] );

$GLOBALS['wp_fake']['downloaded'] = array();
list( $importer, $client )        = fahrzeugsync_setup(
	array( fahrzeugsync_ad( '111', '2026-07-28T18:29:13+02:00', array( 'images' => $many ) ) )
);
$stats                            = $importer->run( array( 'force' => true ) );

fahrzeugsync_assert( 'a forced re-read does not re-download', 0, count( fahrzeugsync_fake( 'downloaded' ) ) );
fahrzeugsync_assert( 'and adds no images', 0, $stats['images'] );

fahrzeugsync_section( 'A vehicle gone from mobile.de goes to the trash, its pictures go for good' );

fahrzeugsync_fake_reset();
foreach ( array( '1', '2', '3', '4', '5' ) as $seed ) {
	fahrzeugsync_fake_seed_vehicle( $seed );
}

$ads = array();
foreach ( array( '1', '2', '3', '4' ) as $seed ) {
	$ads[] = fahrzeugsync_ad( $seed );
}
list( $importer, $client ) = fahrzeugsync_setup( $ads );

$sold                                       = fahrzeugsync_post_for( '5' );
$GLOBALS['wp_fake']['attachments'][ $sold ] = array( 901, 902 );
update_post_meta( $sold, Fahrzeugsync_Images::META_LIST, array( 'a', 'b' ) );

$importer->run( array( 'full' => true ) );

fahrzeugsync_assert( 'the sold one is in the trash', 'trash', fahrzeugsync_fake( 'posts' )[ $sold ]['post_status'] );
fahrzeugsync_assert( 'its pictures are deleted', 0, count( fahrzeugsync_fake( 'attachments' )[ $sold ] ) );
fahrzeugsync_assert( 'and so is the list of them, so a return downloads them again', '', get_post_meta( $sold, Fahrzeugsync_Images::META_LIST, true ) );

fahrzeugsync_section( 'Permanent deletion takes the pictures with it' );

$GLOBALS['wp_fake']['attachments'][ $sold ] = array( 903 );
Fahrzeugsync_Images::delete_for( $sold );
fahrzeugsync_assert( 'attachments gone', 0, count( fahrzeugsync_fake( 'attachments' )[ $sold ] ) );

fahrzeugsync_section( 'A changes-only run notices a vehicle that left mobile.de' );

fahrzeugsync_fake_reset();
foreach ( array( '1', '2', '3' ) as $seed ) {
	fahrzeugsync_fake_seed_vehicle( $seed );
}
update_option( Fahrzeugsync_Importer::OPT_WATERMARK, '2026-07-28T18:00:00+02:00' );

list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '1' ), fahrzeugsync_ad( '2' ) ), array( 'total' => 2 ) );
$gone                      = fahrzeugsync_post_for( '3' );
$stats                     = $importer->run();

fahrzeugsync_assert( 'the size of the inventory was asked for', 1, $client->totals_asked );
fahrzeugsync_assert( 'the pass became a full one', true, $stats['full'] );
fahrzeugsync_assert( 'the second listing was unfiltered', '', end( $client->searched )['since'] );
fahrzeugsync_assert( 'the vehicle that left is in the trash', 'trash', fahrzeugsync_fake( 'posts' )[ $gone ]['post_status'] );
fahrzeugsync_assert( 'one removed', 1, $stats['removed'] );

fahrzeugsync_section( 'When the counts agree, the run stays a changes-only one' );

fahrzeugsync_fake_reset();
foreach ( array( '1', '2' ) as $seed ) {
	fahrzeugsync_fake_seed_vehicle( $seed );
}
update_option( Fahrzeugsync_Importer::OPT_WATERMARK, '2026-07-28T18:00:00+02:00' );

list( $importer, $client ) = fahrzeugsync_setup( array(), array( 'total' => 2 ) );
$stats                     = $importer->run();

fahrzeugsync_assert( 'not a full pass', false, $stats['full'] );
fahrzeugsync_assert( 'one listing only', 1, count( $client->searched ) );
fahrzeugsync_assert( 'nothing removed', 0, $stats['removed'] );

fahrzeugsync_section( 'A vehicle new in this pass is counted before comparing' );

fahrzeugsync_fake_reset();
foreach ( array( '1', '2' ) as $seed ) {
	fahrzeugsync_fake_seed_vehicle( $seed );
}
update_option( Fahrzeugsync_Importer::OPT_WATERMARK, '2026-07-28T18:00:00+02:00' );

list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '9' ) ), array( 'total' => 3 ) );
$stats                     = $importer->run();

fahrzeugsync_assert( 'two on the site plus one new is what mobile.de lists', false, $stats['full'] );
fahrzeugsync_assert( 'the new one is created', 1, $stats['created'] );

fahrzeugsync_section( 'No answer about the size is no reason for a full pass' );

fahrzeugsync_fake_reset();
fahrzeugsync_fake_seed_vehicle( '1' );
update_option( Fahrzeugsync_Importer::OPT_WATERMARK, '2026-07-28T18:00:00+02:00' );

list( $importer, $client ) = fahrzeugsync_setup( array(), array( 'total' => new WP_Error( 'http', 'timeout' ) ) );
$stats                     = $importer->run();

fahrzeugsync_assert( 'still a changes-only pass', false, $stats['full'] );

fahrzeugsync_section( 'Reloading a single vehicle' );

fahrzeugsync_fake_reset();
list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '777' ) ) );
$importer->run();

$post_id = fahrzeugsync_post_for( '777' );
fahrzeugsync_assert( 'imported first', true, $post_id > 0 );

$client->details['777'] = array_merge(
	fahrzeugsync_ad( '777' ),
	fahrzeugsync_detail( '777' ),
	array( 'mileage' => 91000 )
);

delete_post_meta( $post_id, Fahrzeugsync_Importer::META_HASH );
$before  = count( $client->searched );
$outcome = $importer->refresh( '777' );

fahrzeugsync_assert( 'no error', false, is_wp_error( $outcome ) );
fahrzeugsync_assert( 'recognised as an update', 'updated', $outcome['outcome'] );
fahrzeugsync_assert( 'the new mileage landed', 91000, (int) get_post_meta( $post_id, 'mileage_raw', true ) );
fahrzeugsync_assert( 'no search call was needed', $before, count( $client->searched ) );

fahrzeugsync_section( 'Reloading fails loudly' );

fahrzeugsync_assert( 'without an ad ID', 'fahrzeugsync_no_ad_id', $importer->refresh( '' )->get_error_code() );
fahrzeugsync_assert( 'for an unknown ad', 'fahrzeugsync_not_found', $importer->refresh( 'does-not-exist' )->get_error_code() );

fahrzeugsync_fake_reset();
list( $importer ) = fahrzeugsync_setup( array(), array( 'credentials' => false ) );
fahrzeugsync_assert( 'without credentials', 'fahrzeugsync_no_credentials', $importer->refresh( '777' )->get_error_code() );

fahrzeugsync_section( 'A pass stops on the clock instead of being killed by it' );

fahrzeugsync_fake_reset();
$ads = array();
foreach ( array( '1', '2', '3', '4', '5' ) as $seed ) {
	$ads[] = fahrzeugsync_ad( $seed );
}

list( $importer, $client ) = fahrzeugsync_setup( $ads );
$stats                     = $importer->run( array( 'budget' => 0 ) );

fahrzeugsync_assert( 'only the first vehicle was done', 1, $stats['created'] );
fahrzeugsync_assert( 'the rest is pending', 4, $stats['pending'] );
fahrzeugsync_assert( 'and comes back on the next run', true, in_array( Fahrzeugsync_Importer::FOLLOWUP_HOOK, fahrzeugsync_fake( 'scheduled' ), true ) );
fahrzeugsync_assert( 'the lock is released either way', 0, Fahrzeugsync_Importer::locked_since() );

fahrzeugsync_section( 'A full listing settles what is sold, even with batches left' );

fahrzeugsync_fake_reset();
foreach ( array( '1', '2', '3', '4', '5' ) as $seed ) {
	fahrzeugsync_fake_seed_vehicle( $seed, '2026-01-01T00:00:00.000Z' );
}
$gone = fahrzeugsync_fake_seed_vehicle( '6', '2026-01-01T00:00:00.000Z' );

$ads = array();
foreach ( array( '1', '2', '3', '4', '5' ) as $seed ) {
	$ads[] = fahrzeugsync_ad( $seed );
}

list( $importer, $client ) = fahrzeugsync_setup( $ads );
$stats                     = $importer->run(
	array(
		'full'   => true,
		'budget' => 0,
	)
);

fahrzeugsync_assert( 'work is left over', true, $stats['pending'] > 0 );
fahrzeugsync_assert( 'the vehicle the listing no longer names is removed right away', 1, $stats['removed'] );
fahrzeugsync_assert( 'into the bin', 'trash', fahrzeugsync_fake( 'posts' )[ $gone ]['post_status'] );
fahrzeugsync_assert( 'the ones still listed stay', 'publish', fahrzeugsync_fake( 'posts' )[ fahrzeugsync_post_for( '5' ) ]['post_status'] );
fahrzeugsync_assert( 'the watermark did not move: the batches are not done', '', (string) get_option( Fahrzeugsync_Importer::OPT_WATERMARK, '' ) );

$stats = $importer->run();
fahrzeugsync_assert( 'the next pass finds nothing more to remove', 0, $stats['removed'] );

fahrzeugsync_section( 'A listing cut short removes nothing' );

fahrzeugsync_fake_reset();
foreach ( array( '1', '2', '9' ) as $seed ) {
	fahrzeugsync_fake_seed_vehicle( $seed, '2026-01-01T00:00:00.000Z' );
}
$unread = fahrzeugsync_post_for( '9' );

list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '1' ) ) );
$client->pages             = array(
	1 => array(
		'ads'       => array( fahrzeugsync_ad( '1' ) ),
		'max_pages' => 3,
		'capped'    => false,
	),
	2 => array(
		'ads'       => array( fahrzeugsync_ad( '2' ) ),
		'max_pages' => 3,
		'capped'    => false,
	),
	3 => array(
		'ads'       => array( fahrzeugsync_ad( '9' ) ),
		'max_pages' => 3,
		'capped'    => false,
	),
);

$stats = $importer->run(
	array(
		'full'   => true,
		'budget' => 0,
	)
);

fahrzeugsync_assert( 'it stopped before the last page', true, count( $client->searched ) < 3 );
fahrzeugsync_assert( 'the unread vehicle was not trashed', 'publish', fahrzeugsync_fake( 'posts' )[ $unread ]['post_status'] );
fahrzeugsync_assert( 'nothing was removed at all', 0, $stats['removed'] );
fahrzeugsync_assert( 'the watermark did not move', '', (string) get_option( Fahrzeugsync_Importer::OPT_WATERMARK, '' ) );
fahrzeugsync_assert( 'and the run comes back', true, in_array( Fahrzeugsync_Importer::FOLLOWUP_HOOK, fahrzeugsync_fake( 'scheduled' ), true ) );

fahrzeugsync_section( 'Images are only replaced once the new ones are in' );

fahrzeugsync_fake_reset();
list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '111' ) ) );
$importer->run();

$post_id = fahrzeugsync_post_for( '111' );
$before  = fahrzeugsync_fake( 'attachments' )[ $post_id ];

fahrzeugsync_assert( 'imported to begin with', true, count( $before ) > 0 );

$GLOBALS['wp_fake']['unloadable'] = array( 'https://img.example.invalid/111-x.jpg' );

$vanished = array(
	array(
		'hash' => 'x',
		'xxxl' => 'https://img.example.invalid/111-x.jpg',
	),
);

list( $importer, $client ) = fahrzeugsync_setup(
	array( fahrzeugsync_ad( '111', '2026-07-29T10:00:00+02:00', array( 'images' => $vanished ) ) )
);
$stats                     = $importer->run();

fahrzeugsync_assert( 'nothing new landed', 0, $stats['images'] );
fahrzeugsync_assert( 'the old gallery is still there', $before, fahrzeugsync_fake( 'attachments' )[ $post_id ] );
fahrzeugsync_assert( 'and so is the featured image', true, has_post_thumbnail( $post_id ) );

fahrzeugsync_section( 'The date stored is the one the next run compares against' );

fahrzeugsync_fake_reset();
$GLOBALS['wp_fake']['unloadable'] = array();

$listed                    = '2026-07-28T18:29:13+02:00';
list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '111', $listed ) ) );

$client->details['111'] = array_merge(
	fahrzeugsync_detail( '111' ),
	array( 'modificationDate' => '2026-07-28T16:29:13.000Z' )
);

$importer->run();
$post_id = fahrzeugsync_post_for( '111' );

fahrzeugsync_assert( 'the search result wins', $listed, get_post_meta( $post_id, Fahrzeugsync_Importer::META_MODIFIED, true ) );

list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '111', $listed ) ) );
$client->details['111']    = array_merge(
	fahrzeugsync_detail( '111' ),
	array( 'modificationDate' => '2026-07-28T16:29:13.000Z' )
);
$stats                     = $importer->run();

fahrzeugsync_assert( 'so the vehicle comes out as unchanged', 1, $stats['skipped'] );
fahrzeugsync_assert( 'and is not written again', 0, $stats['updated'] );

fahrzeugsync_section( 'Other post types are left alone' );

fahrzeugsync_fake_reset();
$other                                       = wp_insert_post(
	array(
		'post_type'  => 'post',
		'post_title' => 'An ordinary post',
	)
);
$GLOBALS['wp_fake']['attachments'][ $other ] = array( 901, 902 );

Fahrzeugsync_Images::delete_for( $other );
fahrzeugsync_assert( 'untouched', 2, count( fahrzeugsync_fake( 'attachments' )[ $other ] ) );

fahrzeugsync_section( 'A full sync stays full across its passes' );

fahrzeugsync_fake_reset();
update_option( Fahrzeugsync_Importer::OPT_WATERMARK, '2026-07-28T16:28:13+00:00' );

$five = array();
foreach ( array( '1', '2', '3', '4', '5' ) as $id ) {
	$five[] = fahrzeugsync_ad( $id );
}

list( $importer, $client ) = fahrzeugsync_setup( $five );
$stats                     = $importer->run(
	array(
		'full'  => true,
		'batch' => 2,
	)
);

fahrzeugsync_assert( 'the first pass does its batch', 2, $stats['created'] );
fahrzeugsync_assert( 'and says what is left', 3, $stats['pending'] );
fahrzeugsync_assert( 'the watermark is gone, not merely ignored', '', (string) get_option( Fahrzeugsync_Importer::OPT_WATERMARK, '' ) );

list( $importer, $client ) = fahrzeugsync_setup( $five );
$stats                     = $importer->run( array( 'batch' => 2 ) );

fahrzeugsync_assert( 'the second pass is still a full one', true, $stats['full'] );
fahrzeugsync_assert( 'and carries on where the first stopped', 2, $stats['created'] );

list( $importer, $client ) = fahrzeugsync_setup( $five );
$stats                     = $importer->run( array( 'batch' => 2 ) );

fahrzeugsync_assert( 'the third finishes', 0, $stats['pending'] );
fahrzeugsync_assert( 'all five are there', 5, count( fahrzeugsync_fake( 'posts' ) ) );
fahrzeugsync_assert( 'and only now is there a watermark again', true, '' !== (string) get_option( Fahrzeugsync_Importer::OPT_WATERMARK, '' ) );

fahrzeugsync_section( 'A forced sync makes progress instead of repeating its first batch' );

list( $importer, $client ) = fahrzeugsync_setup( $five );
$first                     = $importer->run(
	array(
		'force' => true,
		'batch' => 2,
	)
);
list( $importer, $client ) = fahrzeugsync_setup( $five );
$second                    = $importer->run( array( 'batch' => 2 ) );
list( $importer, $client ) = fahrzeugsync_setup( $five );
$third                     = $importer->run( array( 'batch' => 2 ) );

fahrzeugsync_assert( 'every vehicle is read again exactly once', 5, $first['updated'] + $second['updated'] + $third['updated'] );
fahrzeugsync_assert( 'and the last pass leaves nothing', 0, $third['pending'] );

fahrzeugsync_section( 'Vehicles in the bin are not inventory' );

fahrzeugsync_fake_reset();
foreach ( array( '1', '2', '3', '4', '5', '6', '7', '8' ) as $id ) {
	$post_id = fahrzeugsync_fake_seed_vehicle( $id );
	if ( (int) $id > 4 ) {
		wp_trash_post( $post_id );
	}
}
$GLOBALS['wp_fake']['trashed'] = array();

list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '1' ), fahrzeugsync_ad( '2' ), fahrzeugsync_ad( '3' ) ) );
$stats                     = $importer->run( array( 'full' => true ) );

fahrzeugsync_assert( 'four sold earlier do not trip the guard for the fifth', 1, $stats['removed'] );
fahrzeugsync_assert( 'and are not binned a second time', 1, count( fahrzeugsync_fake( 'trashed' ) ) );

fahrzeugsync_section( 'A field the ad lost is deleted' );

fahrzeugsync_fake_reset();
list( $importer, $client )                  = fahrzeugsync_setup( array( fahrzeugsync_ad( '111' ) ) );
$client->details['111']['navigationSystem'] = true;
$importer->run();
$post_id = fahrzeugsync_post_for( '111' );

fahrzeugsync_assert( 'the feature is stored', true, '' !== (string) get_post_meta( $post_id, 'NAVIGATION_SYSTEM', true ) );

list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '111', '2026-07-29T09:00:00+02:00' ) ) );
unset( $client->details['111']['navigationSystem'] );
$importer->run( array( 'full' => true ) );

fahrzeugsync_assert( 'and gone once the dealer removed it', '', (string) get_post_meta( $post_id, 'NAVIGATION_SYSTEM', true ) );

fahrzeugsync_section( 'When the plugin reads more fields, every vehicle is read once more' );

fahrzeugsync_fake_reset();
$kept = fahrzeugsync_fake_seed_vehicle( '1' );
update_option( Fahrzeugsync_Importer::OPT_WATERMARK, '2026-07-28T18:00:00+02:00' );
update_option( Fahrzeugsync_Importer::OPT_MAPPING, Fahrzeugsync_Json_Mapper::VERSION - 1 );

list( $importer, $client ) = fahrzeugsync_setup( array( fahrzeugsync_ad( '1' ) ), array( 'total' => 1 ) );
$stats                     = $importer->run();

fahrzeugsync_assert( 'the pass reads the full listing', true, $stats['full'] );
fahrzeugsync_assert( 'and writes the vehicle again', 1, $stats['updated'] );
fahrzeugsync_assert( 'the new mapping is remembered', Fahrzeugsync_Json_Mapper::VERSION, (int) get_option( Fahrzeugsync_Importer::OPT_MAPPING ) );
fahrzeugsync_assert_contains( 'the log says why', 'reads every vehicle again', implode( "\n", array_map( array( 'Fahrzeugsync_Log', 'line' ), Fahrzeugsync_Log::entries() ) ) );

list( $importer, $client ) = fahrzeugsync_setup( array(), array( 'total' => 1 ) );
$stats                     = $importer->run();

fahrzeugsync_assert( 'the next run is a changes-only one again', false, $stats['full'] );

fahrzeugsync_section( 'An aborted run is on record' );

fahrzeugsync_fake_reset();
fahrzeugsync_fake_seed_vehicle( '111' );
list( $importer, $client ) = fahrzeugsync_setup(
	array( fahrzeugsync_ad( '111' ) ),
	array( 'search_error' => new WP_Error( 'fahrzeugsync_http', 'mobile.de responded with HTTP 401.' ) )
);
$result                    = $importer->run();
$last                      = get_option( Fahrzeugsync_Importer::OPT_LAST_RUN );

fahrzeugsync_assert( 'the run ends with the error', true, is_wp_error( $result ) );
fahrzeugsync_assert( 'the record names it', 'mobile.de responded with HTTP 401.', isset( $last['error'] ) ? $last['error'] : '' );
fahrzeugsync_assert( 'and the lock is released', false, get_transient( Fahrzeugsync_Importer::LOCK ) );

fahrzeugsync_result();
