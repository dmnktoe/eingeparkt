<?php

require_once __DIR__ . '/bootstrap.php';

define( 'FAHRZEUGSYNC_CPT', 'fahrzeuge' );

function is_singular( $post_types = '' ) {
	return false;
}

function get_permalink( $post = 0 ) {
	return 'https://example.invalid/vehicles/one/';
}

function get_post_type_archive_link( $post_type ) {
	return 'https://example.invalid/vehicles/';
}

function home_url( $path = '/' ) {
	return 'https://example.invalid' . $path;
}

function get_option( $key, $default = false ) {
	return isset( $GLOBALS['fahrzeugsync_test_options'][ $key ] ) ? $GLOBALS['fahrzeugsync_test_options'][ $key ] : $default;
}

require_once __DIR__ . '/../includes/class-fahrzeugsync-str.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-num.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-date.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-str.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-num.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-facet-request.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-facet-query.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-facet-store.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-settings.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-facets.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-templates.php';

fahrzeugsync_section( 'Reading a request' );

$selection = Fahrzeugsync_Facets::parse(
	array(
		'fahrzeugsync_make'      => 'Audi',
		'fahrzeugsync_fuel'      => array( 'Diesel', 'Petrol', 'Diesel' ),
		'fahrzeugsync_price_min' => '5000',
		'fahrzeugsync_price_max' => '20000',
		'fahrzeugsync_sort'      => 'price-asc',
		'unrelated'              => 'ignored',
	)
);

fahrzeugsync_assert( 'a single-choice facet keeps one value', array( 'Audi' ), $selection['make'] );
fahrzeugsync_assert( 'a multi-choice facet keeps them all, once each', array( 'Diesel', 'Petrol' ), $selection['fuel'] );
fahrzeugsync_assert(
	'a range keeps both bounds',
	array(
		'min' => 5000.0,
		'max' => 20000.0,
	),
	$selection['price']
);
fahrzeugsync_assert( 'a known sort survives', 'price-asc', $selection['sort'] );

$decimal = Fahrzeugsync_Facets::parse( array( 'fahrzeugsync_price_min' => '12500.5' ) );
fahrzeugsync_assert( 'a decimal bound from the number field is read as typed', 12500.5, $decimal['price']['min'] );
fahrzeugsync_assert(
	'and comes back the same from its own link',
	$decimal,
	Fahrzeugsync_Facets::parse( Fahrzeugsync_Facets::to_query( $decimal ) )
);
fahrzeugsync_assert(
	'a bound is written with two decimals at most',
	array( 'fahrzeugsync_price_min' => 0.13 ),
	Fahrzeugsync_Facets::to_query( array( 'price' => array( 'min' => 0.1251 ) ) )
);
fahrzeugsync_assert( 'anything else is dropped', false, isset( $selection['unrelated'] ) );

fahrzeugsync_assert(
	'a select given several values takes the first',
	array( 'BMW' ),
	Fahrzeugsync_Facets::parse( array( 'fahrzeugsync_make' => array( 'BMW', 'Audi' ) ) )['make']
);

fahrzeugsync_assert(
	'an unknown sort is refused',
	array(),
	Fahrzeugsync_Facets::parse( array( 'fahrzeugsync_sort' => 'by-colour' ) )
);

fahrzeugsync_assert(
	'bounds handed over the wrong way round are swapped',
	array(
		'min' => 1000.0,
		'max' => 9000.0,
	),
	Fahrzeugsync_Facets::parse(
		array(
			'fahrzeugsync_price_min' => '9000',
			'fahrzeugsync_price_max' => '1000',
		)
	)['price']
);

fahrzeugsync_assert(
	'a bound that is not a number is ignored',
	array( 'max' => 9000.0 ),
	Fahrzeugsync_Facets::parse(
		array(
			'fahrzeugsync_price_min' => 'cheap',
			'fahrzeugsync_price_max' => '9000',
		)
	)['price']
);

fahrzeugsync_assert(
	'a thousands separator is read, not truncated',
	array( 'min' => 12500.0 ),
	Fahrzeugsync_Facets::parse( array( 'fahrzeugsync_price_min' => '12.500' ) )['price']
);

