<?php

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-str.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-num.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-date.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-creole.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-refdata.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-json-mapper.php';

class Fahrzeugsync_Refdata_Fake extends Fahrzeugsync_Refdata {
	protected function fetch( $path ) {
		$tables = array(
			'gearboxes'              => array(
				'MANUAL_GEAR'    => 'Schaltgetriebe',
				'AUTOMATIC_GEAR' => 'Automatik',
			),
			'fuels'                  => array( 'DIESEL' => 'Diesel' ),
			'colors'                 => array( 'BLACK' => 'Schwarz' ),
			'interiorcolors'         => array( 'BLACK' => 'Schwarz' ),
			'interiortypes'          => array(
				'PARTIAL_LEATHER' => 'Teilleder',
				'LEATHER'         => 'Leder',
			),
			'conditions'             => array( 'USED' => 'Gebraucht' ),
			'doorcounts'             => array(
				'TWO_OR_THREE' => '2/3',
				'FOUR_OR_FIVE' => '4/5',
			),
			'emissionclasses'        => array(
				'EURO5'  => 'Euro5',
				'EURO6D' => 'Euro6d',
			),
			'emissionstickers'       => array( 'EMISSIONSSTICKER_GREEN' => '4 (Gruen)' ),
			'pricerating'            => array(
				'GOOD_PRICE'       => 'Guter Preis',
				'REASONABLE_PRICE' => 'Fairer Preis',
				'HIGH_PRICE'       => 'Hoher Preis',
			),
			'classes/Car/categories' => array(
				'OffRoad'   => 'SUV/Gelaendewagen',
				'EstateCar' => 'Kombi',
			),
			'classes/Car/makes'      => array(
				'LAND ROVER' => 'Land Rover',
				'VOLVO'      => 'Volvo',
			),
		);
		return isset( $tables[ $path ] ) ? $tables[ $path ] : array();
	}
}

$mapper = new Fahrzeugsync_Json_Mapper( new Fahrzeugsync_Refdata_Fake( 'de' ) );

$search = json_decode( file_get_contents( __DIR__ . '/fixtures/search-2-ads.json' ), true );
$detail = json_decode( file_get_contents( __DIR__ . '/fixtures/ad-detail.json' ), true );

if ( ! $search || ! $detail ) {
	fwrite( STDERR, "Fixtures could not be parsed.\n" );
	exit( 1 );
}

$defender = $mapper->map( $search['ads'][0] );
$volvo    = $mapper->map( $search['ads'][1] );

fahrzeugsync_section( 'Vehicle 1: basics and refdata resolution' );

fahrzeugsync_assert( 'ad_id', '424776053', $defender['ad_id'] );
fahrzeugsync_assert( 'title without a duplicated model', 'Land Rover Defender 90 Standheizung Kamera LED Recaro', $defender['title'] );
fahrzeugsync_assert( 'make translated', 'Land Rover', $defender['meta']['make'] );
fahrzeugsync_assert( 'make_key independent of the language', 'LAND ROVER', $defender['meta']['make_key'] );
fahrzeugsync_assert( 'category translated', 'SUV/Gelaendewagen', $defender['meta']['category'] );
fahrzeugsync_assert( 'condition translated', 'Gebraucht', $defender['meta']['condition'] );
fahrzeugsync_assert( 'gearbox translated', 'Schaltgetriebe', $defender['meta']['gearbox'] );
fahrzeugsync_assert( 'fuel translated', 'Diesel', $defender['meta']['fuel'] );
fahrzeugsync_assert( 'exterior colour translated', 'Schwarz', $defender['meta']['exteriorColor'] );
fahrzeugsync_assert( 'modificationDate passed through', '2026-07-28T18:29:13+02:00', $defender['modified'] );

fahrzeugsync_section( 'Vehicle 2: separate data, no bleed-through' );

