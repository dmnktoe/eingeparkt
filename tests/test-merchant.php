<?php

define( 'ABSPATH', __DIR__ . '/wp-stubs/' );
define( 'FAHRZEUGSYNC_CPT', 'fahrzeuge' );
define( 'FAHRZEUGSYNC_DIR', dirname( __DIR__ ) . '/' );

$GLOBALS['fahrzeugsync_test_filters'] = array();

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['fahrzeugsync_test_filters'][ $hook ][] = $callback;

	return true;
}

function apply_filters( $hook, $value ) {
	$args = array_slice( func_get_args(), 1 );

	if ( empty( $GLOBALS['fahrzeugsync_test_filters'][ $hook ] ) ) {
		return $value;
	}

	foreach ( $GLOBALS['fahrzeugsync_test_filters'][ $hook ] as $callback ) {
		$value   = call_user_func_array( $callback, $args );
		$args[0] = $value;
	}

	return $value;
}

function get_permalink( $post = 0 ) {
	return 'https://example.com/fahrzeuge/vehicle-' . (int) $post . '/';
}

function wp_strip_all_tags( $text ) {
	return trim( strip_tags( (string) $text ) );
}

function wp_specialchars_decode( $text, $quote_style = ENT_NOQUOTES ) {
	return html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
}

require_once __DIR__ . '/bootstrap.php';
foreach ( array( 'str', 'num', 'date', 'client', 'creole', 'refdata', 'json-mapper', 'vehicle', 'energy', 'settings', 'merchant' ) as $fahrzeugsync_class ) {
	require_once FAHRZEUGSYNC_DIR . 'includes/class-fahrzeugsync-' . $fahrzeugsync_class . '.php';
}
require_once __DIR__ . '/wp-fake.php';

/**
 * @param array $meta
 * @param int[] $images
 * @return Fahrzeugsync_Vehicle
 */
function fahrzeugsync_merchant_vehicle( array $meta, array $images = array( 501, 502 ) ) {
	$post_id = wp_insert_post(
		array(
			'post_type'  => FAHRZEUGSYNC_CPT,
			'post_title' => 'Audi A4 Avant 2.0 TDI &amp; more',
		)
	);

	foreach ( $meta as $key => $value ) {
		update_post_meta( $post_id, $key, $value );
	}

	$GLOBALS['wp_fake']['attachments'][ $post_id ] = $images;

	return new Fahrzeugsync_Vehicle( $post_id );
}

/** @return array */
function fahrzeugsync_merchant_used_diesel() {
	return array(
		'vehicleListingID'                 => '412345678',
		'class_key'                        => 'Car',
		'category_key'                     => 'EstateCar',
		'condition_key'                    => 'USED',
		'make'                             => 'Audi',
		'model'                            => 'A4',
		'price_raw'                        => '24990',
		'currency'                         => 'EUR',
		'mileage_raw'                      => '58000',
		'firstRegistration'                => '2021-03',
		'firstRegistration_year'           => '2021',
		'exteriorColor'                    => 'Black',
		'vin'                              => 'WAUZZZ8K0BA000000',
		'fuel_key'                         => 'DIESEL',
		'consumption_unit'                 => 'LITER',
		'emissionFuelConsumption_Combined' => '5.1',
		'emissionFuelConsumption_CO2'      => '134',
		'co2Class'                         => 'D',
		'emissionClass_key'                => 'EURO6D_TEMP',
		'enriched_description'             => "<p>Well kept.</p>\n<p>Two\towners.</p>",
		'feature_keys'                     => 'navigationSystem,parkingSensors',
		'navigationSystem'                 => 'Navigation system',
		'parkingSensors'                   => 'Parking sensors, front and rear',
	);
}

fahrzeugsync_section( 'A used diesel estate, as Google reads it' );

fahrzeugsync_fake_reset();
Fahrzeugsync_Settings::update( array( 'merchant_store_code' => 'Store-01' ) );
$diesel = fahrzeugsync_merchant_vehicle( fahrzeugsync_merchant_used_diesel() );
$row    = Fahrzeugsync_Merchant::row( $diesel );

