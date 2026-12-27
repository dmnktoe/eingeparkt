<?php

define( 'ABSPATH', __DIR__ . '/wp-stubs/' );
define( 'FAHRZEUGSYNC_CPT', 'fahrzeuge' );
define( 'FAHRZEUGSYNC_DIR', dirname( __DIR__ ) . '/' );

require_once __DIR__ . '/bootstrap.php';
foreach ( array( 'str', 'num', 'date', 'client', 'creole', 'refdata', 'json-mapper', 'vehicle', 'energy' ) as $fahrzeugsync_class ) {
	require_once FAHRZEUGSYNC_DIR . 'includes/class-fahrzeugsync-' . $fahrzeugsync_class . '.php';
}
require_once __DIR__ . '/wp-fake.php';

/**
 * @param array $meta
 * @return Fahrzeugsync_Energy
 */
function fahrzeugsync_energy_with( array $meta ) {
	$post_id = wp_insert_post(
		array(
			'post_type'  => FAHRZEUGSYNC_CPT,
			'post_title' => 'Test vehicle',
		)
	);

	foreach ( $meta as $key => $value ) {
		update_post_meta( $post_id, $key, $value );
	}

	return new Fahrzeugsync_Energy( new Fahrzeugsync_Vehicle( $post_id ) );
}

/**
 * @param array $values
 * @return array<string, string>
 */
function fahrzeugsync_energy_plain( array $values ) {
	$out = array();
	foreach ( $values as $key => $row ) {
		$out[ $key ] = $row['value'];
	}

	return $out;
}

fahrzeugsync_section( 'A petrol car: the four WLTP phases, CO₂ and its class' );

fahrzeugsync_fake_reset();
$petrol = fahrzeugsync_energy_with(
	array(
		'fuel_key'                         => 'PETROL',
		'consumption_unit'                 => 'LITER',
		'emissionFuelConsumption_Combined' => '6.40',
		'emissionFuelConsumption_Inner'    => '8.1',
		'emissionFuelConsumption_Suburban' => '6.5',
		'emissionFuelConsumption_Rural'    => '5.6',
		'emissionFuelConsumption_Outer'    => '6.9',
		'emissionFuelConsumption_CO2'      => '145',
		'co2Class'                         => 'e',
	)
);

fahrzeugsync_assert( 'a fuel car', Fahrzeugsync_Energy::FUEL, $petrol->kind() );
fahrzeugsync_assert(
	'every value with its unit, in the statutory order',
	array(
		'consumption' => '6.4 l/100 km',
		'city'        => '8.1 l/100 km',
		'suburban'    => '6.5 l/100 km',
		'rural'       => '5.6 l/100 km',
		'motorway'    => '6.9 l/100 km',
		'co2'         => '145 g/km',
		'class'       => 'E',
	),
	fahrzeugsync_energy_plain( $petrol->values() )
);
fahrzeugsync_assert(
	'one CO₂ class',
	array(
		array(
			'label' => '',
			'class' => 'E',
		),
	),
	$petrol->classes()
);
fahrzeugsync_assert(
	'the short form names consumption, CO₂ and class',
	'Consumption, combined: 6.4 l/100 km · CO₂ emissions, combined: 145 g/km · CO₂ class: E',
	$petrol->summary_line()
);

fahrzeugsync_section( 'Hydrogen and natural gas are counted in kilograms' );

$hydrogen = fahrzeugsync_energy_with(
	array(
		'fuel_key'                         => 'HYDROGENIUM',
		'consumption_unit'                 => 'KILOGRAMM',
		'emissionFuelConsumption_Combined' => '0.84',
		'emissionFuelConsumption_CO2'      => '0',
		'co2Class'                         => 'A',
		'fuelPrice'                        => '13.85',
		'energyCosts'                      => '1745',
		'energyPriceYear'                  => '2024',
	)
);

fahrzeugsync_assert( 'kg per 100 km', '0.84 kg/100 km', $hydrogen->values()['consumption']['value'] );
fahrzeugsync_assert( 'zero CO₂ is a value, not a gap', '0 g/km', $hydrogen->values()['co2']['value'] );
fahrzeugsync_assert( 'the fuel price per kilogram', array( 'Energy costs assume fuel 13.85 €/kg, the average prices of 2024.' ), $hydrogen->cost_notes() );

fahrzeugsync_section( 'An electric car: power consumption and range' );

$electric = fahrzeugsync_energy_with(
	array(
		'fuel_key'                    => 'ELECTRICITY',
		'combinedPowerConsumption'    => '16.9',
		'powerConsumption_City'       => '13.2',
		'powerConsumption_Highway'    => '22.4',
		'emissionFuelConsumption_CO2' => '0',
		'co2Class'                    => 'A',
		'electricRange'               => '512',
	)
);

fahrzeugsync_assert( 'an electric car', Fahrzeugsync_Energy::ELECTRIC, $electric->kind() );
fahrzeugsync_assert(
	'the values an electric car states',
	array(
		'power'    => '16.9 kWh/100 km',
		'city'     => '13.2 kWh/100 km',
		'motorway' => '22.4 kWh/100 km',
		'co2'      => '0 g/km',
		'class'    => 'A',
		'range'    => '512 km',
	),
	fahrzeugsync_energy_plain( $electric->values() )
);
fahrzeugsync_assert( 'no fuel consumption is invented', false, isset( $electric->values()['consumption'] ) );

