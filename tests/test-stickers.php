<?php

require_once __DIR__ . '/bootstrap.php';

define( 'FAHRZEUGSYNC_DIR', dirname( __DIR__ ) . '/' );
define( 'FAHRZEUGSYNC_URL', 'https://example.invalid/wp-content/plugins/fahrzeugsync/' );

require_once __DIR__ . '/../includes/class-fahrzeugsync-stickers.php';

fahrzeugsync_section( 'The feed key decides the colour' );

fahrzeugsync_assert( 'green', 'green', Fahrzeugsync_Stickers::normalize( 'EMISSIONSSTICKER_GREEN' ) );
fahrzeugsync_assert( 'yellow', 'yellow', Fahrzeugsync_Stickers::normalize( 'EMISSIONSSTICKER_YELLOW' ) );
fahrzeugsync_assert( 'red', 'red', Fahrzeugsync_Stickers::normalize( 'EMISSIONSSTICKER_RED' ) );
fahrzeugsync_assert( 'lower case works too', 'green', Fahrzeugsync_Stickers::normalize( 'green' ) );
fahrzeugsync_assert( 'group 4 is the green one', 'green', Fahrzeugsync_Stickers::normalize( '4' ) );
fahrzeugsync_assert( 'group 3 is yellow', 'yellow', Fahrzeugsync_Stickers::normalize( '3' ) );
fahrzeugsync_assert( 'group 2 is red', 'red', Fahrzeugsync_Stickers::normalize( '2' ) );
fahrzeugsync_assert( 'group 1 has no sticker', '', Fahrzeugsync_Stickers::normalize( '1' ) );
fahrzeugsync_assert( 'none stays empty', '', Fahrzeugsync_Stickers::normalize( 'EMISSIONSSTICKER_NONE' ) );
fahrzeugsync_assert( 'nothing stored', '', Fahrzeugsync_Stickers::normalize( '' ) );

fahrzeugsync_section( 'A resolved label still finds its file' );

fahrzeugsync_assert( 'a resolved label leads with the group', 'green', Fahrzeugsync_Stickers::normalize( '4 (Gruen)' ) );
fahrzeugsync_assert( 'and in English too', 'yellow', Fahrzeugsync_Stickers::normalize( '3 (yellow)' ) );

fahrzeugsync_section( 'URLs point at files that exist' );

foreach ( array( 'red', 'yellow', 'green' ) as $fahrzeugsync_colour ) {
	$url = Fahrzeugsync_Stickers::url( 'EMISSIONSSTICKER_' . strtoupper( $fahrzeugsync_colour ) );

	fahrzeugsync_assert_contains( $fahrzeugsync_colour . ' has a URL', 'assets/emission-stickers/' . $fahrzeugsync_colour . '.svg', $url );
	fahrzeugsync_assert(
		$fahrzeugsync_colour . '.svg is shipped',
		true,
		file_exists( FAHRZEUGSYNC_DIR . 'assets/emission-stickers/' . $fahrzeugsync_colour . '.svg' )
	);
}

fahrzeugsync_assert( 'no sticker, no URL', '', Fahrzeugsync_Stickers::url( 'EMISSIONSSTICKER_NONE' ) );

fahrzeugsync_section( 'Labels' );

fahrzeugsync_assert( 'green is named', 'Emission sticker green', Fahrzeugsync_Stickers::label( 'EMISSIONSSTICKER_GREEN' ) );
fahrzeugsync_assert( 'nothing to name', '', Fahrzeugsync_Stickers::label( '' ) );

fahrzeugsync_result();