fahrzeugsync_assert(
	'an empty facet does not enter the selection',
	array(),
	Fahrzeugsync_Facets::parse(
		array(
			'fahrzeugsync_make' => '',
			'fahrzeugsync_fuel' => array( '', '  ' ),
		)
	)
);

fahrzeugsync_section( 'What a request may not smuggle in' );

fahrzeugsync_assert(
	'markup is stripped',
	array( 'scriptalert(1)/script' ),
	Fahrzeugsync_Facets::parse( array( 'fahrzeugsync_make' => '<script>alert(1)</script>' ) )['make']
);

fahrzeugsync_assert(
	'a long value is cut to a sane length',
	100,
	strlen( Fahrzeugsync_Facets::parse( array( 'fahrzeugsync_make' => str_repeat( 'a', 500 ) ) )['make'][0] )
);

fahrzeugsync_assert(
	'an array where a scalar belongs is not passed through',
	array(),
	Fahrzeugsync_Facets::parse( array( 'fahrzeugsync_price_min' => array( '1' ) ) )
);

fahrzeugsync_section( 'From a selection to a query' );

$meta = Fahrzeugsync_Facets::meta_query(
	array(
		'make'  => array( 'Audi' ),
		'fuel'  => array( 'Diesel', 'Petrol' ),
		'price' => array(
			'min' => 5000.0,
			'max' => 20000.0,
		),
		'q'     => 'estate',
		'sort'  => 'price-asc',
	)
);

fahrzeugsync_assert( 'one clause per facet, two for a range', 4, count( $meta ) - 1 );
fahrzeugsync_assert( 'the clauses are combined with AND', 'AND', $meta['relation'] );
fahrzeugsync_assert( 'a single value compares with =', '=', $meta[0]['compare'] );
fahrzeugsync_assert( 'the facet points at its meta key', 'make', $meta[0]['key'] );
fahrzeugsync_assert( 'several values compare with IN', 'IN', $meta[1]['compare'] );
fahrzeugsync_assert( 'a lower bound compares with >=', '>=', $meta[2]['compare'] );
fahrzeugsync_assert( 'an upper bound compares with <=', '<=', $meta[3]['compare'] );
fahrzeugsync_assert( 'a range compares numerically', 'DECIMAL(20,4)', $meta[2]['type'] );

fahrzeugsync_assert(
	'the search term is no meta clause',
	array(),
	Fahrzeugsync_Facets::meta_query( array( 'q' => 'estate' ) )
);

fahrzeugsync_assert(
	'a facet can be left out, which is how the counts stay honest',
	1,
	count(
		Fahrzeugsync_Facets::meta_query(
			array(
				'make' => array( 'Audi' ),
				'fuel' => array( 'Diesel' ),
			),
			array( 'make' )
		)
	) - 1
);

fahrzeugsync_section( 'Sorting' );

$default = Fahrzeugsync_Facets::order_args( '' );
fahrzeugsync_assert( 'without a choice the newest come first', 'date', $default['orderby'] );
fahrzeugsync_assert( 'and that means descending', 'DESC', $default['order'] );

$by_price = Fahrzeugsync_Facets::order_args( 'price-asc' );
fahrzeugsync_assert( 'a sort orders by its named clause', array( 'fahrzeugsync_sorted' => 'ASC' ), $by_price['orderby'] );
fahrzeugsync_assert( 'and reads the right meta key', 'price_raw', $by_price['meta_query'][0]['fahrzeugsync_sorted']['key'] );
fahrzeugsync_assert(
	'a vehicle without that value stays in the list',
	'NOT EXISTS',
	$by_price['meta_query'][0]['fahrzeugsync_absent']['compare']
);

fahrzeugsync_assert( 'an unknown sort falls back to the default', 'date', Fahrzeugsync_Facets::order_args( 'nonsense' )['orderby'] );

fahrzeugsync_section( 'The finished query arguments' );

