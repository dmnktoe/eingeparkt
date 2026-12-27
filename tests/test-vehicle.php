<?php

define( 'ABSPATH', __DIR__ . '/wp-stubs/' );
define( 'FAHRZEUGSYNC_CPT', 'fahrzeuge' );
define( 'FAHRZEUGSYNC_CRON_HOOK', 'fahrzeugsync_import_event' );
define( 'FAHRZEUGSYNC_DIR', dirname( __DIR__ ) . '/' );
define( 'FAHRZEUGSYNC_URL', 'https://example.invalid/plugins/fahrzeugsync/' );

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
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-signals.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-importer.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-logos.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-settings.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-vehicle.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-energy.php';
require_once __DIR__ . '/wp-fake.php';

/**
 * @param array $meta
 * @return Fahrzeugsync_Vehicle
 */
function fahrzeugsync_vehicle_with( array $meta ) {
	$post_id = wp_insert_post(
		array(
			'post_type'  => FAHRZEUGSYNC_CPT,
			'post_title' => 'Test vehicle',
		)
	);

	foreach ( $meta as $key => $value ) {
		update_post_meta( $post_id, $key, $value );
	}

	return new Fahrzeugsync_Vehicle( $post_id );
}

fahrzeugsync_section( 'Access to individual fields' );

fahrzeugsync_fake_reset();
$v = fahrzeugsync_vehicle_with(
	array(
		'make'  => 'Audi',
		'empty' => '',
		'space' => '   ',
	)
);

fahrzeugsync_assert( 'field present', 'Audi', $v->get( 'make' ) );
fahrzeugsync_assert( 'missing field is empty', '', $v->get( 'nosuchfield' ) );
fahrzeugsync_assert( 'missing field with a default', '–', $v->get( 'nosuchfield', '–' ) );
fahrzeugsync_assert( 'empty field falls back to the default', '–', $v->get( 'empty', '–' ) );
fahrzeugsync_assert( 'whitespace only counts as empty', '–', $v->get( 'space', '–' ) );
fahrzeugsync_assert( 'has() with a present field', true, $v->has( 'make' ) );
fahrzeugsync_assert( 'has() with an empty field', false, $v->has( 'empty' ) );
fahrzeugsync_assert( 'has() with whitespace', false, $v->has( 'space' ) );

fahrzeugsync_section( 'Vehicle without a post' );

$none = new Fahrzeugsync_Vehicle( 0 );
fahrzeugsync_assert( 'get() returns the default', '', $none->get( 'make' ) );
fahrzeugsync_assert( 'no images', array(), $none->images() );
fahrzeugsync_assert( 'no highlights', array(), $none->highlights() );
fahrzeugsync_assert( 'no features', array(), $none->features() );
fahrzeugsync_assert( 'no warnings', array(), $none->warnings() );

fahrzeugsync_section( 'Price' );

fahrzeugsync_fake_reset();
$v = fahrzeugsync_vehicle_with(
	array(
		'price'    => '32.900',
		'currency' => 'EUR',
	)
);
fahrzeugsync_assert( 'euro as a symbol', '32.900 €', $v->price() );

$v = fahrzeugsync_vehicle_with(
	array(
		'price'    => '31.000',
		'currency' => 'CHF',
	)
);
fahrzeugsync_assert( 'other currency spelled out', '31.000 CHF', $v->price() );

$v = fahrzeugsync_vehicle_with( array( 'price' => '9.500' ) );
fahrzeugsync_assert( 'euro applies without a currency field', '9.500 €', $v->price() );

$v = fahrzeugsync_vehicle_with( array( 'currency' => 'EUR' ) );
fahrzeugsync_assert( 'no price, no text', '', $v->price() );

fahrzeugsync_section( 'VAT' );

$v = fahrzeugsync_vehicle_with(
	array(
		'vatable'  => 'true',
		'vat_rate' => '19',
	)
);
fahrzeugsync_assert( 'reclaimable, with a rate', 'incl. 19% VAT', $v->vat_note() );

$v = fahrzeugsync_vehicle_with(
	array(
		'vatable'  => 'true',
		'vat_rate' => '19.00',
	)
);
fahrzeugsync_assert( 'trailing zeros dropped', 'incl. 19% VAT', $v->vat_note() );