fahrzeugsync_section( 'A plug-in hybrid: weighted values and the discharged battery' );

$hybrid = fahrzeugsync_energy_with(
	array(
		'fuel_key'                         => 'HYBRID',
		'plugInHybrid'                     => 'true',
		'weightedFuelConsumption'          => '1.1',
		'weightedPowerConsumption'         => '17.8',
		'emissionFuelConsumption_CO2'      => '25',
		'co2Class'                         => 'B',
		'emissionFuelConsumption_Combined' => '6.2',
		'emissionDischarged_CO2'           => '141',
		'co2Class_discharged'              => 'E',
		'combinedPowerConsumption'         => '19.5',
		'electricRangeEaer'                => '84',
		'electricRange'                    => '80',
	)
);

$values = fahrzeugsync_energy_plain( $hybrid->values() );

fahrzeugsync_assert( 'a plug-in hybrid', Fahrzeugsync_Energy::PLUG_IN, $hybrid->kind() );
fahrzeugsync_assert( 'fuel and power on one line', '1.1 l/100 km + 17.8 kWh/100 km', $values['weighted'] );
fahrzeugsync_assert( 'the discharged battery has its own consumption', '6.2 l/100 km', $values['consumption'] );
fahrzeugsync_assert( 'and its own CO₂', '141 g/km', $values['co2_discharged'] );
fahrzeugsync_assert( 'the range is the EAER', '84 km', $values['range'] );
fahrzeugsync_assert(
	'two CO₂ classes',
	array(
		array(
			'label' => 'weighted combined',
			'class' => 'B',
		),
		array(
			'label' => 'with discharged battery',
			'class' => 'E',
		),
	),
	$hybrid->classes()
);
fahrzeugsync_assert( 'the label of the weighted class says so', 'CO₂ class, weighted combined', $hybrid->values()['class']['label'] );

$only_flag = fahrzeugsync_energy_with(
	array(
		'fuel_key'                         => 'HYBRID',
		'plugInHybrid'                     => 'true',
		'emissionFuelConsumption_Combined' => '1.4',
	)
);
fahrzeugsync_assert( 'the plug-in flag alone is enough', Fahrzeugsync_Energy::PLUG_IN, $only_flag->kind() );

$mild = fahrzeugsync_energy_with(
	array(
		'fuel_key'                         => 'HYBRID',
		'emissionFuelConsumption_Combined' => '4.8',
	)
);
fahrzeugsync_assert( 'a hybrid without a plug is a fuel car', Fahrzeugsync_Energy::FUEL, $mild->kind() );

fahrzeugsync_section( 'Costs' );

$costs = fahrzeugsync_energy_with(
	array(
		'energyCosts'     => '1843.5',
		'fuelPrice'       => '1.78',
		'powerPrice'      => '0.38',
		'energyPriceYear' => '2024',
		'co2Price_low'    => '100',
		'co2Costs_low'    => '1012',
		'co2Costs_middle' => '1771',
		'co2Costs_high'   => '2530',
		'vehicleTax'      => '128',
		'co2Costs_from'   => '2027',
		'co2Costs_till'   => '2036',
	)
);

fahrzeugsync_assert(
	'energy, CO₂ and tax in whole euros',
	array(
		'Energy costs at 15,000 km a year'                => '1,844 €',
		'CO₂ costs at a low average CO₂ price of 100 €/t' => '1,012 €',
		'CO₂ costs at a medium CO₂ price'                 => '1,771 €',
		'CO₂ costs at a high CO₂ price'                   => '2,530 €',
		'Vehicle tax a year'                              => '128 €',
	),
	$costs->costs()
);
fahrzeugsync_assert(
	'what the costs assume',
	array(
		'CO₂ costs over the ten years from 2027 to 2036 at 15,000 km a year.',
		'Energy costs assume fuel 1.78 €/l, electricity 0.38 €/kWh, the average prices of 2024.',
	),
	$costs->cost_notes()
);

fahrzeugsync_section( 'Nothing stated, nothing shown' );

$none = fahrzeugsync_energy_with( array( 'fuel_key' => 'DIESEL' ) );
fahrzeugsync_assert( 'no values', false, $none->has_values() );
fahrzeugsync_assert( 'no class', array(), $none->classes() );
fahrzeugsync_assert( 'no costs', array(), $none->costs() );
fahrzeugsync_assert( 'an empty short form', '', $none->summary_line() );

$odd = fahrzeugsync_energy_with( array( 'co2Class' => 'X' ) );
fahrzeugsync_assert( 'a class outside A to G is ignored', array(), $odd->classes() );

fahrzeugsync_section( 'Numbers keep the decimals the feed states, no more' );

fahrzeugsync_assert( 'a trailing zero goes', '6.4', Fahrzeugsync_Energy::decimal( '6.40' ) );
fahrzeugsync_assert( 'a whole number stays whole', '145', Fahrzeugsync_Energy::decimal( '145' ) );
fahrzeugsync_assert( 'at most two decimals', '0.84', Fahrzeugsync_Energy::decimal( '0.8412' ) );
fahrzeugsync_assert( 'a decimal comma is read', '5.2', Fahrzeugsync_Energy::decimal( '5,2' ) );
fahrzeugsync_assert( 'not a number', '', Fahrzeugsync_Energy::decimal( 'n/a' ) );

fahrzeugsync_result();