$args = Fahrzeugsync_Facets::query_args(
	array(
		'make' => array( 'Audi' ),
		'q'    => 'estate',
		'sort' => 'price-asc',
	),
	array( 'posts_per_page' => 12 )
);

fahrzeugsync_assert( 'the post type is ours', 'fahrzeuge', $args['post_type'] );
fahrzeugsync_assert( 'only published vehicles', 'publish', $args['post_status'] );
fahrzeugsync_assert( 'the caller keeps their own arguments', 12, $args['posts_per_page'] );
fahrzeugsync_assert( 'the search term becomes s', 'estate', $args['s'] );
fahrzeugsync_assert( 'the sort survives', array( 'fahrzeugsync_sorted' => 'ASC' ), $args['orderby'] );
fahrzeugsync_assert( 'filter and sort clauses are joined, not overwritten', 'AND', $args['meta_query']['relation'] );

fahrzeugsync_assert(
	'an empty selection asks for nothing in particular',
	false,
	isset( Fahrzeugsync_Facets::query_args( array() )['meta_query'] )
);

fahrzeugsync_section( 'Is anything filtered' );

fahrzeugsync_assert( 'an empty selection is not', false, Fahrzeugsync_Facets::is_filtered( array() ) );
fahrzeugsync_assert( 'a sort on its own is not', false, Fahrzeugsync_Facets::is_filtered( array( 'sort' => 'price-asc' ) ) );
fahrzeugsync_assert( 'a facet is', true, Fahrzeugsync_Facets::is_filtered( array( 'make' => array( 'Audi' ) ) ) );

fahrzeugsync_section( 'Active filters, and the way back out' );

$selection = array(
	'make'  => array( 'Audi' ),
	'fuel'  => array( 'Diesel', 'Petrol' ),
	'price' => array( 'max' => 20000.0 ),
	'sort'  => 'price-asc',
);

$chips = Fahrzeugsync_Facets::chips( $selection );

fahrzeugsync_assert( 'one chip per value, none for the sort', 4, count( $chips ) );
fahrzeugsync_assert( 'a chip names its value', 'Audi', $chips[0]['value'] );
fahrzeugsync_assert( 'a range chip reads as a range', 'up to 20,000 €', $chips[3]['value'] );

fahrzeugsync_assert_contains( 'removing a facet drops it from the URL', 'fahrzeugsync_fuel', $chips[0]['url'] );
fahrzeugsync_assert( 'and the facet itself is gone', false, strpos( $chips[0]['url'], 'fahrzeugsync_make' ) );

$one_left = Fahrzeugsync_Facets::url_without( $selection, 'fuel', 'Diesel' );
fahrzeugsync_assert_contains( 'removing one value of several keeps the others', 'Petrol', rawurldecode( $one_left ) );
fahrzeugsync_assert( 'and drops only the one', false, strpos( rawurldecode( $one_left ), 'Diesel' ) );

fahrzeugsync_assert(
	'a selection turns back into query arguments',
	array(
		'fahrzeugsync_make'      => array( 'Audi' ),
		'fahrzeugsync_fuel'      => array( 'Diesel', 'Petrol' ),
		'fahrzeugsync_price_max' => 20000.0,
		'fahrzeugsync_sort'      => 'price-asc',
	),
	Fahrzeugsync_Facets::to_query( $selection )
);

fahrzeugsync_assert(
	'a request survives the round trip',
	$selection,
	Fahrzeugsync_Facets::parse( Fahrzeugsync_Facets::to_query( $selection ) )
);

fahrzeugsync_section( 'How a range reads' );

fahrzeugsync_assert(
	'both bounds',
	'1,000 to 2,000 €',
	Fahrzeugsync_Facets::range_label(
		array(
			'min' => 1000,
			'max' => 2000,
		),
		'€'
	)
);
fahrzeugsync_assert( 'only a lower one', 'from 1,000 €', Fahrzeugsync_Facets::range_label( array( 'min' => 1000 ), '€' ) );
fahrzeugsync_assert( 'only an upper one', 'up to 2,000 €', Fahrzeugsync_Facets::range_label( array( 'max' => 2000 ), '€' ) );
fahrzeugsync_assert( 'neither', '', Fahrzeugsync_Facets::range_label( array() ) );