fahrzeugsync_assert( 'the ad number is the id', '412345678', $row['id'] );
fahrzeugsync_assert( 'the title without entities', 'Audi A4 Avant 2.0 TDI & more', $row['title'] );
fahrzeugsync_assert( 'a plain description on one line', 'Well kept. Two owners.', $row['description'] );
fahrzeugsync_assert( 'the vehicle page', 'https://example.com/fahrzeuge/vehicle-100/', $row['link'] );
fahrzeugsync_assert( 'the page with the store placeholder', 'https://example.com/fahrzeuge/vehicle-100/?store={store_code}', $row['link_template'] );
fahrzeugsync_assert( 'the first picture in full size', 'https://example.invalid/image-501-full.jpg', $row['image_link'] );
fahrzeugsync_assert( 'the others as additional pictures', 'https://example.invalid/image-502-full.jpg', $row['additional_image_link'] );
fahrzeugsync_assert( 'price with two decimals and currency', '24990.00 EUR', $row['price'] );
fahrzeugsync_assert( 'used', 'used', $row['condition'] );
fahrzeugsync_assert( 'brand and model', array( 'Audi', 'A4' ), array( $row['brand'], $row['model'] ) );
fahrzeugsync_assert( 'year of first registration', '2021', $row['year'] );
fahrzeugsync_assert( 'mileage in km', '58000 km', $row['mileage'] );
fahrzeugsync_assert( 'first registration as a date', '2021-03-01', $row['date_first_registered'] );
fahrzeugsync_assert( 'estate car is a station wagon', 'station_wagon', $row['body_style'] );
fahrzeugsync_assert( 'diesel', 'diesel', $row['engine'] );
fahrzeugsync_assert( 'combined fuel consumption', '5.1 l/100km', $row['fuel_consumption'] );
fahrzeugsync_assert( 'no electric values', array( '', '', '' ), array( $row['energy_consumption'], $row['electric_range'], $row['fuel_consumption_discharged_battery'] ) );
fahrzeugsync_assert( 'CO₂ in g/km', '134 g/km', $row['co2_emissions'] );
fahrzeugsync_assert( 'Euro 6d-TEMP', 'euro6d-TEMP', $row['emissions_standard'] );
fahrzeugsync_assert( 'the CO₂ class as WLTP certification', array( 'BMWK', 'WLTP', 'D' ), array( $row['certification:certification_authority'], $row['certification:certification_name'], $row['certification:certification_value'] ) );
fahrzeugsync_assert( 'options without commas of their own', 'Navigation system, Parking sensors  front and rear', $row['vehicle_option'] );
fahrzeugsync_assert( 'the store code from the settings', 'Store-01', $row['store_code'] );
fahrzeugsync_assert( 'sold in store', 'in_store', $row['vehicle_fulfillment(option)'] );
fahrzeugsync_assert( 'meant for vehicle ads', 'vehicle_ads', $row['included_destination'] );
fahrzeugsync_assert( 'nothing missing', array(), Fahrzeugsync_Merchant::problems( $diesel, $row ) );

fahrzeugsync_section( 'Plug-in hybrid and electric car' );

fahrzeugsync_fake_reset();
$phev = Fahrzeugsync_Merchant::row(
	fahrzeugsync_merchant_vehicle(
		array_merge(
			fahrzeugsync_merchant_used_diesel(),
			array(
				'fuel_key'                         => 'HYBRID',
				'plugInHybrid'                     => 'true',
				'emissionFuelConsumption_Combined' => '6.2',
				'weightedFuelConsumption'          => '1.3',
				'weightedPowerConsumption'         => '18.40',
				'electricRangeEaer'                => '62',
				'electricRange'                    => '58',
				'emissionFuelConsumption_CO2'      => '29',
				'co2Class'                         => 'B',
			)
		)
	)
);

fahrzeugsync_assert( 'a plug-in hybrid', 'plug-in_hybrid', $phev['engine'] );
fahrzeugsync_assert( 'weighted fuel consumption', '1.3 l/100km', $phev['fuel_consumption'] );
fahrzeugsync_assert( 'with the battery discharged', '6.2 l/100km', $phev['fuel_consumption_discharged_battery'] );
fahrzeugsync_assert( 'weighted power consumption', '18.4 kWh/100km', $phev['energy_consumption'] );
fahrzeugsync_assert( 'the EAER range', '62 km', $phev['electric_range'] );

$ev = Fahrzeugsync_Merchant::row(
	fahrzeugsync_merchant_vehicle(
		array(
			'vehicleListingID'         => '498765432',
			'fuel_key'                 => 'ELECTRICITY',
			'combinedPowerConsumption' => '16.9',
			'electricRange'            => '510',
			'co2Class'                 => 'A',
		)
	)
);

fahrzeugsync_assert( 'electric', 'electric', $ev['engine'] );
fahrzeugsync_assert( 'power consumption', '16.9 kWh/100km', $ev['energy_consumption'] );
fahrzeugsync_assert( 'range', '510 km', $ev['electric_range'] );
fahrzeugsync_assert( 'no fuel consumption', '', $ev['fuel_consumption'] );
fahrzeugsync_assert( 'zero CO₂ when the feed is silent', '0 g/km', $ev['co2_emissions'] );

fahrzeugsync_section( 'What keeps a vehicle out of the feed' );

fahrzeugsync_fake_reset();
$bare     = fahrzeugsync_merchant_vehicle(
	array(
		'vehicleListingID' => '400000001',
		'class_key'        => 'Motorbike',
		'condition_key'    => 'NEW',
		'make'             => 'BMW',
	),
	array()
);
$problems = Fahrzeugsync_Merchant::problems( $bare, Fahrzeugsync_Merchant::row( $bare ) );