fahrzeugsync_assert( 'ad_id', '427312402', $volvo['ad_id'] );
fahrzeugsync_assert( 'make', 'Volvo', $volvo['meta']['make'] );
fahrzeugsync_assert( 'category', 'Kombi', $volvo['meta']['category'] );
fahrzeugsync_assert( 'gearbox', 'Automatik', $volvo['meta']['gearbox'] );

fahrzeugsync_section( 'Numbers and formatting' );

fahrzeugsync_assert( 'mileage formatted', '129,000', $defender['meta']['mileage'] );
fahrzeugsync_assert( 'mileage raw (FacetWP)', 129000, $defender['meta']['mileage_raw'] );
fahrzeugsync_assert( 'power', 108, $defender['meta']['power'] );
fahrzeugsync_assert( 'price formatted', '42,999', $defender['meta']['price'] );
fahrzeugsync_assert( 'price raw (FacetWP)', 42999, $defender['meta']['price_raw'] );
fahrzeugsync_assert( 'price bucket', '30.000 – 50.000 €', $defender['meta']['price_raw_short'] );
fahrzeugsync_assert( 'first registration readable by strtotime', '2014-09-01', $defender['meta']['firstRegistration'] );
fahrzeugsync_assert( 'first registration year (FacetWP)', 2014, $defender['meta']['firstRegistration_year'] );
fahrzeugsync_assert( 'combined consumption', '10', $defender['meta']['emissionFuelConsumption_Combined'] );
fahrzeugsync_assert( 'CO2', '265', $defender['meta']['emissionFuelConsumption_CO2'] );
fahrzeugsync_assert( 'urban consumption missing -> empty', '', $defender['meta']['emissionFuelConsumption_Inner'] );

fahrzeugsync_section( 'VAT: derived from vatRate, not from a dedicated field' );

fahrzeugsync_assert( 'without vatRate -> false', 'false', $defender['meta']['vatable'] );
fahrzeugsync_assert( 'with vatRate -> true', 'true', $volvo['meta']['vatable'] );
fahrzeugsync_assert( 'the rate is carried along', '19.00', $volvo['meta']['vat_rate'] );

fahrzeugsync_section( 'Inspection: generalInspection absent, newHuAu carries the statement' );

fahrzeugsync_assert( 'no inspection date', '', $defender['meta']['nextInspection'] );
fahrzeugsync_assert( 'newHuAu as text', 'New inspection on purchase', $defender['meta']['newHuAu'] );
fahrzeugsync_assert( 'inspection date is mapped when present', '2027-05-01', Fahrzeugsync_Json_Mapper::format_month( '202705' ) );

fahrzeugsync_section( 'Previous owners' );

fahrzeugsync_assert( 'not stated -> empty', '', $defender['meta']['owners'] );
fahrzeugsync_assert( 'stated', '1', $volvo['meta']['owners'] );

fahrzeugsync_section( 'Features: all 28 template keys are covered' );

fahrzeugsync_assert( 'number of rules', 28, count( Fahrzeugsync_Json_Mapper::feature_keys() ) );

fahrzeugsync_section( 'Equipment: booleans' );

fahrzeugsync_assert( 'Auxiliary heating', 'Auxiliary heating', $defender['meta']['AUXILIARY_HEATING'] );
fahrzeugsync_assert( 'satnav', 'Navigation system', $defender['meta']['NAVIGATION_SYSTEM'] );
fahrzeugsync_assert( 'metallic paint', 'Metallic paint', $defender['meta']['METALLIC'] );
fahrzeugsync_assert( 'Defender has no ABS in the feed', false, isset( $defender['meta']['ABS'] ) );
fahrzeugsync_assert( 'the Volvo has ABS', 'ABS', $volvo['meta']['ABS'] );
fahrzeugsync_assert( 'the Volvo has ESP', 'ESP', $volvo['meta']['ESP'] );
fahrzeugsync_assert( 'Defender has no ESP', false, isset( $defender['meta']['ESP'] ) );

