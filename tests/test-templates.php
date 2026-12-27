<?php

$GLOBALS['fahrzeugsync_test_filters']     = array();
$GLOBALS['fahrzeugsync_test_styles']      = array();
$GLOBALS['fahrzeugsync_test_scripts']     = array();
$GLOBALS['fahrzeugsync_test_theme_files'] = array();
$GLOBALS['fahrzeugsync_test_query']       = array();
$GLOBALS['fahrzeugsync_test_options']     = array();

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['fahrzeugsync_test_filters'][ $hook ][] = $callback;

	return true;
}

function apply_filters( $hook, $value ) {
	$args = array_slice( func_get_args(), 1 );

	if ( empty( $GLOBALS['fahrzeugsync_test_filters'][ $hook ] ) ) {
		return $value;
	}

	foreach ( $GLOBALS['fahrzeugsync_test_filters'][ $hook ] as $callback ) {
		$value   = call_user_func_array( $callback, $args );
		$args[0] = $value;
	}

	return $value;
}

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	return true;
}

function locate_template( $templates ) {
	foreach ( (array) $templates as $template ) {
		if ( isset( $GLOBALS['fahrzeugsync_test_theme_files'][ $template ] ) ) {
			return $GLOBALS['fahrzeugsync_test_theme_files'][ $template ];
		}
	}

	return '';
}

function is_singular( $post_types = '' ) {
	$current = isset( $GLOBALS['fahrzeugsync_test_query']['singular'] ) ? $GLOBALS['fahrzeugsync_test_query']['singular'] : '';

	if ( '' === $current ) {
		return false;
	}

	return '' === $post_types ? true : $current === $post_types;
}

function is_post_type_archive( $post_types = '' ) {
	$current = isset( $GLOBALS['fahrzeugsync_test_query']['archive'] ) ? $GLOBALS['fahrzeugsync_test_query']['archive'] : '';

	return '' !== $current && $current === $post_types;
}

function get_post( $post = null ) {
	return isset( $GLOBALS['fahrzeugsync_test_query']['post'] ) ? $GLOBALS['fahrzeugsync_test_query']['post'] : null;
}

function has_shortcode( $content, $tag ) {
	return false !== strpos( (string) $content, '[' . $tag );
}

function has_block( $block_name, $post = null ) {
	$content = '';
	if ( $post instanceof WP_Post ) {
		$content = $post->post_content;
	} elseif ( is_string( $post ) ) {
		$content = $post;
	} elseif ( isset( $GLOBALS['fahrzeugsync_test_query']['post'] ) && $GLOBALS['fahrzeugsync_test_query']['post'] instanceof WP_Post ) {
		$content = $GLOBALS['fahrzeugsync_test_query']['post']->post_content;
	}

	return false !== strpos( (string) $content, '<!-- wp:' . $block_name );
}

function wp_style_is( $handle, $state = 'enqueued' ) {
	if ( 'registered' === $state ) {
		return isset( $GLOBALS['fahrzeugsync_test_styles'][ $handle ] );
	}

	return ! empty( $GLOBALS['fahrzeugsync_test_styles'][ $handle ]['enqueued'] );
}

function wp_register_style( $handle, $src, $deps = array(), $version = false ) {
	$GLOBALS['fahrzeugsync_test_styles'][ $handle ] = array(
		'src'      => $src,
		'version'  => $version,
		'enqueued' => false,
	);

	return true;
}

function wp_enqueue_style( $handle ) {
	if ( ! isset( $GLOBALS['fahrzeugsync_test_styles'][ $handle ] ) ) {
		return;
	}

	$GLOBALS['fahrzeugsync_test_styles'][ $handle ]['enqueued'] = true;
}

function wp_add_inline_style( $handle, $css ) {
	$GLOBALS['fahrzeugsync_test_styles'][ $handle ]['inline'] = $css;

	return true;
}

function wp_script_is( $handle, $state = 'enqueued' ) {
	if ( 'registered' === $state ) {
		return isset( $GLOBALS['fahrzeugsync_test_scripts'][ $handle ] );
	}

	return ! empty( $GLOBALS['fahrzeugsync_test_scripts'][ $handle ]['enqueued'] );
}