fahrzeugsync_assert( 'everything missing is named', array( 'class', 'image_link', 'price', 'model', 'year', 'mileage', 'color', 'vin', 'certification' ), array_keys( $problems ) );
fahrzeugsync_assert( 'a motorbike is left out', true, $problems['class']['blocking'] );
fahrzeugsync_assert( 'no picture is left out', true, $problems['image_link']['blocking'] );
fahrzeugsync_assert( 'no VIN is only a hint', false, $problems['vin']['blocking'] );
fahrzeugsync_assert( 'no CO₂ class on a new car is only a hint', false, $problems['certification']['blocking'] );
fahrzeugsync_assert( 'a new car has no first registration date', '', Fahrzeugsync_Merchant::row( $bare )['date_first_registered'] );

$free = fahrzeugsync_merchant_vehicle( array_merge( fahrzeugsync_merchant_used_diesel(), array( 'price_raw' => '0' ) ) );
fahrzeugsync_assert( 'a price of zero is no price', '', Fahrzeugsync_Merchant::row( $free )['price'] );

fahrzeugsync_section( 'When the CO₂ class is required' );

fahrzeugsync_fake_reset();
$recent = gmdate( 'Y-m', strtotime( '-2 months' ) );
$old    = gmdate( 'Y-m', strtotime( '-2 years' ) );

fahrzeugsync_assert( 'a new car', true, Fahrzeugsync_Merchant::needs_certification( fahrzeugsync_merchant_vehicle( array( 'condition_key' => 'NEW' ) ) ) );
fahrzeugsync_assert(
	'under 1,000 km',
	true,
	Fahrzeugsync_Merchant::needs_certification(
		fahrzeugsync_merchant_vehicle(
			array(
				'mileage_raw'       => '450',
				'firstRegistration' => $old,
			)
		)
	)
);
fahrzeugsync_assert(
	'registered within eight months',
	true,
	Fahrzeugsync_Merchant::needs_certification(
		fahrzeugsync_merchant_vehicle(
			array(
				'mileage_raw'       => '9000',
				'firstRegistration' => $recent,
			)
		)
	)
);
fahrzeugsync_assert(
	'an older used car',
	false,
	Fahrzeugsync_Merchant::needs_certification(
		fahrzeugsync_merchant_vehicle(
			array(
				'mileage_raw'       => '9000',
				'firstRegistration' => $old,
			)
		)
	)
);

fahrzeugsync_section( 'Mappings to Google values' );

fahrzeugsync_assert( 'off-road is an SUV', 'suv', Fahrzeugsync_Merchant::body_style( 'OffRoad' ) );
fahrzeugsync_assert( 'an unknown body is left empty', '', Fahrzeugsync_Merchant::body_style( 'OtherCar' ) );
fahrzeugsync_assert( 'a hybrid without a plug', 'hybrid', Fahrzeugsync_Merchant::engine( 'HYBRID_DIESEL', false ) );
fahrzeugsync_assert( 'natural gas', 'natural_gas', Fahrzeugsync_Merchant::engine( 'CNG', false ) );
fahrzeugsync_assert( 'hydrogen is other', 'other', Fahrzeugsync_Merchant::engine( 'HYDROGENIUM', false ) );
fahrzeugsync_assert( 'an unknown fuel is left empty', '', Fahrzeugsync_Merchant::engine( 'STEAM', false ) );
fahrzeugsync_assert( 'Euro 6', 'euro6', Fahrzeugsync_Merchant::emissions_standard( 'EURO6' ) );
fahrzeugsync_assert( 'Euro 6e', 'euro6e', Fahrzeugsync_Merchant::emissions_standard( 'EURO6E' ) );
fahrzeugsync_assert( 'no standard Google knows', '', Fahrzeugsync_Merchant::emissions_standard( 'EURO7' ) );

fahrzeugsync_section( 'The tab-separated file' );

$tsv   = Fahrzeugsync_Merchant::tsv(
	array(
		array(
			'id'    => '1',
			'title' => "Line\tone\nLine two",
			'price' => '100.00 EUR',
		),
	)
);
$lines = explode( "\n", rtrim( $tsv, "\n" ) );

fahrzeugsync_assert( 'a header and one line', 2, count( $lines ) );
fahrzeugsync_assert( 'the header names every column', implode( "\t", Fahrzeugsync_Merchant::columns() ), $lines[0] );
fahrzeugsync_assert( 'one cell per column', count( Fahrzeugsync_Merchant::columns() ), count( explode( "\t", $lines[1] ) ) );
fahrzeugsync_assert_contains( 'tabs and line breaks in a value become spaces', "1\tLine one Line two\t", $lines[1] );

fahrzeugsync_section( 'A theme can change a row' );

fahrzeugsync_fake_reset();
add_filter(
	'fahrzeugsync_merchant_row',
	function ( $row, $post_id ) {
		$row['store_code'] = 'branch-' . $post_id;

		return $row;
	}
);
$filtered = Fahrzeugsync_Merchant::row( fahrzeugsync_merchant_vehicle( fahrzeugsync_merchant_used_diesel() ) );
fahrzeugsync_assert( 'the filter learns which vehicle', 'branch-100', $filtered['store_code'] );

fahrzeugsync_result();