fahrzeugsync_section( 'Equipment: enums' );

fahrzeugsync_assert( 'no xenon when LED', false, isset( $defender['meta']['XENON_HEADLIGHTS'] ) );
fahrzeugsync_assert( 'daytime running lights detected', 'Daytime running lights', $defender['meta']['DAYTIME_RUNNING_LIGHTS'] );
fahrzeugsync_assert( 'cruise control only on the Volvo', 'Cruise control', $volvo['meta']['CRUISE_CONTROL'] );
fahrzeugsync_assert( 'Defender without cruise control', false, isset( $defender['meta']['CRUISE_CONTROL'] ) );

fahrzeugsync_section( 'Features: lists - a reversing camera is not parking sensors' );

fahrzeugsync_assert( 'camera only -> no parking sensors', false, isset( $defender['meta']['PARKING_SENSORS'] ) );
fahrzeugsync_assert( 'with sensors -> parking sensors', 'Parking sensors', $volvo['meta']['PARKING_SENSORS'] );

fahrzeugsync_section( 'HTML entities in a field value are decoded' );

fahrzeugsync_assert(
	'colour name',
	'BLACK SOLID "STONE" / Solid',
	$volvo['meta']['manufacturer_color_name']
);

fahrzeugsync_section( 'Images: largest representation plus hash' );

fahrzeugsync_assert( 'one image', 1, count( $defender['images'] ) );
fahrzeugsync_assert( 'the largest is chosen', 'https://img.example.invalid/a-xxxl.jpg', $defender['images'][0]['url'] );
fahrzeugsync_assert( 'hash taken over', '99c3997d960b89eae1b66fb104c8d8a2', $defender['images'][0]['hash'] );
fahrzeugsync_assert( 'falls back to a size that exists', 'https://img.example.invalid/b-xxxl.jpg', $volvo['images'][0]['url'] );

fahrzeugsync_section( 'A search result has neither description nor seller name' );

fahrzeugsync_assert( 'no description', '', $defender['meta']['enriched_description'] );
fahrzeugsync_assert( 'no seller name', '', $defender['meta']['seller'] );
fahrzeugsync_assert( 'no phone', false, isset( $defender['meta']['seller_phone_number'] ) );
fahrzeugsync_assert( 'e-mail is present', 'kontakt@example.invalid', $defender['meta']['seller_email'] );

fahrzeugsync_section( 'Detail call layered over the search result' );

$merged = $mapper->map( array_merge( $search['ads'][0], $detail ) );

fahrzeugsync_assert( 'seller name present', 'Musterhaendler GmbH', $merged['meta']['seller'] );
fahrzeugsync_assert( 'phone country code', '49', $merged['meta']['seller_phone_country_calling_code'] );
fahrzeugsync_assert( 'phone area code', '000', $merged['meta']['seller_phone_area_code'] );
fahrzeugsync_assert( 'phone number', '0000000', $merged['meta']['seller_phone_number'] );
fahrzeugsync_assert( 'two images from the detail call', 2, count( $merged['images'] ) );
fahrzeugsync_assert( 'ad ID unchanged', '424776053', $merged['ad_id'] );

fahrzeugsync_section( 'The description is rendered as HTML' );

$desc = $merged['meta']['enriched_description'];
fahrzeugsync_assert_contains( 'bold', '<strong>', $desc );
fahrzeugsync_assert( 'no backslash', false, strpos( $desc, '\\' ) );
fahrzeugsync_assert( 'two paragraphs', 2, substr_count( $desc, '<p>' ) );
fahrzeugsync_assert_contains( 'special characters preserved', 'intercooler', $desc );
fahrzeugsync_assert_contains( 'post_content is the plain text', 'The following modifications', $merged['description'] );

fahrzeugsync_section( 'Incomplete ads do not blow up' );