$v = fahrzeugsync_vehicle_with( array( 'vatable' => 'true' ) );
fahrzeugsync_assert( 'reclaimable, no rate', 'incl. VAT', $v->vat_note() );

$v = fahrzeugsync_vehicle_with( array( 'vatable' => 'false' ) );
fahrzeugsync_assert( 'not reclaimable is stated', 'VAT not reclaimable', $v->vat_note() );

fahrzeugsync_section( 'Key figures' );

$v = fahrzeugsync_vehicle_with( array( 'mileage' => '78,000' ) );
fahrzeugsync_assert( 'mileage with unit', '78,000 km', $v->mileage() );

$v = fahrzeugsync_vehicle_with( array() );
fahrzeugsync_assert( 'no mileage, no text', '', $v->mileage() );

$v = fahrzeugsync_vehicle_with( array( 'power' => '150' ) );
fahrzeugsync_assert( 'power in kW and hp', '150 kW (204 hp)', $v->power() );

$v = fahrzeugsync_vehicle_with( array( 'power' => '0' ) );
fahrzeugsync_assert( 'zero kW yields no text', '', $v->power() );

$v = fahrzeugsync_vehicle_with( array( 'firstRegistration' => '2021-03-01' ) );
fahrzeugsync_assert( 'first registration as MM.YYYY', '03.2021', $v->first_registration() );

$v = fahrzeugsync_vehicle_with( array( 'firstRegistration' => 'unknown' ) );
fahrzeugsync_assert( 'unparseable date survives', 'unknown', $v->first_registration() );

fahrzeugsync_section( 'Inspection: both cases' );

$v = fahrzeugsync_vehicle_with( array( 'nextInspection' => '2027-11-01' ) );
fahrzeugsync_assert( 'with a date', 'Inspection valid until 11.2027', $v->inspection() );

$v = fahrzeugsync_vehicle_with( array( 'newHuAu' => 'New inspection on purchase' ) );
fahrzeugsync_assert( 'falls back to newHuAu', 'New inspection on purchase', $v->inspection() );

$v = fahrzeugsync_vehicle_with(
	array(
		'nextInspection' => '2027-11-01',
		'newHuAu'        => 'New inspection on purchase',
	)
);
fahrzeugsync_assert( 'the date takes precedence', 'Inspection valid until 11.2027', $v->inspection() );

$v = fahrzeugsync_vehicle_with( array() );
fahrzeugsync_assert( 'neither', '', $v->inspection() );

fahrzeugsync_section( 'Highlights' );

$v          = fahrzeugsync_vehicle_with(
	array(
		'mileage'           => '78,000',
		'firstRegistration' => '2021-03-01',
		'power'             => '150',
		'gearbox'           => 'Automatic',
	)
);
$highlights = $v->highlights();

fahrzeugsync_assert( 'empty rows are dropped', 4, count( $highlights ) );
fahrzeugsync_assert( 'no fuel entry', false, isset( $highlights['Fuel'] ) );
fahrzeugsync_assert( 'order is preserved', 'Mileage', key( $highlights ) );
fahrzeugsync_assert( 'value is formatted', '78,000 km', $highlights['Mileage'] );

$facts = $v->facts();
fahrzeugsync_assert( 'the facts carry the same figures under fixed keys', array( 'mileage', 'registration', 'power', 'gearbox' ), array_keys( $facts ) );
fahrzeugsync_assert( 'with the label beside the value', 'Mileage', $facts['mileage']['label'] );
fahrzeugsync_assert( 'and the value formatted', '78,000 km', $facts['mileage']['value'] );

fahrzeugsync_section( 'Specifications, grouped' );

$v     = fahrzeugsync_vehicle_with(
	array(
		'condition'                        => 'Used vehicle',
		'cubic_capacity'                   => '1,968',
		'emissionFuelConsumption_Combined' => '5.4',
		'emissionFuelConsumption_CO2'      => '142',
		'combinedPowerConsumption'         => '',
	)
);
$specs = $v->specifications();

