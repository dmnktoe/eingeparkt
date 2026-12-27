<?php

define( 'ABSPATH', __DIR__ . '/wp-stubs/' );

$GLOBALS['fahrzeugsync_test_filters'] = array();
$GLOBALS['fahrzeugsync_test_options'] = array();
$GLOBALS['fahrzeugsync_test_palette'] = null;

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['fahrzeugsync_test_filters'][ $hook ][] = $callback;

	return true;
}

function get_option( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['fahrzeugsync_test_options'] ) ? $GLOBALS['fahrzeugsync_test_options'][ $key ] : $default;
}

function wp_get_global_settings( $path = array() ) {
	return $GLOBALS['fahrzeugsync_test_palette'];
}

function sanitize_text_field( $text ) {
	return trim( (string) $text );
}

require_once __DIR__ . '/bootstrap.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-settings.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-style.php';

/** @param array $values */
function fahrzeugsync_test_settings( array $values ) {
	$GLOBALS['fahrzeugsync_test_options']['fahrzeugsync_settings'] = $values;
}

fahrzeugsync_section( 'Nothing chosen, nothing printed' );

fahrzeugsync_test_settings( array() );
fahrzeugsync_assert( 'no properties', array(), Fahrzeugsync_Style::properties( Fahrzeugsync_Style::current() ) );
fahrzeugsync_assert( 'no CSS, so the stylesheet goes out as it is', '', Fahrzeugsync_Style::css() );
fahrzeugsync_assert( 'light by default', false, Fahrzeugsync_Style::is_dark() );
fahrzeugsync_assert( 'and no class on the body', array( 'home' ), Fahrzeugsync_Style::body_class( array( 'home' ) ) );

fahrzeugsync_section( 'The primary colour' );

$properties = Fahrzeugsync_Style::properties( array( 'style_accent' => '#c8102e' ) );
fahrzeugsync_assert( 'is the accent', '#c8102e', $properties['--fahrzeugsync-accent'] );
fahrzeugsync_assert( 'with a thinned focus ring', 'rgba(200, 16, 46, .14)', $properties['--fahrzeugsync-ring'] );
fahrzeugsync_assert( 'and white text on a dark red', '#ffffff', $properties['--fahrzeugsync-on-accent'] );

$properties = Fahrzeugsync_Style::properties( array( 'style_accent' => '#ffe600' ) );
fahrzeugsync_assert( 'a bright yellow gets dark text', '#14171c', $properties['--fahrzeugsync-on-accent'] );

$properties = Fahrzeugsync_Style::properties(
	array(
		'style_accent'    => '#ffe600',
		'style_on_accent' => '#003399',
	)
);
fahrzeugsync_assert( 'a text colour of the owner\'s own is kept', '#003399', $properties['--fahrzeugsync-on-accent'] );

$properties = Fahrzeugsync_Style::properties( array( 'style_on_accent' => '#003399' ) );
fahrzeugsync_assert( 'and works on the plugin\'s own accent too', array( '--fahrzeugsync-on-accent' => '#003399' ), $properties );

fahrzeugsync_section( 'Cards, borders, corners' );

$properties = Fahrzeugsync_Style::properties( array( 'style_surface' => '#fafafa' ) );
fahrzeugsync_assert( 'cards and fields take the surface', '#fafafa', $properties['--fahrzeugsync-surface'] );
fahrzeugsync_assert( 'chips sit a shade darker', '#efefef', $properties['--fahrzeugsync-canvas'] );

$properties = Fahrzeugsync_Style::properties( array( 'style_line' => '#d8d8d8' ) );
fahrzeugsync_assert( 'borders take the colour', '#d8d8d8', $properties['--fahrzeugsync-line'] );
fahrzeugsync_assert( 'field borders a little stronger', '#b1b1b2', $properties['--fahrzeugsync-line-strong'] );

$properties = Fahrzeugsync_Style::properties(
	array(
		'style_scheme'  => 'dark',
		'style_surface' => '#1b1e24',
		'style_line'    => '#333840',
	)
);
fahrzeugsync_assert( 'in the dark scheme chips sit a shade lighter', '#26292f', $properties['--fahrzeugsync-canvas'] );
fahrzeugsync_assert( 'and field borders are lighter, not darker', '#5c6066', $properties['--fahrzeugsync-line-strong'] );