$empty = $mapper->map( array() );
fahrzeugsync_assert( 'no ad_id', '', $empty['ad_id'] );
fahrzeugsync_assert( 'fallback title', 'Vehicle ', $empty['title'] );
fahrzeugsync_assert( 'no images', 0, count( $empty['images'] ) );
fahrzeugsync_assert( 'price empty', '', $empty['meta']['price'] );
fahrzeugsync_assert( 'no features', false, isset( $empty['meta']['ABS'] ) );

$without_refdata = new Fahrzeugsync_Json_Mapper();
$raw             = $without_refdata->map( $search['ads'][0] );
fahrzeugsync_assert( 'without refdata the key survives', 'MANUAL_GEAR', $raw['meta']['gearbox'] );

fahrzeugsync_section( 'Whatever the feed sets counts as a feature, rule or no rule' );

fahrzeugsync_assert( 'alloyWheels has no rule and arrives anyway', 'Alloy wheels', $merged['meta']['ALLOY_WHEELS'] );
fahrzeugsync_assert( 'the index lists what was found', true, false !== strpos( $merged['meta']['feature_keys'], 'ALLOY_WHEELS' ) );
fahrzeugsync_assert( 'newHuAu keeps the key the templates read', 'New inspection on purchase', $merged['meta']['HU_AU_NEU'] );

$unknown = $mapper->map( array( 'heatedWindscreen' => true ) );
fahrzeugsync_assert( 'an unknown boolean gets a readable label', 'Heated windscreen', $unknown['meta']['HEATED_WINDSCREEN'] );

$legacy = $mapper->map( array( 'nonSmokerVehicle' => true ) );
fahrzeugsync_assert( 'an alias resolves to the key the templates read', 'Non-smoker vehicle', $legacy['meta']['NONSMOKER_VEHICLE'] );
fahrzeugsync_assert( 'and only to that one', false, isset( $legacy['meta']['NON_SMOKER_VEHICLE'] ) );
fahrzeugsync_assert( 'the index carries it once', 'NONSMOKER_VEHICLE', $legacy['meta']['feature_keys'] );

$off = $mapper->map( array( 'sunroof' => false ) );
fahrzeugsync_assert( 'a false boolean is no feature', false, isset( $off['meta']['SUNROOF'] ) );

$damaged = $mapper->map( array( 'damageUnrepaired' => true ) );
fahrzeugsync_assert( 'damage is not equipment', false, isset( $damaged['meta']['DAMAGE_UNREPAIRED'] ) );

fahrzeugsync_section( 'The fields the earlier templates read' );

fahrzeugsync_assert( 'cubicCapacity beside cubic_capacity', $merged['meta']['cubic_capacity'], $merged['meta']['cubicCapacity'] );
fahrzeugsync_assert( 'an ad that does not mention roadworthiness is not marked unfit', '', ( new Fahrzeugsync_Json_Mapper() )->map( array( 'mobileAdId' => '1' ) )['meta']['roadWorthy'] );
fahrzeugsync_assert( 'seller_company_name beside seller', $merged['meta']['seller'], $merged['meta']['seller_company_name'] );
fahrzeugsync_assert( 'the vehicle class is readable', 'Car', $merged['meta']['class'] );
fahrzeugsync_assert( 'the class key survives too', 'Car', $merged['meta']['class_key'] );
fahrzeugsync_assert( 'the street', 'Musterstrasse 1', $merged['meta']['seller_street'] );
fahrzeugsync_assert( 'postcode', '12345', $merged['meta']['seller_zipcode'] );
fahrzeugsync_assert( 'city', 'Musterstadt', $merged['meta']['seller_city'] );
fahrzeugsync_assert( 'the seller ID', '99999999', $merged['meta']['seller_id'] );
fahrzeugsync_assert( 'selling since', '06.04.2016', $merged['meta']['seller_since'] );
fahrzeugsync_assert( 'climatisation', 'Manual Climatisation', $merged['meta']['climatisation'] );
fahrzeugsync_assert( 'parking assistants read as prose', 'Rear view cam', $merged['meta']['parking-assistants'] );
fahrzeugsync_assert( 'a field the feed omits stays empty', '', $merged['meta']['axles'] );