fahrzeugsync_assert( 'only populated groups', array( 'Vehicle', 'Engine & transmission', 'Energy & environment' ), array_keys( $specs ) );
fahrzeugsync_assert( 'displacement with unit', '1,968 cm³', $specs['Engine & transmission']['Displacement'] );
fahrzeugsync_assert( 'consumption with unit', '5.4 l/100 km', $specs['Energy & environment']['Consumption, combined'] );
fahrzeugsync_assert( 'CO2 with its own unit', '142 g/km', $specs['Energy & environment']['CO₂ emissions, combined'] );
fahrzeugsync_assert( 'empty power consumption is dropped', false, isset( $specs['Energy & environment']['Power consumption, combined'] ) );
fahrzeugsync_assert( 'an empty group disappears entirely', false, isset( $specs['Other'] ) );

fahrzeugsync_section( 'Features' );

$keys     = Fahrzeugsync_Json_Mapper::feature_keys();
$v        = fahrzeugsync_vehicle_with(
	array(
		$keys[0] => 'Central locking',
		$keys[1] => '',
		$keys[2] => 'ABS',
	)
);
$features = $v->features();

fahrzeugsync_assert( 'only set features', 2, count( $features ) );
fahrzeugsync_assert( 'sorted alphabetically', array( 'ABS', 'Central locking' ), $features );

$stored = fahrzeugsync_vehicle_with(
	array(
		'feature_keys' => 'BLUETOOTH',
		'BLUETOOTH'    => 'Bluetooth',
		$keys[0]       => 'Central locking',
	)
);
fahrzeugsync_assert( 'the stored index decides', array( 'Bluetooth' ), $stored->features() );

$emptied = fahrzeugsync_vehicle_with(
	array(
		'feature_keys' => '',
		'ABS'          => 'ABS',
	)
);
fahrzeugsync_assert( 'an emptied index is an answer, not a gap', array(), $emptied->features() );

fahrzeugsync_section( 'Warnings' );

$v = fahrzeugsync_vehicle_with( array( 'damageUnrepaired' => 'true' ) );
fahrzeugsync_assert( 'unrepaired damage', array( 'Damaged, unrepaired' ), $v->warnings() );

$v = fahrzeugsync_vehicle_with( array( 'roadWorthy' => 'false' ) );
fahrzeugsync_assert( 'not roadworthy', array( 'Not roadworthy' ), $v->warnings() );

$v = fahrzeugsync_vehicle_with(
	array(
		'damageUnrepaired' => 'false',
		'roadWorthy'       => 'true',
	)
);
fahrzeugsync_assert( 'unremarkable vehicle', array(), $v->warnings() );

$v = fahrzeugsync_vehicle_with( array() );
fahrzeugsync_assert( 'no data, no warning', array(), $v->warnings() );

fahrzeugsync_section( 'Phone number' );

$v = fahrzeugsync_vehicle_with(
	array(
		'seller_phone_country_calling_code' => '49',
		'seller_phone_area_code'            => '069',
		'seller_phone_number'               => '1234567',
	)
);
fahrzeugsync_assert( 'leading zero dropped before the country code', '+49 69 1234567', $v->seller_phone() );

$v = fahrzeugsync_vehicle_with(
	array(
		'seller_phone_area_code' => '069',
		'seller_phone_number'    => '1234567',
	)
);
fahrzeugsync_assert( 'without a country code', '069 1234567', $v->seller_phone() );

$v = fahrzeugsync_vehicle_with(
	array(
		'seller_phone_country_calling_code' => '49',
		'seller_phone_area_code'            => '069',
	)
);
fahrzeugsync_assert( 'no number, no fragment', '', $v->seller_phone() );

fahrzeugsync_section( 'Images' );

fahrzeugsync_fake_reset();
$post_id                                       = wp_insert_post(
	array(
		'post_type'  => FAHRZEUGSYNC_CPT,
		'post_title' => 'Audi A4',
	)
);
$GLOBALS['wp_fake']['attachments'][ $post_id ] = array( 501, 502 );

$v      = new Fahrzeugsync_Vehicle( $post_id );
$images = $v->images();

fahrzeugsync_assert( 'both attachments', 2, count( $images ) );
fahrzeugsync_assert( 'large variant', 'https://example.invalid/image-501-large.jpg', $images[0]['url'] );
fahrzeugsync_assert( 'thumbnail at medium size', 'https://example.invalid/image-501-medium.jpg', $images[0]['thumb'] );
fahrzeugsync_assert( 'alt text from the title', 'Audi A4', $images[0]['alt'] );

