<?php

$GLOBALS['fahrzeugsync_mod_options']   = array();
$GLOBALS['fahrzeugsync_mod_meta']      = array();
$GLOBALS['fahrzeugsync_mod_posts']     = array();
$GLOBALS['fahrzeugsync_mod_get_posts'] = array();

function get_option( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['fahrzeugsync_mod_options'] ) ? $GLOBALS['fahrzeugsync_mod_options'][ $key ] : $default;
}

function update_option( $key, $value, $autoload = null ) {
	$GLOBALS['fahrzeugsync_mod_options'][ $key ] = $value;

	return true;
}

function delete_option( $key ) {
	unset( $GLOBALS['fahrzeugsync_mod_options'][ $key ] );

	return true;
}

function current_time( $type ) {
	return '2026-11-18 15:00:00';
}

function get_post_meta( $post_id, $key = '', $single = false ) {
	return isset( $GLOBALS['fahrzeugsync_mod_meta'][ $post_id ][ $key ] ) ? $GLOBALS['fahrzeugsync_mod_meta'][ $post_id ][ $key ] : '';
}

function update_post_meta( $post_id, $key, $value ) {
	$GLOBALS['fahrzeugsync_mod_meta'][ $post_id ][ $key ] = $value;

	return true;
}

function get_post_field( $field, $post_id ) {
	return isset( $GLOBALS['fahrzeugsync_mod_posts'][ $post_id ][ $field ] ) ? $GLOBALS['fahrzeugsync_mod_posts'][ $post_id ][ $field ] : '';
}

function get_the_title( $post_id = 0 ) {
	return isset( $GLOBALS['fahrzeugsync_mod_posts'][ $post_id ]['post_title'] ) ? $GLOBALS['fahrzeugsync_mod_posts'][ $post_id ]['post_title'] : '';
}

function get_posts( $args = array() ) {
	$next = array_shift( $GLOBALS['fahrzeugsync_mod_get_posts'] );

	return $next ? $next : array();
}

function home_url( $path = '' ) {
	return 'https://example.invalid' . $path;
}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- this is the fake of the wrapper.
}

function get_post_type_archive_link( $type ) {
	return 'https://example.invalid/fahrzeuge/';
}

function sanitize_text_field( $text ) {
	return trim( (string) $text );
}

function sanitize_title( $title ) {
	return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $title ) ), '-' );
}

function is_email( $email ) {
	return (bool) filter_var( $email, FILTER_VALIDATE_EMAIL );
}

require_once __DIR__ . '/bootstrap.php';

define( 'FAHRZEUGSYNC_CPT', 'fahrzeuge' );

foreach ( array( 'log', 'mail', 'settings', 'facets', 'removed', 'similar', 'leads' ) as $fahrzeugsync_class ) {
	require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-' . $fahrzeugsync_class . '.php';
}

fahrzeugsync_section( 'The log keeps the newest first, and says which lines are problems' );

Fahrzeugsync_Log::write( 'first' );
Fahrzeugsync_Log::problem( 'second' );

$fahrzeugsync_log = Fahrzeugsync_Log::entries();
fahrzeugsync_assert( 'two entries', 2, count( $fahrzeugsync_log ) );
fahrzeugsync_assert( 'newest first', 'second', $fahrzeugsync_log[0]['message'] );
fahrzeugsync_assert( 'the problem is marked as one', true, Fahrzeugsync_Log::is_problem( $fahrzeugsync_log[0] ) );
fahrzeugsync_assert( 'the other is not', false, Fahrzeugsync_Log::is_problem( $fahrzeugsync_log[1] ) );
fahrzeugsync_assert( 'a line for mails and downloads', '2026-11-18 15:00:00 second', Fahrzeugsync_Log::line( $fahrzeugsync_log[0] ) );
fahrzeugsync_assert( 'a limit returns that many', 1, count( Fahrzeugsync_Log::entries( 1 ) ) );