fahrzeugsync_section( 'WLTP values, as the Search API states them' );

$plain = new Fahrzeugsync_Json_Mapper();

$hybrid = $plain->map(
	array(
		'mobileAdId'                 => '7',
		'fuel'                       => 'HYBRID',
		'hybridPlugin'               => true,
		'envkvCompliant'             => true,
		'emissionClass'              => 'EURO6E',
		'category'                   => 'EstateCar',
		'vin'                        => 'wba31ay06nfp54321',
		'equivalentAllElectricRange' => 84,
		'batteryCapacity'            => 25,
		'consumptions'               => array(
			'weightedCombinedFuel'  => '1.1',
			'weightedCombinedPower' => '17.8',
			'fuel'                  => array(
				'combined' => '6.2',
				'city'     => '7.0',
				'suburban' => '6.1',
				'rural'    => '5.5',
				'highway'  => '6.6',
			),
			'power'                 => array(
				'combined' => '19.5',
				'city'     => '15.0',
			),
		),
		'emissions'                  => array(
			'combined'   => array(
				'co2'      => '25',
				'co2Class' => 'b',
			),
			'discharged' => array(
				'co2'      => '141',
				'co2Class' => 'E',
			),
		),
		'costModel'                  => array(
			'fuelPrice'            => '1.78',
			'powerPrice'           => '0.38',
			'consumptionCosts'     => '1843',
			'consumptionPriceYear' => 2024,
			'tax'                  => '28',
			'timeFrame'            => array(
				'from' => 2027,
				'till' => 2036,
			),
			'co2Costs'             => array(
				'low'  => array(
					'basePrice'   => '100',
					'accumulated' => '312',
				),
				'high' => array(
					'basePrice'   => '275',
					'accumulated' => '858',
				),
			),
		),
	)
);
$meta   = $hybrid['meta'];

fahrzeugsync_assert( 'the fuel key is kept beside its label', 'HYBRID', $meta['fuel_key'] );
fahrzeugsync_assert( 'and so are body type and emission class', array( 'EstateCar', 'EURO6E' ), array( $meta['category_key'], $meta['emissionClass_key'] ) );
fahrzeugsync_assert( 'the VIN in capitals', 'WBA31AY06NFP54321', $meta['vin'] );
fahrzeugsync_assert( 'the plug-in flag', 'true', $meta['plugInHybrid'] );
fahrzeugsync_assert( 'litres for a hybrid', 'LITER', $meta['consumption_unit'] );
fahrzeugsync_assert(
	'the four phases with a discharged battery',
	array( '7.0', '6.1', '5.5', '6.6' ),
	array( $meta['emissionFuelConsumption_Inner'], $meta['emissionFuelConsumption_Suburban'], $meta['emissionFuelConsumption_Rural'], $meta['emissionFuelConsumption_Outer'] )
);
fahrzeugsync_assert( 'weighted fuel and power', array( '1.1', '17.8' ), array( $meta['weightedFuelConsumption'], $meta['weightedPowerConsumption'] ) );
fahrzeugsync_assert( 'power in electric mode, by phase', array( '19.5', '15.0' ), array( $meta['combinedPowerConsumption'], $meta['powerConsumption_City'] ) );
fahrzeugsync_assert( 'both CO₂ figures and classes', array( '25', 'B', '141', 'E' ), array( $meta['emissionFuelConsumption_CO2'], $meta['co2Class'], $meta['emissionDischarged_CO2'], $meta['co2Class_discharged'] ) );
fahrzeugsync_assert( 'the EAER and the battery', array( '84', '25' ), array( $meta['electricRangeEaer'], $meta['batteryCapacity'] ) );
fahrzeugsync_assert( 'energy costs and their basis', array( '1843', '1.78', '0.38', '2024', '28' ), array( $meta['energyCosts'], $meta['fuelPrice'], $meta['powerPrice'], $meta['energyPriceYear'], $meta['vehicleTax'] ) );
fahrzeugsync_assert( 'CO₂ costs per price level', array( '312', '100', '', '858' ), array( $meta['co2Costs_low'], $meta['co2Price_low'], $meta['co2Costs_middle'], $meta['co2Costs_high'] ) );
fahrzeugsync_assert( 'over which years', array( '2027', '2036' ), array( $meta['co2Costs_from'], $meta['co2Costs_till'] ) );
fahrzeugsync_assert( 'a legal flag is no equipment', false, isset( $meta['ENVKV_COMPLIANT'] ) );