fahrzeugsync_section( 'End-to-end with a real ad from the fixtures' );

fahrzeugsync_fake_reset();

$fixture = json_decode( file_get_contents( __DIR__ . '/fixtures/search-2-ads.json' ), true );
$detail  = json_decode( file_get_contents( __DIR__ . '/fixtures/ad-detail.json' ), true );

$client          = new Fahrzeugsync_Fake_Client();
$client->pages   = array(
	1 => array(
		'ads'       => array( $fixture['ads'][0] ),
		'max_pages' => 1,
		'capped'    => false,
	),
);
$client->details = array( (string) $fixture['ads'][0]['mobileAdId'] => $detail );

$importer = new Fahrzeugsync_Importer( $client, new Fahrzeugsync_Json_Mapper( new Fahrzeugsync_Fake_Refdata() ) );
$stats    = $importer->run();

fahrzeugsync_assert( 'one vehicle created', 1, $stats['created'] );

$post_id = array_keys( fahrzeugsync_fake( 'posts' ) )[0];
$v       = new Fahrzeugsync_Vehicle( $post_id );

fahrzeugsync_assert( 'price readable', true, '' !== $v->price() );
fahrzeugsync_assert( 'mileage readable', true, '' !== $v->mileage() );
fahrzeugsync_assert( 'power readable', true, '' !== $v->power() );
fahrzeugsync_assert( 'first registration readable', true, '' !== $v->first_registration() );
fahrzeugsync_assert( 'inspection readable', true, '' !== $v->inspection() );
fahrzeugsync_assert( 'seller readable', true, '' !== $v->seller() );
fahrzeugsync_assert( 'phone number readable', true, '' !== $v->seller_phone() );
fahrzeugsync_assert( 'highlights complete', 5, count( $v->highlights() ) );
fahrzeugsync_assert( 'several specification groups', true, count( $v->specifications() ) >= 3 );
fahrzeugsync_assert( 'features detected', true, count( $v->features() ) > 5 );
fahrzeugsync_assert( 'images from the detail call', 2, count( $v->images() ) );
fahrzeugsync_assert( 'VAT note present', true, '' !== $v->vat_note() );

fahrzeugsync_section( 'Price signals' );

fahrzeugsync_fake_reset();
$v = fahrzeugsync_vehicle_with(
	array(
		'price'             => '46,000',
		'price_reference'   => '50,000',
		'price_reduced'     => '2026-07-20',
		'creationDate'      => '2026-07-27',
		'priceRating_key'   => 'GOOD_PRICE',
		'priceRating_badge' => 'Good price',
	)
);

fahrzeugsync_assert( 'the previous price with its currency', '50,000 €', $v->previous_price() );
fahrzeugsync_assert( 'the rating', 'Good price', $v->price_rating() );
fahrzeugsync_assert( 'its key for the styling', 'good-price', $v->price_rating_key() );
fahrzeugsync_assert( 'listed three days ago is new', true, $v->is_new() );
fahrzeugsync_assert( 'both badges, newest first', array( 'new', 'reduced' ), array_column( $v->signals(), 'type' ) );
fahrzeugsync_assert( 'each with a label and a type', array( 'label', 'type' ), array_keys( $v->signals()[0] ) );

$old = fahrzeugsync_vehicle_with(
	array(
		'price'           => '46,000',
		'price_reference' => '50,000',
		'price_reduced'   => '2026-06-20',
		'creationDate'    => '2026-07-23',
	)
);
fahrzeugsync_assert( 'a reduction older than 30 days is no longer shown', '', $old->previous_price() );
fahrzeugsync_assert( 'a vehicle listed seven days ago is no longer new', false, $old->is_new() );
fahrzeugsync_assert( 'no badges then', array(), $old->signals() );

update_option(
	Fahrzeugsync_Settings::OPTION,
	array(
		'price_rating'  => 'no',
		'price_reduced' => 'no',
		'new_badge'     => 'no',
	)
);
fahrzeugsync_assert( 'switched off: no previous price', '', $v->previous_price() );
fahrzeugsync_assert( 'no rating', '', $v->price_rating() );
fahrzeugsync_assert( 'no badges', array(), $v->signals() );
delete_option( Fahrzeugsync_Settings::OPTION );

fahrzeugsync_result();