foreach ( range( 1, Fahrzeugsync_Log::MAX + 10 ) as $fahrzeugsync_n ) {
	Fahrzeugsync_Log::write( 'line ' . $fahrzeugsync_n );
}
fahrzeugsync_assert( 'the log keeps a fixed number of lines', Fahrzeugsync_Log::MAX, count( Fahrzeugsync_Log::entries() ) );

Fahrzeugsync_Log::clear();
fahrzeugsync_assert( 'and can be cleared', array(), Fahrzeugsync_Log::entries() );

fahrzeugsync_section( 'Every setting is read and cleaned by its type' );

$fahrzeugsync_values = Fahrzeugsync_Settings::from_request(
	array( 'username', 'password', 'seller_id', 'enquiry_recipient', 'enquiry_store', 'enquiry_enabled', 'interval', 'slug', 'unknown' ),
	array(
		'fahrzeugsync_username'          => '  dealer ',
		'fahrzeugsync_password'          => '',
		'fahrzeugsync_seller_id'         => '12 34-56',
		'fahrzeugsync_enquiry_recipient' => 'a@example.invalid, nonsense, b@example.invalid',
		'fahrzeugsync_enquiry_store'     => 'yes',
		'fahrzeugsync_interval'          => 'every second',
		'fahrzeugsync_slug'              => 'Unsere Autos',
		'fahrzeugsync_unknown'           => 'x',
	)
);

fahrzeugsync_assert( 'text is trimmed', 'dealer', $fahrzeugsync_values['username'] );
fahrzeugsync_assert( 'an empty password is left out, so the stored one stays', false, array_key_exists( 'password', $fahrzeugsync_values ) );
fahrzeugsync_assert( 'digits keep only digits', '123456', $fahrzeugsync_values['seller_id'] );
fahrzeugsync_assert( 'an address list keeps only addresses', 'a@example.invalid, b@example.invalid', $fahrzeugsync_values['enquiry_recipient'] );
fahrzeugsync_assert( 'a ticked box is yes', 'yes', $fahrzeugsync_values['enquiry_store'] );
fahrzeugsync_assert( 'a box that was not posted is no', 'no', $fahrzeugsync_values['enquiry_enabled'] );
fahrzeugsync_assert( 'a choice nobody offered falls back to the default', 'fahrzeugsync_15min', $fahrzeugsync_values['interval'] );
fahrzeugsync_assert( 'a slug is made a slug', 'unsere-autos', $fahrzeugsync_values['slug'] );
fahrzeugsync_assert( 'an unknown setting is not taken', false, array_key_exists( 'unknown', $fahrzeugsync_values ) );

fahrzeugsync_assert( 'an unset setting reads as its default', 'yes', Fahrzeugsync_Settings::get( 'similar_enabled' ) );
fahrzeugsync_assert( 'and a bool as a bool', true, Fahrzeugsync_Settings::flag( 'similar_enabled' ) );
fahrzeugsync_assert( 'an explicit fallback still wins', 'other', Fahrzeugsync_Settings::get( 'unknown', 'other' ) );

fahrzeugsync_section( 'The address of a removed vehicle' );

fahrzeugsync_assert( 'a vehicle page', 'bmw-116i-limousine', Fahrzeugsync_Removed::requested_name( '/fahrzeuge/bmw-116i-limousine/', 'fahrzeuge' ) );
fahrzeugsync_assert( 'with a query string', 'audi-a4', Fahrzeugsync_Removed::requested_name( '/fahrzeuge/audi-a4/?utm_source=x', 'fahrzeuge' ) );
fahrzeugsync_assert( 'the archive itself is not one', '', Fahrzeugsync_Removed::requested_name( '/fahrzeuge/', 'fahrzeuge' ) );
fahrzeugsync_assert( 'nor a page of it', '', Fahrzeugsync_Removed::requested_name( '/fahrzeuge/page/2/', 'fahrzeuge' ) );
fahrzeugsync_assert( 'nor anything outside the slug', '', Fahrzeugsync_Removed::requested_name( '/kontakt/audi-a4/', 'fahrzeuge' ) );
fahrzeugsync_assert( 'nor anything deeper', '', Fahrzeugsync_Removed::requested_name( '/fahrzeuge/a/b/', 'fahrzeuge' ) );