$wltp_only = $plain->map(
	array(
		'fuel'       => 'PETROL',
		'wltpValues' => array(
			'consumptionFuelCombined' => 5.9,
			'co2EmissionCombined'     => 134,
		),
	)
);
fahrzeugsync_assert( 'the wltpValues block fills combined consumption', '5.9', $wltp_only['meta']['emissionFuelConsumption_Combined'] );
fahrzeugsync_assert( 'and CO₂', '134', $wltp_only['meta']['emissionFuelConsumption_CO2'] );

$electric = $plain->map(
	array(
		'fuel'                => 'ELECTRICITY',
		'consumptionCombined' => 16.9,
		'range'               => 512,
	)
);
fahrzeugsync_assert( 'an electric car counts in kWh', 'KILOWATT_HOUR', $electric['meta']['consumption_unit'] );
fahrzeugsync_assert( 'its combined figure is power, not fuel', array( '16.9', '' ), array( $electric['meta']['combinedPowerConsumption'], $electric['meta']['emissionFuelConsumption_Combined'] ) );
fahrzeugsync_assert( 'the range', '512', $electric['meta']['electricRange'] );

$gas = $plain->map( array( 'fuel' => 'HYDROGENIUM' ) );
fahrzeugsync_assert( 'hydrogen counts in kilograms', 'KILOGRAMM', $gas['meta']['consumption_unit'] );

$stated = $plain->map(
	array(
		'fuel'            => 'CNG',
		'consumptionUnit' => 'CUBIC_METER',
	)
);
fahrzeugsync_assert( 'a unit the feed states wins', 'CUBIC_METER', $stated['meta']['consumption_unit'] );

fahrzeugsync_section( 'Price rating: from the detail call, in the site language' );

fahrzeugsync_assert( 'the label is resolved', 'Fairer Preis', $merged['meta']['priceRating'] );
fahrzeugsync_assert( 'the key stays as mobile.de sends it', 'REASONABLE_PRICE', $merged['meta']['priceRating_key'] );
fahrzeugsync_assert( 'a fair price is one worth showing', 'Fairer Preis', $merged['meta']['priceRating_badge'] );
fahrzeugsync_assert( 'the search result alone carries none', '', $defender['meta']['priceRating'] );

$high = $mapper->map( array( 'priceRating' => array( 'label' => 'HIGH_PRICE' ) ) );
fahrzeugsync_assert( 'a high price is stored', 'Hoher Preis', $high['meta']['priceRating'] );
fahrzeugsync_assert( 'but not offered as a badge', '', $high['meta']['priceRating_badge'] );

$garbled = $mapper->map( array( 'priceRating' => 'GOOD_PRICE' ) );
fahrzeugsync_assert( 'a rating that is not an object is ignored', '', $garbled['meta']['priceRating_key'] );

fahrzeugsync_section( 'Listing date' );

fahrzeugsync_assert( 'the day the ad went online', '2026-07-23', $defender['meta']['creationDate'] );
fahrzeugsync_assert( 'missing -> empty', '', $high['meta']['creationDate'] );

fahrzeugsync_result();
