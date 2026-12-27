<?php

$GLOBALS['fahrzeugsync_boot_shortcodes'] = array();
$GLOBALS['fahrzeugsync_boot_actions']    = array();

function add_shortcode( $tag, $callback ) {
	$GLOBALS['fahrzeugsync_boot_shortcodes'][] = $tag;

	return true;
}

function add_action( $hook, $callback = null, $priority = 10, $args = 1 ) {
	$GLOBALS['fahrzeugsync_boot_actions'][] = $hook;

	return true;
}

function add_filter( $hook, $callback = null, $priority = 10, $args = 1 ) {
	$GLOBALS['fahrzeugsync_boot_actions'][] = $hook;

	return true;
}

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/wp-admin-fake.php';

function plugin_dir_path( $file ) {
	return dirname( $file ) . '/';
}

function plugin_dir_url( $file ) {
	return 'https://example.invalid/wp-content/plugins/fahrzeugsync/';
}

function content_url( $path = '' ) {
	return 'https://example.invalid/wp-content' . $path;
}

function register_activation_hook( $file, $callback ) {
	return true;
}

function register_deactivation_hook( $file, $callback ) {
	return true;
}

function load_plugin_textdomain( $domain, $deprecated = false, $path = false ) {
	return true;
}

function spl_autoload_registered() {
	foreach ( (array) spl_autoload_functions() as $entry ) {
		if ( is_array( $entry ) && 'Fahrzeugsync_Autoloader' === $entry[0] ) {
			return true;
		}
	}

	return false;
}

require_once dirname( __DIR__ ) . '/fahrzeugsync.php';

fahrzeugsync_section( 'The plugin file wires itself up' );

fahrzeugsync_assert( 'the autoloader is registered', true, spl_autoload_registered() );
fahrzeugsync_assert( 'the post type is registered on init', true, in_array( 'init', $GLOBALS['fahrzeugsync_boot_actions'], true ) );
fahrzeugsync_assert( 'the import event has a listener', true, in_array( FAHRZEUGSYNC_CRON_HOOK, $GLOBALS['fahrzeugsync_boot_actions'], true ) );
fahrzeugsync_assert( 'a lost schedule is looked for on init', true, is_callable( array( 'Fahrzeugsync_Plugin', 'maybe_ensure_schedule' ) ) );

fahrzeugsync_section( 'Classes nobody required by hand are there anyway' );

foreach ( array(
	'Fahrzeugsync_Settings',
	'Fahrzeugsync_Status',
	'Fahrzeugsync_Importer',
	'Fahrzeugsync_Vehicle',
	'Fahrzeugsync_Templates',
	'Fahrzeugsync_Facets',
	'Fahrzeugsync_Facet_Request',
	'Fahrzeugsync_Facet_Query',
	'Fahrzeugsync_Facet_Store',
	'Fahrzeugsync_Blocks',
	'Fahrzeugsync_Catalog',
	'Fahrzeugsync_Leads',
	'Fahrzeugsync_Seo',
	'Fahrzeugsync_Alerts',
	'Fahrzeugsync_Str',
	'Fahrzeugsync_Num',
	'Fahrzeugsync_Date',
	'Fahrzeugsync_Mail',
	'Fahrzeugsync_Log',
	'Fahrzeugsync_Images',
	'Fahrzeugsync_Lead_Form',
	'Fahrzeugsync_Lead_Mail',
	'Fahrzeugsync_Removed',
	'Fahrzeugsync_Similar',
	'Fahrzeugsync_Plugin',
) as $fahrzeugsync_class ) {
	fahrzeugsync_assert( sprintf( '%s resolved', $fahrzeugsync_class ), true, class_exists( $fahrzeugsync_class ) );
}

fahrzeugsync_section( 'A tab is found in its own directory' );

foreach ( array( 'Overview', 'Settings', 'Enquiries', 'Embed', 'Tools' ) as $fahrzeugsync_tab ) {
	fahrzeugsync_assert( sprintf( 'Fahrzeugsync_Tab_%s resolved', $fahrzeugsync_tab ), true, class_exists( 'Fahrzeugsync_Tab_' . $fahrzeugsync_tab ) );
}

fahrzeugsync_section( 'The shortcodes a lazy load would have swallowed' );

foreach ( array( 'vehicle-logo', 'emission-sticker' ) as $fahrzeugsync_tag ) {
	fahrzeugsync_assert(
		sprintf( '[%s] is registered', $fahrzeugsync_tag ),
		true,
		in_array( $fahrzeugsync_tag, $GLOBALS['fahrzeugsync_boot_shortcodes'], true )
	);
}

fahrzeugsync_section( 'And the ones an init() method registers' );

foreach ( array( 'vehicles', 'vehicle-filter', 'vehicle-count', 'vehicle-enquiry' ) as $fahrzeugsync_tag ) {
	fahrzeugsync_assert(
		sprintf( '[%s] is registered', $fahrzeugsync_tag ),
		true,
		in_array( $fahrzeugsync_tag, $GLOBALS['fahrzeugsync_boot_shortcodes'], true )
	);
}

fahrzeugsync_section( 'A lost schedule comes back' );

$GLOBALS['fahrzeugsync_admin_schedule'] = array();

Fahrzeugsync_Plugin::maybe_ensure_schedule();
fahrzeugsync_assert( 'the sync is scheduled again', true, isset( $GLOBALS['fahrzeugsync_admin_schedule'][ FAHRZEUGSYNC_CRON_HOOK ] ) );
fahrzeugsync_assert( 'and so is the daily full sync', true, isset( $GLOBALS['fahrzeugsync_admin_schedule'][ FAHRZEUGSYNC_CRON_FULL_HOOK ] ) );

$GLOBALS['fahrzeugsync_admin_schedule'][ FAHRZEUGSYNC_CRON_HOOK ] = 12345;
Fahrzeugsync_Plugin::ensure_schedule();
fahrzeugsync_assert( 'an event that is there is left alone', 12345, $GLOBALS['fahrzeugsync_admin_schedule'][ FAHRZEUGSYNC_CRON_HOOK ] );

fahrzeugsync_result();
