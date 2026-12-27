<?php
/**
 * Plugin Name: fahrzeugsync
 * Plugin URI:  https://github.com/dmnktoe/fahrzeugsync
 * Description: Synchronises a dealer's vehicle inventory from the mobile.de Search API into a "fahrzeuge" custom post type. Brings its own filters, templates, blocks and shortcodes, and works with existing theme templates.
 * Version:     3.0.0
 * Author:      yl33ly
 * Author URI:  https://yl33ly.dev
 * License:     GPL-2.0-or-later
 * Text Domain: fahrzeugsync
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.0
 * Update URI: https://github.com/dmnktoe/fahrzeugsync
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FAHRZEUGSYNC_VERSION', '3.0.0' );
define( 'FAHRZEUGSYNC_FILE', __FILE__ );
define( 'FAHRZEUGSYNC_DIR', plugin_dir_path( __FILE__ ) );
define( 'FAHRZEUGSYNC_URL', plugin_dir_url( __FILE__ ) );

define( 'FAHRZEUGSYNC_CPT', 'fahrzeuge' );

define( 'FAHRZEUGSYNC_CRON_HOOK', 'fahrzeugsync_import_event' );
define( 'FAHRZEUGSYNC_CRON_FULL_HOOK', 'fahrzeugsync_full_sync_event' );

require_once FAHRZEUGSYNC_DIR . 'includes/class-fahrzeugsync-autoloader.php';
Fahrzeugsync_Autoloader::register();

require_once FAHRZEUGSYNC_DIR . 'includes/class-fahrzeugsync-logos.php';
require_once FAHRZEUGSYNC_DIR . 'includes/class-fahrzeugsync-stickers.php';

Fahrzeugsync_Plugin::boot( __FILE__ );
