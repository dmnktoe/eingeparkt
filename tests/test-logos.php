<?php

require_once __DIR__ . '/bootstrap.php';

define( 'FAHRZEUGSYNC_DIR', dirname( __DIR__ ) . '/' );
define( 'FAHRZEUGSYNC_URL', 'https://example.invalid/wp-content/plugins/fahrzeugsync/' );

require_once __DIR__ . '/../includes/class-fahrzeugsync-logos.php';

fahrzeugsync_section( 'Normalisation: key and file name meet' );

fahrzeugsync_assert( 'LAND ROVER', 'landrover', Fahrzeugsync_Logos::normalize( 'LAND ROVER' ) );
fahrzeugsync_assert( 'Land Rover.png', 'landrover', Fahrzeugsync_Logos::normalize( 'Land Rover' ) );
fahrzeugsync_assert( 'MERCEDES-BENZ', 'mercedesbenz', Fahrzeugsync_Logos::normalize( 'MERCEDES-BENZ' ) );
fahrzeugsync_assert( 'Mercedes-Benz.png', 'mercedesbenz', Fahrzeugsync_Logos::normalize( 'Mercedes-Benz' ) );
fahrzeugsync_assert( 'Citroen with a diaeresis', 'citroen', Fahrzeugsync_Logos::normalize( 'Citroën' ) );
fahrzeugsync_assert( 'CITROEN without', 'citroen', Fahrzeugsync_Logos::normalize( 'CITROEN' ) );
fahrzeugsync_assert( 'BMW stays BMW', 'bmw', Fahrzeugsync_Logos::normalize( 'BMW' ) );
fahrzeugsync_assert( 'ALPINA', 'alpina', Fahrzeugsync_Logos::normalize( 'ALPINA' ) );
fahrzeugsync_assert( 'Alfa Romeo', 'alfaromeo', Fahrzeugsync_Logos::normalize( 'ALFA ROMEO' ) );
fahrzeugsync_assert( 'Harley-Davidson', 'harleydavidson', Fahrzeugsync_Logos::normalize( 'HARLEY-DAVIDSON' ) );
fahrzeugsync_assert( 'empty stays empty', '', Fahrzeugsync_Logos::normalize( '   ' ) );

fahrzeugsync_section( 'Matching against assets/logos/' );

$files = glob( FAHRZEUGSYNC_DIR . 'assets/logos/*.png' );
fahrzeugsync_assert( '32 logos bundled', 32, count( (array) $files ) );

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
	$url = Fahrzeugsync_Logos::url( $key );
	fahrzeugsync_assert_contains( $key . ' finds a logo', $expected_in_filename, rawurldecode( $url ) );
}

fahrzeugsync_section( 'mobile.de sends VW, the file is called Volkswagen' );

fahrzeugsync_assert_contains( 'VW finds a logo', 'Volkswagen', rawurldecode( Fahrzeugsync_Logos::url( 'VW' ) ) );
fahrzeugsync_assert_contains( 'vw in lower case', 'Volkswagen', rawurldecode( Fahrzeugsync_Logos::url( 'vw' ) ) );
fahrzeugsync_assert_contains( 'VOLKSWAGEN still works', 'Volkswagen', rawurldecode( Fahrzeugsync_Logos::url( 'VOLKSWAGEN' ) ) );

fahrzeugsync_section( 'An unknown make yields nothing rather than a broken image' );

fahrzeugsync_assert( 'make with no file', '', Fahrzeugsync_Logos::url( 'TESLA' ) );
fahrzeugsync_assert( 'empty key', '', Fahrzeugsync_Logos::url( '' ) );
fahrzeugsync_assert( 'nonsense', '', Fahrzeugsync_Logos::url( '###' ) );

fahrzeugsync_section( 'The URL points into the plugin directory' );

fahrzeugsync_assert_contains( 'base URL', FAHRZEUGSYNC_URL . 'assets/logos/', Fahrzeugsync_Logos::url( 'VOLVO' ) );
fahrzeugsync_assert_contains( 'spaces encoded', 'Land%20Rover', Fahrzeugsync_Logos::url( 'LAND ROVER' ) );

fahrzeugsync_result();