fahrzeugsync_assert(
	'a year has no thousands separator',
	'2015 to 2025',
	Fahrzeugsync_Facets::range_label(
		array(
			'min' => 2015,
			'max' => 2025,
		),
		'',
		false
	)
);
$fahrzeugsync_definitions = Fahrzeugsync_Facets::definitions();
fahrzeugsync_assert( 'and the registration year is marked as one', false, $fahrzeugsync_definitions['year']['grouping'] );
$fahrzeugsync_year_chips = Fahrzeugsync_Facets::chips(
	array(
		'year' => array(
			'min' => 2015,
			'max' => 2025,
		),
	)
);
fahrzeugsync_assert( 'and its chip reads that way too', '2015 to 2025', $fahrzeugsync_year_chips[0]['value'] );

fahrzeugsync_section( 'Make' );

fahrzeugsync_assert( 'the make shows the logo of the chosen make', true, $fahrzeugsync_definitions['make']['logos'] );
fahrzeugsync_assert( 'the model shows none', false, isset( $fahrzeugsync_definitions['model']['logos'] ) );

fahrzeugsync_section( 'Vehicle category' );

fahrzeugsync_assert( 'the vehicle category comes first after the search', array( 'q', 'class' ), array_slice( array_keys( $fahrzeugsync_definitions ), 0, 2 ) );
fahrzeugsync_assert( 'it filters on the class label', 'class', $fahrzeugsync_definitions['class']['meta'] );
fahrzeugsync_assert( 'and draws its icons from the class key', 'class_key', $fahrzeugsync_definitions['class']['icons'] );
fahrzeugsync_assert(
	'several categories can be chosen at once',
	array( 'Car', 'Construction machine' ),
	Fahrzeugsync_Facets::parse( array( 'fahrzeugsync_class' => array( 'Car', 'Construction machine' ) ) )['class']
);
fahrzeugsync_assert(
	'a single value in the URL works too',
	array( 'Car' ),
	Fahrzeugsync_Facets::parse( array( 'fahrzeugsync_class' => 'Car' ) )['class']
);
$fahrzeugsync_class_chips = Fahrzeugsync_Facets::chips( array( 'class' => array( 'Car' ) ) );
fahrzeugsync_assert( 'its chip names the facet', 'Vehicle category', $fahrzeugsync_class_chips[0]['label'] );
fahrzeugsync_assert( 'the body type draws its icons from the category key', 'category_key', $fahrzeugsync_definitions['category']['icons'] );
fahrzeugsync_assert(
	'several body types can be chosen at once',
	array( 'Estate car', 'Saloon' ),
	Fahrzeugsync_Facets::parse( array( 'fahrzeugsync_category' => array( 'Estate car', 'Saloon' ) ) )['category']
);
fahrzeugsync_assert(
	'and an old link with one body type still works',
	array( 'Saloon' ),
	Fahrzeugsync_Facets::parse( array( 'fahrzeugsync_category' => 'Saloon' ) )['category']
);

$fahrzeugsync_seed = static function ( $meta, $choices, $icon_meta, $icons ) {
	$version = (string) get_option( Fahrzeugsync_Facet_Store::OPT_VERSION, '0' );

	$GLOBALS['fahrzeugsync_test_transients'][ Fahrzeugsync_Facets::CACHE . 'choices_' . md5( $version . '|' . $meta . '|' . wp_json_encode( null ) ) ] = $choices;
	$GLOBALS['fahrzeugsync_test_transients'][ Fahrzeugsync_Facets::CACHE . 'icons_' . md5( $version . '|' . $meta . '|' . $icon_meta ) ]               = $icons;
};

$fahrzeugsync_seed( 'class', array( 'Car' => 12 ), 'class_key', array( 'Car' => 'Car' ) );
fahrzeugsync_assert( 'a dealer with only cars gets no vehicle category tiles', false, Fahrzeugsync_Facets::tiles( 'class' ) );
fahrzeugsync_assert( 'there is only the one choice, which the bar leaves out', array( 'Car' => 12 ), Fahrzeugsync_Facets::choices( 'class' ) );
fahrzeugsync_assert( 'unless the category is already chosen, so it can be taken back', true, Fahrzeugsync_Facets::tiles( 'class', array( 'class' => array( 'Car' ) ) ) );