function wp_register_script( $handle, $src, $deps = array(), $version = false, $in_footer = false ) {
	$GLOBALS['fahrzeugsync_test_scripts'][ $handle ] = array(
		'src'      => $src,
		'version'  => $version,
		'footer'   => $in_footer,
		'enqueued' => false,
	);

	return true;
}

function wp_enqueue_script( $handle ) {
	if ( ! isset( $GLOBALS['fahrzeugsync_test_scripts'][ $handle ] ) ) {
		return;
	}

	$GLOBALS['fahrzeugsync_test_scripts'][ $handle ]['enqueued'] = true;
}

class WP_Post {
	public $post_content = '';

	public function __construct( $content = '' ) {
		$this->post_content = $content;
	}
}

require_once __DIR__ . '/bootstrap.php';

define( 'FAHRZEUGSYNC_DIR', dirname( __DIR__ ) . '/' );
define( 'FAHRZEUGSYNC_URL', 'https://example.invalid/wp-content/plugins/fahrzeugsync/' );
define( 'FAHRZEUGSYNC_VERSION', '0.0.0-test' );
define( 'FAHRZEUGSYNC_CPT', 'fahrzeuge' );

require_once __DIR__ . '/../includes/class-fahrzeugsync-settings.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-style.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-templates.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-blocks.php';

function fahrzeugsync_test_reset() {
	$GLOBALS['fahrzeugsync_test_styles']      = array();
	$GLOBALS['fahrzeugsync_test_scripts']     = array();
	$GLOBALS['fahrzeugsync_test_theme_files'] = array();
	$GLOBALS['fahrzeugsync_test_query']       = array();
	$GLOBALS['fahrzeugsync_test_filters']     = array();
	$GLOBALS['fahrzeugsync_test_options']     = array();
}

fahrzeugsync_section( 'Template resolution: the theme wins, the plugin fills in' );

fahrzeugsync_test_reset();
fahrzeugsync_assert(
	'no override: the bundled template',
	FAHRZEUGSYNC_DIR . 'templates/vehicle-list.php',
	Fahrzeugsync_Templates::locate( 'vehicle-list.php' )
);

$GLOBALS['fahrzeugsync_test_theme_files']['vehicle-list.php'] = '/theme/vehicle-list.php';
fahrzeugsync_assert(
	'theme root beats the plugin',
	'/theme/vehicle-list.php',
	Fahrzeugsync_Templates::locate( 'vehicle-list.php' )
);

$GLOBALS['fahrzeugsync_test_theme_files']['fahrzeugsync/vehicle-list.php'] = '/theme/fahrzeugsync/vehicle-list.php';
fahrzeugsync_assert(
	'the subdirectory beats the theme root',
	'/theme/fahrzeugsync/vehicle-list.php',
	Fahrzeugsync_Templates::locate( 'vehicle-list.php' )
);

fahrzeugsync_test_reset();
fahrzeugsync_assert(
	'the card is a template of its own',
	FAHRZEUGSYNC_DIR . 'templates/parts/vehicle-card.php',
	Fahrzeugsync_Templates::locate( 'parts/vehicle-card.php' )
);

fahrzeugsync_assert( 'nothing anywhere stays empty', '', Fahrzeugsync_Templates::locate( 'does-not-exist.php' ) );

fahrzeugsync_section( 'Icons' );

fahrzeugsync_assert_contains( 'a known icon is an svg', '<svg class="fahrzeugsync-icon fahrzeugsync-icon--mileage"', Fahrzeugsync_Templates::icon( 'mileage' ) );
fahrzeugsync_assert_contains( 'hidden from screen readers', 'aria-hidden="true"', Fahrzeugsync_Templates::icon( 'fuel' ) );
fahrzeugsync_assert( 'an unknown one is nothing', '', Fahrzeugsync_Templates::icon( 'does-not-exist' ) );

