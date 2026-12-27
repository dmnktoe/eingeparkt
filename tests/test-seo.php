<?php

require_once __DIR__ . '/bootstrap.php';

define( 'FAHRZEUGSYNC_CPT', 'fahrzeuge' );

function wp_strip_all_tags( $text ) {
	return strip_tags( (string) $text );
}

require_once __DIR__ . '/../includes/class-fahrzeugsync-str.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-num.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-date.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-seo.php';

/**
 * @param array $overrides
 * @return array
 */
function fahrzeugsync_seo_data( array $overrides = array() ) {
	return array_merge(
		array(
			'title'         => 'Audi A4 Avant 2.0 TDI',
			'url'           => 'https://example.invalid/vehicles/audi-a4/',
			'description'   => 'One owner, full service history.',
			'images'        => array(
				'https://example.invalid/one.jpg',
				'https://example.invalid/two.jpg',
			),
			'ad_id'         => '427312402',
			'make'          => 'Audi',
			'model'         => 'A4',
			'body_type'     => 'Estate',
			'colour'        => 'Black',
			'doors'         => '5',
			'seats'         => '5',
			'fuel'          => 'Diesel',
			'gearbox'       => 'Automatic',
			'power'         => '140',
			'displacement'  => '1968',
			'mileage'       => '129000',
			'owners'        => '1',
			'co2'           => '118',
			'registered'    => '2019-06-01',
			'year'          => '2019',
			'condition'     => 'Used',
			'condition_key' => 'USED',
			'price'         => '24900',
			'currency'      => 'EUR',
			'seller'        => 'Autohaus Example',
			'site'          => 'Autohaus Example',
		),
		$overrides
	);
}

fahrzeugsync_section( 'The vehicle, as a search engine reads it' );

$schema = Fahrzeugsync_Seo::vehicle_schema( fahrzeugsync_seo_data() );

fahrzeugsync_assert( 'it is a Car', 'Car', $schema['@type'] );
fahrzeugsync_assert( 'with the context stated', 'https://schema.org', $schema['@context'] );
fahrzeugsync_assert( 'named after the vehicle', 'Audi A4 Avant 2.0 TDI', $schema['name'] );
fahrzeugsync_assert( 'the listing number is the sku', '427312402', $schema['sku'] );
fahrzeugsync_assert( 'the make is a brand', 'Audi', $schema['brand']['name'] );
fahrzeugsync_assert( 'the model is the model', 'A4', $schema['model'] );
fahrzeugsync_assert( 'the body type carries over', 'Estate', $schema['bodyType'] );
fahrzeugsync_assert( 'so does the transmission', 'Automatic', $schema['vehicleTransmission'] );
fahrzeugsync_assert( 'every photo is listed', 2, count( $schema['image'] ) );

fahrzeugsync_section( 'Numbers stay numbers, with the unit stated' );

fahrzeugsync_assert( 'the mileage is a quantity', 'QuantitativeValue', $schema['mileageFromOdometer']['@type'] );
fahrzeugsync_assert( 'read as a number, not a string', 129000, $schema['mileageFromOdometer']['value'] );
fahrzeugsync_assert( 'in kilometres', 'KMT', $schema['mileageFromOdometer']['unitCode'] );
fahrzeugsync_assert( 'the power is in kilowatts', 'KWT', $schema['vehicleEngine']['enginePower']['unitCode'] );
fahrzeugsync_assert( 'the displacement in cubic centimetres', 'CMQ', $schema['vehicleEngine']['engineDisplacement']['unitCode'] );
fahrzeugsync_assert( 'doors are counted', 5, $schema['numberOfDoors'] );
fahrzeugsync_assert( 'so are previous owners', 1, $schema['numberOfPreviousOwners'] );
fahrzeugsync_assert( 'CO2 is a plain number', 118, $schema['emissionsCO2'] );
fahrzeugsync_assert( 'the first registration is a date', '2019-06-01', $schema['dateVehicleFirstRegistered'] );

fahrzeugsync_section( 'The offer' );

fahrzeugsync_assert( 'the price is a number', 24900, $schema['offers']['price'] );
fahrzeugsync_assert( 'in the currency the feed states', 'EUR', $schema['offers']['priceCurrency'] );
fahrzeugsync_assert( 'the vehicle is in stock', 'https://schema.org/InStock', $schema['offers']['availability'] );
fahrzeugsync_assert( 'the seller is a dealer', 'AutoDealer', $schema['offers']['seller']['@type'] );

$free = Fahrzeugsync_Seo::vehicle_schema( fahrzeugsync_seo_data( array( 'price' => '' ) ) );
fahrzeugsync_assert( 'no price, no offer claimed', false, isset( $free['offers'] ) );

fahrzeugsync_section( 'New or used' );