$GLOBALS['fahrzeugsync_mod_get_posts'] = array( array( 7 ) );
fahrzeugsync_assert(
	'to the overview filtered by the make while there is one',
	'https://example.invalid/fahrzeuge/?fahrzeugsync_gone=1&fahrzeugsync_make=BMW',
	Fahrzeugsync_Removed::target( 'BMW' )
);

$GLOBALS['fahrzeugsync_mod_get_posts'] = array( array() );
fahrzeugsync_assert(
	'and unfiltered when the make is gone too',
	'https://example.invalid/fahrzeuge/?fahrzeugsync_gone=1',
	Fahrzeugsync_Removed::target( 'LADA' )
);

fahrzeugsync_section( 'Similar vehicles are the closest in price' );

fahrzeugsync_assert(
	'closest first',
	array( 3, 1, 2 ),
	Fahrzeugsync_Similar::closest(
		array(
			1 => 20000,
			2 => 30000,
			3 => 21000,
		),
		21500
	)
);
fahrzeugsync_assert(
	'a vehicle without a price comes last',
	array( 2, 1 ),
	Fahrzeugsync_Similar::closest(
		array(
			1 => 0,
			2 => 50000,
		),
		21500
	)
);

fahrzeugsync_section( 'An enquiry is new until somebody answers it' );

$GLOBALS['fahrzeugsync_mod_meta'][5]  = array(
	'_fahrzeugsync_email'   => 'alex@example.invalid',
	'_fahrzeugsync_name'    => 'Alex',
	'_fahrzeugsync_vehicle' => 9,
);
$GLOBALS['fahrzeugsync_mod_posts'][5] = array( 'post_content' => "Is it still there?\nWhen can I come?" );
$GLOBALS['fahrzeugsync_mod_posts'][9] = array( 'post_title' => 'Ford Ranger' );

fahrzeugsync_assert( 'new without a status', true, Fahrzeugsync_Leads::is_new( 5 ) );
fahrzeugsync_assert( 'labelled so', 'New', Fahrzeugsync_Leads::status_label( 5 ) );

Fahrzeugsync_Leads::set_status( 5, Fahrzeugsync_Leads::ANSWERED );
fahrzeugsync_assert( 'answered once marked', false, Fahrzeugsync_Leads::is_new( 5 ) );

Fahrzeugsync_Leads::set_status( 5, 'whatever' );
fahrzeugsync_assert( 'anything else is new again', true, Fahrzeugsync_Leads::is_new( 5 ) );

$fahrzeugsync_reply = Fahrzeugsync_Leads::reply_url( 5 );
fahrzeugsync_assert_contains( 'the reply goes to the enquirer', 'mailto:alex%40example.invalid', $fahrzeugsync_reply );
fahrzeugsync_assert_contains( 'names the vehicle in the subject', rawurlencode( 'Your enquiry about Ford Ranger' ), $fahrzeugsync_reply );
fahrzeugsync_assert_contains( 'greets them by name', rawurlencode( 'Hello Alex,' ), $fahrzeugsync_reply );
fahrzeugsync_assert_contains( 'and quotes what they wrote', rawurlencode( "> Is it still there?\n> When can I come?" ), $fahrzeugsync_reply );

$GLOBALS['fahrzeugsync_mod_meta'][6] = array();
fahrzeugsync_assert( 'no address, no reply link', '', Fahrzeugsync_Leads::reply_url( 6 ) );

fahrzeugsync_result();