foreach ( array( 'Car', 'Motorbike', 'Motorhome', 'VanUpTo7500', 'TruckOver7500', 'Trailer', 'SemiTrailer', 'SemiTrailerTruck', 'Bus', 'AgriculturalVehicle', 'ConstructionMachine', 'ForkLiftTruck' ) as $fahrzeugsync_class ) {
	fahrzeugsync_assert_contains( 'vehicle class ' . $fahrzeugsync_class . ' has an icon', '<svg class="fahrzeugsync-icon fahrzeugsync-icon--vehicle"', Fahrzeugsync_Templates::vehicle_icon( $fahrzeugsync_class ) );
}
fahrzeugsync_assert_contains( 'a vehicle icon is hidden from screen readers', 'aria-hidden="true"', Fahrzeugsync_Templates::vehicle_icon( 'Car' ) );
fahrzeugsync_assert( 'an unknown vehicle class has none', '', Fahrzeugsync_Templates::vehicle_icon( 'Spaceship' ) );
foreach ( array( 'Limousine', 'EstateCar', 'Cabrio', 'OffRoad', 'SmallCar', 'SportsCar', 'Van', 'OtherCar' ) as $fahrzeugsync_body ) {
	fahrzeugsync_assert_contains( 'car body type ' . $fahrzeugsync_body . ' has an icon', '<svg class="fahrzeugsync-icon fahrzeugsync-icon--vehicle"', Fahrzeugsync_Templates::vehicle_icon( $fahrzeugsync_body ) );
}
fahrzeugsync_assert( 'a saloon looks like a car', Fahrzeugsync_Templates::vehicle_icon( 'Car' ), Fahrzeugsync_Templates::vehicle_icon( 'Limousine' ) );
fahrzeugsync_assert( 'a body type mobile.de lists by the dozen has none', '', Fahrzeugsync_Templates::vehicle_icon( 'CaterpillarDigger' ) );
fahrzeugsync_assert( 'and neither has an empty one', '', Fahrzeugsync_Templates::vehicle_icon( '' ) );
fahrzeugsync_assert_contains( 'the filter sheet closes with an icon', '<svg class="fahrzeugsync-icon fahrzeugsync-icon--close"', Fahrzeugsync_Templates::icon( 'close' ) );

add_filter(
	'fahrzeugsync_template',
	function ( $found, $file ) {
		return 'parts/vehicle-card.php' === $file ? '/elsewhere/card.php' : $found;
	}
);
fahrzeugsync_assert( 'the filter has the last word', '/elsewhere/card.php', Fahrzeugsync_Templates::locate( 'parts/vehicle-card.php' ) );

fahrzeugsync_section( 'The stylesheet follows the templates, not the post type' );

fahrzeugsync_test_reset();
$GLOBALS['fahrzeugsync_test_query']['singular'] = FAHRZEUGSYNC_CPT;
fahrzeugsync_assert( 'a vehicle page needs it', true, Fahrzeugsync_Templates::styles_needed() );

fahrzeugsync_test_reset();
$GLOBALS['fahrzeugsync_test_query']['archive'] = FAHRZEUGSYNC_CPT;
fahrzeugsync_assert( 'the vehicle archive needs it', true, Fahrzeugsync_Templates::styles_needed() );

fahrzeugsync_test_reset();
$GLOBALS['fahrzeugsync_test_query']['singular'] = 'page';
$GLOBALS['fahrzeugsync_test_query']['post']     = new WP_Post( 'Our offers: [vehicles posts_per_page="6"]' );
fahrzeugsync_assert( 'a page with the shortcode needs it', true, Fahrzeugsync_Templates::styles_needed() );

$GLOBALS['fahrzeugsync_test_query']['post'] = new WP_Post( 'A page about opening hours.' );
fahrzeugsync_assert( 'a page without it does not', false, Fahrzeugsync_Templates::styles_needed() );

$GLOBALS['fahrzeugsync_test_query']['post'] = new WP_Post( '<!-- wp:fahrzeugsync/vehicles {"postsPerPage":6} /-->' );
fahrzeugsync_assert( 'a page with the vehicles block needs it', true, Fahrzeugsync_Templates::styles_needed() );

fahrzeugsync_test_reset();
fahrzeugsync_assert( 'the front page does not', false, Fahrzeugsync_Templates::styles_needed() );

fahrzeugsync_section( 'Enqueueing' );

fahrzeugsync_test_reset();
Fahrzeugsync_Templates::maybe_enqueue( true );
fahrzeugsync_assert( 'registers on demand', true, wp_style_is( 'fahrzeugsync', 'registered' ) );
fahrzeugsync_assert( 'and enqueues', true, wp_style_is( 'fahrzeugsync', 'enqueued' ) );
fahrzeugsync_assert_contains( 'points at the bundled file', 'assets/fahrzeugsync.css', $GLOBALS['fahrzeugsync_test_styles']['fahrzeugsync']['src'] );
fahrzeugsync_assert( 'carries the plugin version', FAHRZEUGSYNC_VERSION, $GLOBALS['fahrzeugsync_test_styles']['fahrzeugsync']['version'] );

