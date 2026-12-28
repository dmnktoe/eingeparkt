<?php

$GLOBALS['wmds_test_uploads'] = sys_get_temp_dir() . '/wmds-test-logos-' . getmypid();

function wp_upload_dir() {
	return array(
		'basedir' => $GLOBALS['wmds_test_uploads'],
		'baseurl' => 'https://example.invalid/wp-content/uploads',
	);
}

require_once __DIR__ . '/bootstrap.php';

require_once __DIR__ . '/../includes/class-wmds-logos.php';

wmds_section( 'Normalisation: key and file name meet' );

wmds_assert( 'LAND ROVER', 'landrover', WMDS_Logos::normalize( 'LAND ROVER' ) );
wmds_assert( 'Land Rover.png', 'landrover', WMDS_Logos::normalize( 'Land Rover' ) );
wmds_assert( 'MERCEDES-BENZ', 'mercedesbenz', WMDS_Logos::normalize( 'MERCEDES-BENZ' ) );
wmds_assert( 'Mercedes-Benz.png', 'mercedesbenz', WMDS_Logos::normalize( 'Mercedes-Benz' ) );
wmds_assert( 'Citroen with a diaeresis', 'citroen', WMDS_Logos::normalize( 'Citroën' ) );
wmds_assert( 'CITROEN without', 'citroen', WMDS_Logos::normalize( 'CITROEN' ) );
wmds_assert( 'BMW stays BMW', 'bmw', WMDS_Logos::normalize( 'BMW' ) );
wmds_assert( 'ALPINA', 'alpina', WMDS_Logos::normalize( 'ALPINA' ) );
wmds_assert( 'Alfa Romeo', 'alfaromeo', WMDS_Logos::normalize( 'ALFA ROMEO' ) );
wmds_assert( 'Harley-Davidson', 'harleydavidson', WMDS_Logos::normalize( 'HARLEY-DAVIDSON' ) );
wmds_assert( 'empty stays empty', '', WMDS_Logos::normalize( '   ' ) );

wmds_section( 'Without an uploaded logo there is none' );

wmds_assert( 'no folder, no logo', '', WMDS_Logos::url( 'BMW' ) );

wmds_section( 'Matching against the uploaded logos' );

$files = glob( dirname( __DIR__ ) . '/logos/*.png' );
wmds_assert( '32 logos in the download', 32, count( (array) $files ) );

mkdir( $GLOBALS['wmds_test_uploads'] . '/wmds-logos', 0777, true );
foreach ( $files as $file ) {
	copy( $file, $GLOBALS['wmds_test_uploads'] . '/wmds-logos/' . basename( $file ) );
}
WMDS_Logos::flush();

$keys = array(
	'LAND ROVER'      => 'Land Rover',
	'VOLVO'           => 'Volvo',
	'BMW'             => 'BMW',
	'MERCEDES-BENZ'   => 'Mercedes-Benz',
	'ALFA ROMEO'      => 'Alfa Romeo',
	'CITROEN'         => 'Citro',
	'MINI'            => 'MINI',
	'ALPINA'          => 'ALPINA',
	'INEOS'           => 'INEOS',
	'HARLEY-DAVIDSON' => 'Harley-Davidson',
	'VOLKSWAGEN'      => 'Volkswagen',
	'SKODA'           => 'Skoda',
	'OPEL'            => 'Opel',
	'HYUNDAI'         => 'Hyundai',
);

foreach ( $keys as $key => $expected_in_filename ) {
	$url = WMDS_Logos::url( $key );
	wmds_assert_contains( $key . ' finds a logo', $expected_in_filename, rawurldecode( $url ) );
}

wmds_section( 'mobile.de sends VW, the file is called Volkswagen' );

wmds_assert_contains( 'VW finds a logo', 'Volkswagen', rawurldecode( WMDS_Logos::url( 'VW' ) ) );
wmds_assert_contains( 'vw in lower case', 'Volkswagen', rawurldecode( WMDS_Logos::url( 'vw' ) ) );
wmds_assert_contains( 'VOLKSWAGEN still works', 'Volkswagen', rawurldecode( WMDS_Logos::url( 'VOLKSWAGEN' ) ) );

wmds_section( 'An unknown make yields nothing rather than a broken image' );

wmds_assert( 'make with no file', '', WMDS_Logos::url( 'TESLA' ) );
wmds_assert( 'empty key', '', WMDS_Logos::url( '' ) );
wmds_assert( 'nonsense', '', WMDS_Logos::url( '###' ) );

wmds_section( 'The URL points into the uploads folder' );

wmds_assert_contains( 'base URL', 'https://example.invalid/wp-content/uploads/wmds-logos/', WMDS_Logos::url( 'VOLVO' ) );
wmds_assert_contains( 'spaces encoded', 'Land%20Rover', WMDS_Logos::url( 'LAND ROVER' ) );

array_map( 'unlink', glob( $GLOBALS['wmds_test_uploads'] . '/wmds-logos/*' ) );
rmdir( $GLOBALS['wmds_test_uploads'] . '/wmds-logos' );
rmdir( $GLOBALS['wmds_test_uploads'] );

wmds_result();