$fahrzeugsync_seed(
	'class',
	array(
		'Car'                  => 4,
		'Construction machine' => 6,
	),
	'class_key',
	array(
		'Car'                  => 'Car',
		'Construction machine' => 'ConstructionMachine',
	)
);
fahrzeugsync_assert( 'two categories are tiles', true, Fahrzeugsync_Facets::tiles( 'class' ) );

$fahrzeugsync_seed(
	'category',
	array(
		'Estate car' => 3,
		'Saloon'     => 2,
	),
	'category_key',
	array(
		'Estate car' => 'EstateCar',
		'Saloon'     => 'Limousine',
	)
);
fahrzeugsync_assert( 'the body types of cars are tiles, also when only cars are in stock', true, Fahrzeugsync_Facets::tiles( 'category' ) );

$fahrzeugsync_seed(
	'category',
	array(
		'Caterpillar digger' => 4,
		'Wheel loader'       => 2,
	),
	'category_key',
	array(
		'Caterpillar digger' => 'CaterpillarDigger',
		'Wheel loader'       => 'WheelLoader',
	)
);
fahrzeugsync_assert( 'body types without icons are a dropdown', false, Fahrzeugsync_Facets::tiles( 'category' ) );

fahrzeugsync_section( 'Choices stay in place while the selection narrows' );

class WP_Query {
	/** @var int[] */
	public $posts = array();

	/** @var int */
	public $found_posts = 0;

	/** @param array $args */
	public function __construct( $args = array() ) {
		$this->posts       = isset( $GLOBALS['fahrzeugsync_test_query_ids'] ) ? $GLOBALS['fahrzeugsync_test_query_ids'] : array();
		$this->found_posts = count( $this->posts );
	}
}

$fahrzeugsync_seed_for = static function ( $meta, $ids, $choices ) {
	$version = (string) get_option( Fahrzeugsync_Facet_Store::OPT_VERSION, '0' );

	$GLOBALS['fahrzeugsync_test_transients'][ Fahrzeugsync_Facets::CACHE . 'choices_' . md5( $version . '|' . $meta . '|' . wp_json_encode( $ids ) ) ] = $choices;
};

$GLOBALS['fahrzeugsync_test_query_ids'] = array( 10, 11, 12 );
$fahrzeugsync_seed(
	'make',
	array(
		'ALPINA' => 1,
		'Audi'   => 3,
		'BMW'    => 5,
	),
	'',
	array()
);
$fahrzeugsync_seed_for( 'make', array( 10, 11, 12 ), array( 'BMW' => 3 ) );
$fahrzeugsync_cabrio = array( 'category' => array( 'Cabrio' ) );

fahrzeugsync_assert( 'a dropdown lists the makes the rest of the selection has', array( 'BMW' => 3 ), Fahrzeugsync_Facets::options( 'make', $fahrzeugsync_cabrio ) );
fahrzeugsync_assert(
	'a chosen make stays in it with nothing found, so the dropdown never claims "Any"',
	array(
		'ALPINA' => 0,
		'BMW'    => 3,
	),
	Fahrzeugsync_Facets::options( 'make', $fahrzeugsync_cabrio + array( 'make' => array( 'ALPINA' ) ) )
);
fahrzeugsync_assert(
	'pills get every make of the stock, the empty ones at nought',
	array(
		'ALPINA' => 0,
		'Audi'   => 0,
		'BMW'    => 3,
	),
	Fahrzeugsync_Facets::options( 'make', $fahrzeugsync_cabrio, true )
);
fahrzeugsync_assert( 'a facet with two values in stock is offered, whatever is chosen', true, Fahrzeugsync_Facets::offered( 'make', $fahrzeugsync_cabrio ) );