$fahrzeugsync_filter_bar = file_get_contents( dirname( __DIR__ ) . '/templates/parts/filter-bar.php' );
fahrzeugsync_assert(
	'no select sits inside a label, or a theme\'s select2 opens twice',
	0,
	preg_match( '/<label\b(?:(?!<\/label>).)*<select/s', $fahrzeugsync_filter_bar )
);

foreach ( array( 'archive-fahrzeuge.php', 'vehicle-list.php' ) as $fahrzeugsync_list_template ) {
	fahrzeugsync_assert(
		$fahrzeugsync_list_template . ' marks its results once, so filters and pages swap them without a reload',
		1,
		substr_count( file_get_contents( dirname( __DIR__ ) . '/templates/' . $fahrzeugsync_list_template ), 'data-fahrzeugsync-swap="results"' )
	);
}
fahrzeugsync_assert_contains(
	'the vehicle count of the overview is swapped and announced along with them',
	'data-fahrzeugsync-swap="lead" aria-live="polite"',
	file_get_contents( dirname( __DIR__ ) . '/templates/archive-fahrzeuge.php' )
);

fahrzeugsync_assert( 'nothing set on the design tab: the stylesheet goes out as it is', false, isset( $GLOBALS['fahrzeugsync_test_styles']['fahrzeugsync']['inline'] ) );

fahrzeugsync_test_reset();
$GLOBALS['fahrzeugsync_test_options']['fahrzeugsync_settings'] = array( 'style_accent' => '#c8102e' );
Fahrzeugsync_Templates::maybe_enqueue( true );
fahrzeugsync_assert_contains( 'the design tab\'s colours follow the stylesheet', '--fahrzeugsync-accent:#c8102e;', $GLOBALS['fahrzeugsync_test_styles']['fahrzeugsync']['inline'] );

fahrzeugsync_test_reset();
Fahrzeugsync_Templates::maybe_enqueue( false );
fahrzeugsync_assert( 'not wanted, not enqueued', false, wp_style_is( 'fahrzeugsync', 'enqueued' ) );

fahrzeugsync_test_reset();
add_filter( 'fahrzeugsync_enqueue_styles', 'fahrzeugsync_test_return_false' );
Fahrzeugsync_Templates::maybe_enqueue( true );
fahrzeugsync_assert( 'the filter switches it off', false, wp_style_is( 'fahrzeugsync', 'enqueued' ) );

function fahrzeugsync_test_return_false( $value ) {
	return false;
}

fahrzeugsync_section( 'Price signals on a card' );

require_once __DIR__ . '/../includes/class-fahrzeugsync-str.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-num.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-date.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-settings.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-logos.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-energy.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-vehicle.php';

$GLOBALS['fahrzeugsync_test_meta']    = array();
$GLOBALS['fahrzeugsync_test_options'] = array();

function get_the_ID() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- stands in for the WordPress function of that name.
	return 7;
}

function get_post_meta( $post_id, $key = '', $single = false ) {
	return $GLOBALS['fahrzeugsync_test_meta'];
}

function get_option( $key, $default = false ) {
	return isset( $GLOBALS['fahrzeugsync_test_options'][ $key ] ) ? $GLOBALS['fahrzeugsync_test_options'][ $key ] : $default;
}