fahrzeugsync_assert(
	'the key says used',
	'https://schema.org/UsedCondition',
	Fahrzeugsync_Seo::condition( fahrzeugsync_seo_data() )
);
fahrzeugsync_assert(
	'the key says new',
	'https://schema.org/NewCondition',
	Fahrzeugsync_Seo::condition( fahrzeugsync_seo_data( array( 'condition_key' => 'NEW' ) ) )
);
fahrzeugsync_assert(
	'a demonstration car is used',
	'https://schema.org/UsedCondition',
	Fahrzeugsync_Seo::condition( fahrzeugsync_seo_data( array( 'condition_key' => 'DEMONSTRATION_VEHICLE' ) ) )
);
fahrzeugsync_assert(
	'without a key, a vehicle that has been driven is used',
	'https://schema.org/UsedCondition',
	Fahrzeugsync_Seo::condition(
		fahrzeugsync_seo_data(
			array(
				'condition_key' => '',
				'mileage'       => '80000',
			)
		)
	)
);
fahrzeugsync_assert(
	'and one that has not is new',
	'https://schema.org/NewCondition',
	Fahrzeugsync_Seo::condition(
		fahrzeugsync_seo_data(
			array(
				'condition_key' => '',
				'mileage'       => '10',
			)
		)
	)
);

fahrzeugsync_section( 'What is missing is left out, not guessed' );

$sparse = Fahrzeugsync_Seo::vehicle_schema(
	array(
		'title' => 'Vehicle 12345',
		'url'   => 'https://example.invalid/vehicles/12345/',
	)
);

fahrzeugsync_assert( 'the name survives', 'Vehicle 12345', $sparse['name'] );
fahrzeugsync_assert( 'no brand is invented', false, isset( $sparse['brand'] ) );
fahrzeugsync_assert( 'no mileage is invented', false, isset( $sparse['mileageFromOdometer'] ) );
fahrzeugsync_assert( 'no engine is invented', false, isset( $sparse['vehicleEngine'] ) );
fahrzeugsync_assert( 'no images key on a vehicle without photos', false, isset( $sparse['image'] ) );

fahrzeugsync_assert(
	'a power of zero is not an engine specification',
	false,
	isset(
		Fahrzeugsync_Seo::vehicle_schema(
			fahrzeugsync_seo_data(
				array(
					'power'        => '0',
					'displacement' => '',
				)
			)
		)['vehicleEngine']
	)
);

fahrzeugsync_section( 'The archive, as a list' );

$list = Fahrzeugsync_Seo::item_list(
	array( fahrzeugsync_seo_data(), fahrzeugsync_seo_data( array( 'title' => 'BMW 320d' ) ) ),
	'https://example.invalid/vehicles/'
);

fahrzeugsync_assert( 'it is an ItemList', 'ItemList', $list['@type'] );
fahrzeugsync_assert( 'it says how many', 2, $list['numberOfItems'] );
fahrzeugsync_assert( 'positions start at one', 1, $list['itemListElement'][0]['position'] );
fahrzeugsync_assert( 'and count up', 2, $list['itemListElement'][1]['position'] );
fahrzeugsync_assert( 'each entry is the vehicle itself', 'BMW 320d', $list['itemListElement'][1]['item']['name'] );
fahrzeugsync_assert( 'the list knows its own URL', 'https://example.invalid/vehicles/', $list['url'] );

fahrzeugsync_section( 'What a scraper gets' );

$meta = Fahrzeugsync_Seo::social_meta( fahrzeugsync_seo_data() );

fahrzeugsync_assert( 'a product, not an article', 'product', $meta['og:type'] );
fahrzeugsync_assert( 'titled after the vehicle', 'Audi A4 Avant 2.0 TDI', $meta['og:title'] );
fahrzeugsync_assert( 'pointing at the vehicle', 'https://example.invalid/vehicles/audi-a4/', $meta['og:url'] );
fahrzeugsync_assert( 'with the first photo', 'https://example.invalid/one.jpg', $meta['og:image'] );
fahrzeugsync_assert( 'a large card on Twitter', 'summary_large_image', $meta['twitter:card'] );
fahrzeugsync_assert( 'the price is stated', '24900', $meta['product:price:amount'] );
fahrzeugsync_assert( 'and its currency', 'EUR', $meta['product:price:currency'] );

$no_price = Fahrzeugsync_Seo::social_meta( fahrzeugsync_seo_data( array( 'price' => '' ) ) );
fahrzeugsync_assert( 'no price, none claimed', false, isset( $no_price['product:price:amount'] ) );

$no_image = Fahrzeugsync_Seo::social_meta( fahrzeugsync_seo_data( array( 'images' => array() ) ) );
fahrzeugsync_assert( 'no photo, no empty image tag', false, isset( $no_image['og:image'] ) );

fahrzeugsync_result();
