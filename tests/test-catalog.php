<?php

$GLOBALS['fahrzeugsync_test_options']   = array();
$GLOBALS['fahrzeugsync_test_redirects'] = array();
$GLOBALS['fahrzeugsync_test_updates']   = array();

function get_option( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['fahrzeugsync_test_options'] )
		? $GLOBALS['fahrzeugsync_test_options'][ $key ]
		: $default;
}

function update_option( $key, $value, $autoload = true ) {
	$GLOBALS['fahrzeugsync_test_options'][ $key ] = $value;

	return true;
}

function flush_rewrite_rules( $hard = true ) {
	$GLOBALS['fahrzeugsync_test_options']['flushed'] = true;

	return true;
}

function is_admin() {
	return ! empty( $GLOBALS['fahrzeugsync_test_is_admin'] );
}

function wp_doing_ajax() {
	return false;
}

function home_url( $path = '/' ) {
	return 'https://example.invalid' . $path;
}

function get_post_type_archive_link( $post_type ) {
	return 'https://example.invalid/' . $post_type . '/';
}

function apply_filters( $hook, $value ) {
	if ( 'fahrzeugsync_migrate_exit' === $hook ) {
		return false;
	}

	return $value;
}

function wp_safe_redirect( $url, $status = 302 ) {
	$GLOBALS['fahrzeugsync_test_redirects'][] = array(
		'url'    => $url,
		'status' => $status,
	);
}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

function untrailingslashit( $value ) {
	return rtrim( (string) $value, '/\\' );
}

function user_trailingslashit( $value ) {
	return trailingslashit( $value );
}

function wp_unslash( $value ) {
	return $value;
}

class Fahrzeugsync_Test_Wpdb {
	public $posts = 'wp_posts';

	public function update( $table, $data, $where, $format = null, $where_format = null ) {
		$GLOBALS['fahrzeugsync_test_updates'][] = array(
			'table' => $table,
			'data'  => $data,
			'where' => $where,
		);

		return 1;
	}
}

$wpdb = new Fahrzeugsync_Test_Wpdb(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- a stand-in for the tests.

require_once __DIR__ . '/bootstrap.php';

if ( ! defined( 'FAHRZEUGSYNC_VERSION' ) ) {
	define( 'FAHRZEUGSYNC_VERSION', '2.3.0' );
}
if ( ! defined( 'FAHRZEUGSYNC_CPT' ) ) {
	define( 'FAHRZEUGSYNC_CPT', 'fahrzeuge' );
}
if ( ! defined( 'FAHRZEUGSYNC_URL' ) ) {
	define( 'FAHRZEUGSYNC_URL', 'https://example.invalid/wp-content/plugins/fahrzeugsync/' );
}
if ( ! defined( 'FAHRZEUGSYNC_DIR' ) ) {
	define( 'FAHRZEUGSYNC_DIR', dirname( __DIR__ ) . '/' );
}

require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-dashboard.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-blocks.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-catalog.php';

fahrzeugsync_section( 'The catalogue lists every public surface' );

$tags = array();
foreach ( Fahrzeugsync_Catalog::shortcodes() as $shortcode ) {
	$tags[] = $shortcode['tag'];
}
fahrzeugsync_assert(
	'every English shortcode is documented',
	array( 'vehicles', 'vehicle-filter', 'vehicle-count', 'vehicle-enquiry', 'vehicle-logo', 'emission-sticker' ),
	$tags
);

$blocks = array();
foreach ( Fahrzeugsync_Catalog::blocks() as $block ) {
	$blocks[] = $block['name'];
}
fahrzeugsync_assert(
	'every block is documented',
	array( 'fahrzeugsync/vehicles', 'fahrzeugsync/vehicle-filter', 'fahrzeugsync/vehicle-count', 'fahrzeugsync/vehicle-enquiry' ),
	$blocks
);

$widgets = Fahrzeugsync_Catalog::widgets();
fahrzeugsync_assert( 'the dashboard widget is documented', 1, count( $widgets ) );
fahrzeugsync_assert( 'under its real id', Fahrzeugsync_Dashboard::WIDGET, $widgets[0]['id'] );

fahrzeugsync_result();