function current_time( $type ) {
	return '2026-07-30';
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_url( $url ) {
	return (string) $url;
}

function has_post_thumbnail( $post = null ) {
	return false;
}

function the_permalink() {
	echo 'https://example.invalid/vehicles/one/';
}

function the_title() {
	echo 'Test vehicle';
}

/**
 * @param array $meta
 * @return string
 */
function fahrzeugsync_test_card( array $meta ) {
	$GLOBALS['fahrzeugsync_test_meta'] = array();
	foreach ( $meta as $key => $value ) {
		$GLOBALS['fahrzeugsync_test_meta'][ $key ] = array( $value );
	}

	ob_start();
	Fahrzeugsync_Templates::render( 'parts/vehicle-card.php' );

	return (string) ob_get_clean();
}

fahrzeugsync_test_reset();
$fahrzeugsync_signals = array(
	'price'             => '46,000',
	'price_reference'   => '50,000',
	'price_reduced'     => '2026-07-20',
	'creationDate'      => '2026-07-27',
	'priceRating_key'   => 'GOOD_PRICE',
	'priceRating_badge' => 'Good price',
);
$fahrzeugsync_card    = fahrzeugsync_test_card( $fahrzeugsync_signals );

fahrzeugsync_assert_contains( 'the reduction as a badge', 'fahrzeugsync-badge--reduced', $fahrzeugsync_card );
fahrzeugsync_assert_contains( 'the arrival as a badge', 'fahrzeugsync-badge--new', $fahrzeugsync_card );
fahrzeugsync_assert_contains( 'the previous price struck through', '<s class="fahrzeugsync-price__was">', $fahrzeugsync_card );
fahrzeugsync_assert_contains( 'with its amount', '50,000 €', $fahrzeugsync_card );
fahrzeugsync_assert_contains( 'the current price marked as reduced', 'fahrzeugsync-card__amount fahrzeugsync-price--reduced', $fahrzeugsync_card );
fahrzeugsync_assert_contains( 'the rating with its level', 'fahrzeugsync-rating fahrzeugsync-rating--good-price', $fahrzeugsync_card );
fahrzeugsync_assert_contains( 'and its label', 'Good price', $fahrzeugsync_card );

$fahrzeugsync_card = fahrzeugsync_test_card( array( 'price' => '46,000' ) );
fahrzeugsync_assert( 'a vehicle without signals shows none', 0, preg_match( '/fahrzeugsync-badge--|fahrzeugsync-price__was|fahrzeugsync-price--reduced|fahrzeugsync-rating/', $fahrzeugsync_card ) );
fahrzeugsync_assert_contains( 'but its price', '46,000 €', $fahrzeugsync_card );

$GLOBALS['fahrzeugsync_test_options'][ Fahrzeugsync_Settings::OPTION ] = array(
	'price_rating'  => 'no',
	'price_reduced' => 'no',
	'new_badge'     => 'no',
);
$fahrzeugsync_card = fahrzeugsync_test_card( $fahrzeugsync_signals );
fahrzeugsync_assert( 'switched off, the same vehicle shows none either', 0, preg_match( '/fahrzeugsync-badge--|fahrzeugsync-price__was|fahrzeugsync-price--reduced|fahrzeugsync-rating/', $fahrzeugsync_card ) );
$GLOBALS['fahrzeugsync_test_options'] = array();

fahrzeugsync_section( 'The rating part on its own' );

fahrzeugsync_test_card( $fahrzeugsync_signals );
ob_start();
Fahrzeugsync_Templates::render( 'parts/price-rating.php', array( 'vehicle' => new Fahrzeugsync_Vehicle( 7 ) ) );
$fahrzeugsync_rating = (string) ob_get_clean();
fahrzeugsync_assert_contains( 'renders the vehicle it is given', 'fahrzeugsync-rating--good-price', $fahrzeugsync_rating );
fahrzeugsync_assert( 'a meter of five steps', 5, substr_count( $fahrzeugsync_rating, '<i></i>' ) );

fahrzeugsync_test_card( array( 'price' => '46,000' ) );
ob_start();
Fahrzeugsync_Templates::render( 'parts/price-rating.php', array( 'vehicle' => new Fahrzeugsync_Vehicle( 7 ) ) );
fahrzeugsync_assert( 'and nothing without a rating', '', trim( (string) ob_get_clean() ) );

fahrzeugsync_section( 'A theme adds its own badge' );

add_filter(
	'fahrzeugsync_vehicle_signals',
	function ( $signals ) {
		$signals[] = array(
			'label' => 'Top deal',
			'type'  => 'deal',
		);
		$signals[] = array( 'label' => 'No type' );
		$signals[] = 'not a badge';

		return $signals;
	}
);
$fahrzeugsync_card = fahrzeugsync_test_card( array( 'price' => '46,000' ) );
fahrzeugsync_assert_contains( 'a complete badge is shown', 'fahrzeugsync-badge--deal', $fahrzeugsync_card );
fahrzeugsync_assert( 'an incomplete one is left out', false, strpos( $fahrzeugsync_card, 'No type' ) );

fahrzeugsync_result();