$fahrzeugsync_seed(
	'category',
	array(
		'Cabrio' => 3,
		'SUV'    => 86,
	),
	'category_key',
	array(
		'Cabrio' => 'Cabrio',
		'SUV'    => 'OffRoad',
	)
);
$fahrzeugsync_seed_for( 'category', array( 10, 11, 12 ), array( 'SUV' => 1 ) );
fahrzeugsync_assert( 'the body type tiles stay when one make leaves one body type', true, Fahrzeugsync_Facets::tiles( 'category', array( 'make' => array( 'ALPINA' ) ) ) );

$fahrzeugsync_seed( 'class', array( 'Car' => 12 ), 'class_key', array( 'Car' => 'Car' ) );
fahrzeugsync_assert( 'a facet with one value in stock is left out', false, Fahrzeugsync_Facets::offered( 'class' ) );
fahrzeugsync_assert( 'unless it is chosen', true, Fahrzeugsync_Facets::offered( 'class', array( 'class' => array( 'Car' ) ) ) );

foreach ( array( 'model', 'condition', 'fuel', 'gearbox', 'exteriorColor', 'priceRating_badge' ) as $fahrzeugsync_meta ) {
	$fahrzeugsync_seed( $fahrzeugsync_meta, array(), '', array() );
	$fahrzeugsync_seed_for( $fahrzeugsync_meta, array( 10, 11, 12 ), array() );
}
$fahrzeugsync_seed_for( 'class', array( 10, 11, 12 ), array( 'Car' => 3 ) );

$fahrzeugsync_counts = Fahrzeugsync_Facets::counts( $fahrzeugsync_cabrio + array( 'make' => array( 'ALPINA' ) ) );
fahrzeugsync_assert( 'the live counts carry the number of vehicles', 3, $fahrzeugsync_counts['total'] );
fahrzeugsync_assert( 'and the label of the button', 'Show 3 vehicles', $fahrzeugsync_counts['button'] );
fahrzeugsync_assert(
	'a make with nothing found is sent as nought',
	array(
		'value' => 'ALPINA',
		'count' => 0,
		'text'  => '0',
	),
	$fahrzeugsync_counts['facets']['make'][0]
);
fahrzeugsync_assert( 'search and ranges have no counts', false, isset( $fahrzeugsync_counts['facets']['q'] ) || isset( $fahrzeugsync_counts['facets']['price'] ) );
fahrzeugsync_assert( 'no vehicle found says so on the button', 'No matching vehicles', Fahrzeugsync_Facets::button_label( 0 ) );
fahrzeugsync_assert( 'one vehicle in the singular', 'Show 1 vehicle', Fahrzeugsync_Facets::button_label( 1 ) );

unset( $GLOBALS['fahrzeugsync_test_query_ids'] );

fahrzeugsync_assert( 'a facet without icons asks for none', array(), Fahrzeugsync_Facets::icon_keys( 'make' ) );
fahrzeugsync_assert( 'nor does an unknown one', array(), Fahrzeugsync_Facets::icon_keys( 'nope' ) );

fahrzeugsync_section( 'Price rating' );

$fahrzeugsync_definitions = Fahrzeugsync_Facets::definitions();
fahrzeugsync_assert( 'offered as a filter', 'checkbox', $fahrzeugsync_definitions['rating']['type'] );
fahrzeugsync_assert( 'on the ratings worth showing only', 'priceRating_badge', $fahrzeugsync_definitions['rating']['meta'] );
fahrzeugsync_assert( 'right after the price', 'rating', array_keys( $fahrzeugsync_definitions )[ array_search( 'price', array_keys( $fahrzeugsync_definitions ), true ) + 1 ] );

$GLOBALS['fahrzeugsync_test_options'][ Fahrzeugsync_Settings::OPTION ] = array( 'price_rating' => 'no' );
fahrzeugsync_assert( 'gone when the rating is switched off', false, isset( Fahrzeugsync_Facets::definitions()['rating'] ) );
unset( $GLOBALS['fahrzeugsync_test_options'][ Fahrzeugsync_Settings::OPTION ] );

fahrzeugsync_result();
