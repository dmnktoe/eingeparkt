<?php

require_once __DIR__ . '/bootstrap.php';

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = '' ) {
		return $text;
	}
}

if ( ! function_exists( 'wp_upload_dir' ) ) {
	function wp_upload_dir() {
		return array(
			'basedir' => sys_get_temp_dir(),
			'error'   => false,
		);
	}
}

if ( ! function_exists( 'wp_is_writable' ) ) {
	function wp_is_writable( $path ) {
		return is_writable( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- the stub is what the plugin calls instead.
	}
}

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $key, $default = false ) {
		return isset( $GLOBALS['fahrzeugsync_test_options'][ $key ] ) ? $GLOBALS['fahrzeugsync_test_options'][ $key ] : $default;
	}
}

if ( ! function_exists( 'size_format' ) ) {
	function size_format( $bytes, $decimals = 0 ) {
		return round( $bytes / 1048576 ) . ' MB';
	}
}

$GLOBALS['fahrzeugsync_test_options'] = array( 'permalink_structure' => '/%postname%/' );
$GLOBALS['wp_version']                = '6.4';

require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-str.php';
require_once dirname( __DIR__ ) . '/includes/integrations/class-fahrzeugsync-smtp.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-requirements.php';

fahrzeugsync_section( 'php.ini shorthand' );

fahrzeugsync_assert( 'megabytes', 268435456, Fahrzeugsync_Requirements::bytes( '256M' ) );
fahrzeugsync_assert( 'gigabytes', 1073741824, Fahrzeugsync_Requirements::bytes( '1G' ) );
fahrzeugsync_assert( 'kilobytes', 524288, Fahrzeugsync_Requirements::bytes( '512K' ) );
fahrzeugsync_assert( 'plain bytes', 1024, Fahrzeugsync_Requirements::bytes( '1024' ) );
fahrzeugsync_assert( 'unlimited', -1, Fahrzeugsync_Requirements::bytes( '-1' ) );
fahrzeugsync_assert( 'nothing at all', 0, Fahrzeugsync_Requirements::bytes( '' ) );
fahrzeugsync_assert( 'lower case is the same', 268435456, Fahrzeugsync_Requirements::bytes( '256m' ) );

fahrzeugsync_section( 'Every check reports a shape the tab can render' );

$checks = Fahrzeugsync_Requirements::all();

fahrzeugsync_assert( 'there are checks', true, count( $checks ) > 5 );

$statuses = array( Fahrzeugsync_Requirements::OK, Fahrzeugsync_Requirements::WARN, Fahrzeugsync_Requirements::FAIL );
$complete = true;
$known    = true;
$keys     = array();

foreach ( $checks as $check ) {
	foreach ( array( 'key', 'group', 'label', 'value', 'status', 'hint' ) as $field ) {
		if ( ! array_key_exists( $field, $check ) ) {
			$complete = false;
		}
	}
	if ( ! in_array( $check['status'], $statuses, true ) ) {
		$known = false;
	}
	$keys[] = $check['key'];
}

fahrzeugsync_assert( 'each one is complete', true, $complete );
fahrzeugsync_assert( 'each status is one of the three', true, $known );
fahrzeugsync_assert( 'no key appears twice', count( $keys ), count( array_unique( $keys ) ) );

fahrzeugsync_section( 'The checks that matter are covered' );

foreach ( array( 'php', 'wp', 'ext-json', 'image-editor', 'execution-time', 'memory', 'uploads', 'permalinks', 'rewrite', 'cron', 'outbound' ) as $key ) {
	fahrzeugsync_assert( $key, true, in_array( $key, $keys, true ) );
}

fahrzeugsync_section( 'The tally adds up' );

$tally = Fahrzeugsync_Requirements::tally();

fahrzeugsync_assert( 'every check is counted once', count( $checks ), $tally['ok'] + $tally['warn'] + $tally['fail'] );

fahrzeugsync_section( 'This PHP passes its own requirement' );

$php = null;
foreach ( $checks as $check ) {
	if ( 'php' === $check['key'] ) {
		$php = $check;
	}
}

fahrzeugsync_assert( 'the version is reported', PHP_VERSION, $php['value'] );
fahrzeugsync_assert( 'and it is not a hard failure', true, Fahrzeugsync_Requirements::FAIL !== $php['status'] );

fahrzeugsync_result();
