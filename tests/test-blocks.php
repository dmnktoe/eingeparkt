<?php

require_once __DIR__ . '/bootstrap.php';

$GLOBALS['fahrzeugsync_boot_blocks']     = array();
$GLOBALS['fahrzeugsync_boot_scripts']    = array();
$GLOBALS['fahrzeugsync_boot_categories'] = array(
	array(
		'slug'  => 'text',
		'title' => 'Text',
	),
);

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	if ( 'init' === $hook && is_array( $callback ) && 'register' === $callback[1] ) {
		call_user_func( $callback );
	}

	return true;
}

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	if ( 'block_categories_all' === $hook && is_callable( $callback ) ) {
		$GLOBALS['fahrzeugsync_boot_categories'] = call_user_func( $callback, $GLOBALS['fahrzeugsync_boot_categories'], null );
	}

	return true;
}

function wp_register_script( $handle, $src, $deps = array(), $version = false, $args = array() ) {
	$GLOBALS['fahrzeugsync_boot_scripts'][ $handle ] = array(
		'src'     => $src,
		'deps'    => $deps,
		'version' => $version,
	);

	return true;
}

function wp_set_script_translations( $handle, $domain, $path = null ) {
	return true;
}

function register_block_type( $name, $args = array() ) {
	$GLOBALS['fahrzeugsync_boot_blocks'][ $name ] = $args;

	return true;
}

if ( ! defined( 'FAHRZEUGSYNC_VERSION' ) ) {
	define( 'FAHRZEUGSYNC_VERSION', '0.0.0' );
}
if ( ! defined( 'FAHRZEUGSYNC_URL' ) ) {
	define( 'FAHRZEUGSYNC_URL', 'https://example.invalid/wp-content/plugins/fahrzeugsync/' );
}
if ( ! defined( 'FAHRZEUGSYNC_DIR' ) ) {
	define( 'FAHRZEUGSYNC_DIR', dirname( __DIR__ ) . '/' );
}

require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-blocks.php';

Fahrzeugsync_Blocks::init();

fahrzeugsync_section( 'The blocks the editor can place' );

foreach ( array( 'fahrzeugsync/vehicles', 'fahrzeugsync/vehicle-filter', 'fahrzeugsync/vehicle-count', 'fahrzeugsync/vehicle-enquiry' ) as $name ) {
	fahrzeugsync_assert( sprintf( '%s is registered', $name ), true, isset( $GLOBALS['fahrzeugsync_boot_blocks'][ $name ] ) );
	fahrzeugsync_assert(
		sprintf( '%s renders on the server', $name ),
		true,
		isset( $GLOBALS['fahrzeugsync_boot_blocks'][ $name ]['render_callback'] )
	);
	fahrzeugsync_assert(
		sprintf( '%s uses the editor script', $name ),
		'fahrzeugsync-blocks',
		isset( $GLOBALS['fahrzeugsync_boot_blocks'][ $name ]['editor_script'] ) ? $GLOBALS['fahrzeugsync_boot_blocks'][ $name ]['editor_script'] : ''
	);
}

fahrzeugsync_assert( 'the editor script is registered', true, isset( $GLOBALS['fahrzeugsync_boot_scripts']['fahrzeugsync-blocks'] ) );
fahrzeugsync_assert_contains(
	'and points at assets/blocks.js',
	'assets/blocks.js',
	$GLOBALS['fahrzeugsync_boot_scripts']['fahrzeugsync-blocks']['src']
);

$slugs = array();
foreach ( $GLOBALS['fahrzeugsync_boot_categories'] as $category ) {
	if ( isset( $category['slug'] ) ) {
		$slugs[] = $category['slug'];
	}
}
fahrzeugsync_assert( 'the inserter has a fahrzeugsync category', true, in_array( 'fahrzeugsync', $slugs, true ) );

fahrzeugsync_section( 'Attributes reach the shortcodes as they expect them' );

class Fahrzeugsync_Templates {
	const HANDLE = 'fahrzeugsync';

	public static $last_atts;

	public static function register() {}

	public static function shortcode( $atts ) {
		self::$last_atts = $atts;

		return 'vehicles';
	}
}

class Fahrzeugsync_Facets {
	public static $last_filter;
	public static $last_count;

	public static function shortcode( $atts = array() ) {
		self::$last_filter = $atts;

		return 'filter';
	}

	public static function shortcode_count( $atts = array() ) {
		self::$last_count = $atts;

		return '3';
	}
}

class Fahrzeugsync_Lead_Form {
	public static $last_atts;

	public static function shortcode( $atts = array() ) {
		self::$last_atts = $atts;

		return 'enquiry';
	}
}

fahrzeugsync_assert(
	'vehicles',
	'vehicles',
	Fahrzeugsync_Blocks::render_vehicles(
		array(
			'postsPerPage' => 12,
			'columns'      => '3',
			'layout'       => 'list',
			'filters'      => true,
			'pagination'   => true,
			'heading'      => 'h2',
			'orderby'      => 'date',
			'order'        => 'ASC',
		)
	)
);
fahrzeugsync_assert(
	'and maps camelCase onto the shortcode names',
	array(
		'posts_per_page' => '12',
		'columns'        => '3',
		'layout'         => 'list',
		'filters'        => 'yes',
		'pagination'     => 'yes',
		'heading'        => 'h2',
		'orderby'        => 'date',
		'order'          => 'ASC',
	),
	Fahrzeugsync_Templates::$last_atts
);

fahrzeugsync_assert(
	'filter',
	'filter',
	Fahrzeugsync_Blocks::render_filter(
		array(
			'facets'  => 'make,price',
			'layout'  => 'sidebar',
			'counts'  => false,
			'heading' => 'Find',
		)
	)
);
fahrzeugsync_assert(
	'and turns booleans into yes/no',
	array(
		'facets'  => 'make,price',
		'layout'  => 'sidebar',
		'counts'  => 'no',
		'heading' => 'Find',
	),
	Fahrzeugsync_Facets::$last_filter
);

fahrzeugsync_assert( 'count', '3', Fahrzeugsync_Blocks::render_count( array( 'filtered' => false ) ) );
fahrzeugsync_assert( 'unfiltered when asked', array( 'filtered' => 'no' ), Fahrzeugsync_Facets::$last_count );

fahrzeugsync_assert(
	'enquiry',
	'enquiry',
	Fahrzeugsync_Blocks::render_enquiry(
		array(
			'vehicle' => 42,
			'heading' => 'Ask',
		)
	)
);
fahrzeugsync_assert(
	'with the vehicle id',
	array(
		'vehicle' => 42,
		'heading' => 'Ask',
	),
	Fahrzeugsync_Lead_Form::$last_atts
);

fahrzeugsync_assert(
	'the stylesheet knows which blocks to follow',
	array( 'fahrzeugsync/vehicles', 'fahrzeugsync/vehicle-filter', 'fahrzeugsync/vehicle-count', 'fahrzeugsync/vehicle-enquiry' ),
	Fahrzeugsync_Blocks::styled_names()
);

fahrzeugsync_result();