$properties = Fahrzeugsync_Style::properties( array( 'style_radius' => 'square' ) );
fahrzeugsync_assert(
	'square is square everywhere',
	array(
		'--fahrzeugsync-radius'    => '0px',
		'--fahrzeugsync-radius-md' => '0px',
		'--fahrzeugsync-radius-sm' => '0px',
	),
	$properties
);
fahrzeugsync_assert( 'strongly rounded cards', '24px', Fahrzeugsync_Style::properties( array( 'style_radius' => 'large' ) )['--fahrzeugsync-radius'] );
fahrzeugsync_assert( 'the default corners print nothing', array(), Fahrzeugsync_Style::properties( array( 'style_radius' => 'standard' ) ) );

fahrzeugsync_section( 'A card colour that the scheme\'s text cannot be read on is pointed out' );

fahrzeugsync_assert( 'no card colour, nothing to point out', true, Fahrzeugsync_Style::readable( array( 'style_scheme' => 'dark' ) ) );
fahrzeugsync_assert( 'light cards in the light scheme are fine', true, Fahrzeugsync_Style::readable( array( 'style_surface' => '#fafaf7' ) ) );
fahrzeugsync_assert(
	'light cards in the dark scheme are not',
	false,
	Fahrzeugsync_Style::readable(
		array(
			'style_scheme'  => 'dark',
			'style_surface' => '#fafaf7',
		)
	)
);
fahrzeugsync_assert( 'dark cards in the light scheme are not either', false, Fahrzeugsync_Style::readable( array( 'style_surface' => '#1b1e24' ) ) );

fahrzeugsync_section( 'Only colours reach the CSS' );

fahrzeugsync_assert( 'a short colour is spelt out', '#aabbcc', Fahrzeugsync_Style::hex( '#ABC' ) );
fahrzeugsync_assert( 'a colour with alpha is not taken', '', Fahrzeugsync_Style::hex( '#c8102e80' ) );
fahrzeugsync_assert( 'neither is anything that could end a rule', '', Fahrzeugsync_Style::hex( '#fff;}body{display:none' ) );
fahrzeugsync_assert( 'a broken stored value prints nothing', array(), Fahrzeugsync_Style::properties( array( 'style_accent' => 'red;}' ) ) );

fahrzeugsync_section( 'What the site gets' );

fahrzeugsync_test_settings(
	array(
		'style_scheme' => 'dark',
		'style_accent' => '#ffcc00',
		'style_radius' => 'small',
	)
);
$css = Fahrzeugsync_Style::css();
fahrzeugsync_assert_contains( 'one rule on the scope', '.fahrzeugsync-scope,', $css );
fahrzeugsync_assert_contains( 'that also beats the dark set', '.fahrzeugsync-dark .fahrzeugsync-scope,.fahrzeugsync-scope.fahrzeugsync-dark{', $css );
fahrzeugsync_assert_contains( 'with the chosen accent', '--fahrzeugsync-accent:#ffcc00;', $css );
fahrzeugsync_assert_contains( 'and the corners', '--fahrzeugsync-radius-md:4px;', $css );
fahrzeugsync_assert( 'the dark scheme is a class on the body', array( 'home', 'fahrzeugsync-dark' ), Fahrzeugsync_Style::body_class( array( 'home' ) ) );

fahrzeugsync_section( 'The theme\'s colours are offered in the picker' );

fahrzeugsync_assert( 'a theme without a palette offers none', array(), Fahrzeugsync_Style::theme_palette() );

$GLOBALS['fahrzeugsync_test_palette'] = array(
	array(
		'slug'  => 'base',
		'color' => '#FFFFFF',
	),
	array(
		'slug'  => 'contrast',
		'color' => '#111',
	),
	array(
		'slug'  => 'accent',
		'color' => 'var(--wp--preset--color--accent)',
	),
	array(
		'slug'  => 'again',
		'color' => '#ffffff',
	),
);
fahrzeugsync_assert( 'plain colours, each once', array( '#ffffff', '#111111' ), Fahrzeugsync_Style::theme_palette() );

fahrzeugsync_result();
