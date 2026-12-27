<?php

require_once __DIR__ . '/bootstrap.php';

define( 'FAHRZEUGSYNC_CPT', 'fahrzeuge' );

$GLOBALS['fahrzeugsync_test_options'] = array();
$GLOBALS['fahrzeugsync_test_meta']    = array();

function is_email( $email ) {
	return (bool) filter_var( (string) $email, FILTER_VALIDATE_EMAIL );
}

function get_option( $key, $default = false ) {
	return isset( $GLOBALS['fahrzeugsync_test_options'][ $key ] ) ? $GLOBALS['fahrzeugsync_test_options'][ $key ] : $default;
}

function update_option( $key, $value, $autoload = null ) {
	$GLOBALS['fahrzeugsync_test_options'][ $key ] = $value;

	return true;
}

function delete_option( $key ) {
	unset( $GLOBALS['fahrzeugsync_test_options'][ $key ] );

	return true;
}

function get_post_type( $post_id = 0 ) {
	return ( 42 === (int) $post_id ) ? FAHRZEUGSYNC_CPT : 'post';
}

function get_the_title( $post_id = 0 ) {
	return 'Land Rover Defender 110';
}

function get_permalink( $post_id = 0 ) {
	return 'https://example.invalid/vehicles/defender/';
}

function get_post_meta( $post_id, $key = '', $single = false ) {
	return isset( $GLOBALS['fahrzeugsync_test_meta'] ) ? $GLOBALS['fahrzeugsync_test_meta'] : array();
}

function get_posts( $args = array() ) {
	return array();
}

require_once __DIR__ . '/../includes/class-fahrzeugsync-str.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-num.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-date.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-mail.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-leads.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-lead-form.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-lead-mail.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-requirements.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-vehicle.php';
require_once __DIR__ . '/../includes/integrations/class-fahrzeugsync-cf7.php';
require_once __DIR__ . '/../includes/integrations/class-fahrzeugsync-smtp.php';
require_once __DIR__ . '/../includes/integrations/class-fahrzeugsync-facetwp.php';

fahrzeugsync_section( 'A mail tag names a property, or is not ours' );

fahrzeugsync_assert( 'a known property', 'price', Fahrzeugsync_Cf7::property( '_fahrzeugsync_vehicle_price' ) );
fahrzeugsync_assert( 'the listing number', 'listing', Fahrzeugsync_Cf7::property( '_fahrzeugsync_vehicle_listing' ) );
fahrzeugsync_assert( 'one we do not have', '', Fahrzeugsync_Cf7::property( '_fahrzeugsync_vehicle_colour' ) );
fahrzeugsync_assert( 'somebody else\'s tag', '', Fahrzeugsync_Cf7::property( 'your-name' ) );
fahrzeugsync_assert( 'the prefix on its own', '', Fahrzeugsync_Cf7::property( '_fahrzeugsync_vehicle_' ) );

fahrzeugsync_section( 'The vehicle a form is looking at' );

$empty = Fahrzeugsync_Cf7::context( 0 );

fahrzeugsync_assert( 'every property is there', array_keys( Fahrzeugsync_Cf7::properties() ), array_keys( $empty ) );
fahrzeugsync_assert( 'and every one is empty', array(), array_filter( $empty ) );
fahrzeugsync_assert( 'a post that is not a vehicle stays empty', array(), array_filter( Fahrzeugsync_Cf7::context( 7 ) ) );

$GLOBALS['fahrzeugsync_test_meta'] = array(
	'vehicleListingID' => array( '427312402' ),
	'price'            => array( '42.999' ),
	'currency'         => array( 'EUR' ),
	'make'             => array( 'Land Rover' ),
	'model'            => array( 'Defender' ),
	'mileage'          => array( '129.000' ),
	'fuel'             => array( 'Diesel' ),
	'seller_email'     => array( 'verkauf@example.invalid' ),
);

$context = Fahrzeugsync_Cf7::context( 42 );

fahrzeugsync_assert( 'the title', 'Land Rover Defender 110', Fahrzeugsync_Cf7::value( 'title', $context ) );
fahrzeugsync_assert( 'the address', 'https://example.invalid/vehicles/defender/', Fahrzeugsync_Cf7::value( 'url', $context ) );
fahrzeugsync_assert( 'the post ID', '42', Fahrzeugsync_Cf7::value( 'id', $context ) );
fahrzeugsync_assert( 'the listing number', '427312402', Fahrzeugsync_Cf7::value( 'listing', $context ) );
fahrzeugsync_assert( 'the price, as it is printed', '42.999 €', Fahrzeugsync_Cf7::value( 'price', $context ) );
fahrzeugsync_assert( 'the make', 'Land Rover', Fahrzeugsync_Cf7::value( 'make', $context ) );
fahrzeugsync_assert( 'the seller address', 'verkauf@example.invalid', Fahrzeugsync_Cf7::value( 'seller_email', $context ) );
fahrzeugsync_assert( 'what the feed does not carry', '', Fahrzeugsync_Cf7::value( 'gearbox', $context ) );
fahrzeugsync_assert( 'a property nobody asked for', '', Fahrzeugsync_Cf7::value( 'nonsense', $context ) );

fahrzeugsync_section( 'Reading a submission that was built without us' );

$posted = Fahrzeugsync_Cf7::fields(
	array(
		'your-name'    => 'Alex Beispiel',
		'your-email'   => 'alex@example.invalid',
		'your-phone'   => '+49 30 1234567',
		'your-message' => "Is the car still available?\nWhen could I come by?",
		'_wpcf7'       => 91,
		'_wpcf7_unit'  => 'wpcf7-f91-p42',
	)
);

fahrzeugsync_assert( 'the name', 'Alex Beispiel', $posted['name'] );
fahrzeugsync_assert( 'the address', 'alex@example.invalid', $posted['email'] );
fahrzeugsync_assert( 'the phone number', '+49 30 1234567', $posted['phone'] );
fahrzeugsync_assert( 'the message keeps its lines', "Is the car still available?\nWhen could I come by?", $posted['message'] );

$named = Fahrzeugsync_Cf7::fields(
	array(
		'ihr-name'       => 'Chris Beispiel',
		'ihre-email'     => 'chris@example.invalid',
		'telefon'        => '030 7654321',
		'ihre-nachricht' => 'A question about the Defender.',
	)
);

fahrzeugsync_assert( 'a form in another language', 'Chris Beispiel', $named['name'] );
fahrzeugsync_assert( 'its address', 'chris@example.invalid', $named['email'] );
fahrzeugsync_assert( 'its phone number', '030 7654321', $named['phone'] );
fahrzeugsync_assert( 'its message, found by substring', 'A question about the Defender.', $named['message'] );

$odd = Fahrzeugsync_Cf7::fields(
	array(
		'wie-heissen-sie' => 'Kim Beispiel',
		'kontaktadresse'  => 'kim@example.invalid',
		'anliegen'        => 'Please call me back.',
	)
);

fahrzeugsync_assert( 'an address is recognised wherever it sits', 'kim@example.invalid', $odd['email'] );
fahrzeugsync_assert( 'nothing is invented for the name', '', $odd['name'] );

$lists = Fahrzeugsync_Cf7::fields(
	array(
		'your-name'    => array( 'Alex', 'Beispiel' ),
		'your-email'   => 'alex@example.invalid',
		'your-message' => 'Hello',
	)
);

fahrzeugsync_assert( 'a field that posts a list', 'Alex, Beispiel', $lists['name'] );

$empty_form = Fahrzeugsync_Cf7::fields( array( '_wpcf7' => 91 ) );

fahrzeugsync_assert( 'internals are not fields', '', $empty_form['name'] . $empty_form['email'] . $empty_form['message'] );

$long = Fahrzeugsync_Cf7::fields(
	array(
		'your-name'    => str_repeat( 'a', 400 ),
		'your-message' => str_repeat( 'b', 9000 ),
	)
);

fahrzeugsync_assert( 'a name is cut to what a name can be', Fahrzeugsync_Lead_Form::MAX_FIELD, Fahrzeugsync_Str::length( $long['name'] ) );
fahrzeugsync_assert( 'a message too', Fahrzeugsync_Lead_Form::MAX_MESSAGE, Fahrzeugsync_Str::length( $long['message'] ) );

fahrzeugsync_section( 'How mail leaves this site' );

fahrzeugsync_assert( 'nothing installed', 'PHP mail()', Fahrzeugsync_Smtp::describe( array(), '' ) );
fahrzeugsync_assert( 'nothing installed is not sound', false, Fahrzeugsync_Smtp::is_authenticated( array(), '' ) );

$plugin = array(
	'key'     => 'wp-mail-smtp',
	'name'    => 'WP Mail SMTP',
	'version' => '4.1.0',
);

fahrzeugsync_assert( 'a plugin sending through SMTP', 'WP Mail SMTP 4.1.0, sending through smtp', Fahrzeugsync_Smtp::describe( $plugin, 'smtp' ) );
fahrzeugsync_assert( 'and that is sound', true, Fahrzeugsync_Smtp::is_authenticated( $plugin, 'smtp' ) );

fahrzeugsync_assert( 'a plugin left on PHP mail()', 'WP Mail SMTP 4.1.0, still set to PHP mail()', Fahrzeugsync_Smtp::describe( $plugin, 'mail' ) );
fahrzeugsync_assert( 'which is not sound', false, Fahrzeugsync_Smtp::is_authenticated( $plugin, 'mail' ) );

fahrzeugsync_assert( 'a plugin we cannot read', 'WP Mail SMTP 4.1.0', Fahrzeugsync_Smtp::describe( $plugin, '' ) );
fahrzeugsync_assert( 'and is not going to complain about', true, Fahrzeugsync_Smtp::is_authenticated( $plugin, '' ) );

$GLOBALS['fahrzeugsync_test_options']['wp_mail_smtp'] = array( 'mail' => array( 'mailer' => 'gmail' ) );

fahrzeugsync_assert( 'the transport is read from the plugin', 'gmail', Fahrzeugsync_Smtp::transport( 'wp-mail-smtp' ) );
fahrzeugsync_assert( 'a plugin that keeps it elsewhere', '', Fahrzeugsync_Smtp::transport( 'mailgun' ) );

fahrzeugsync_assert( 'nothing is detected on a bare site', array(), Fahrzeugsync_Smtp::detect() );

define( 'WPMS_PLUGIN_VER', '4.1.0' );

fahrzeugsync_assert(
	'a plugin is recognised by its constant',
	array(
		'key'     => 'wp-mail-smtp',
		'name'    => 'WP Mail SMTP',
		'version' => '4.1.0',
	),
	Fahrzeugsync_Smtp::detect()
);

fahrzeugsync_section( 'A delivery failure is kept until one succeeds' );

fahrzeugsync_assert( 'nothing on record', array(), Fahrzeugsync_Smtp::failure() );

Fahrzeugsync_Smtp::record( new WP_Error( 'wp_mail_failed', "SMTP connect() failed.\nCheck the host." ) );

$failure = Fahrzeugsync_Smtp::failure();

fahrzeugsync_assert( 'the message is kept, on one line', 'SMTP connect() failed. Check the host.', $failure['message'] );
fahrzeugsync_assert( 'with the time it happened', true, $failure['time'] > 0 );

Fahrzeugsync_Smtp::record( 'not an error at all' );

fahrzeugsync_assert( 'anything that is not an error is ignored', 'SMTP connect() failed. Check the host.', Fahrzeugsync_Smtp::failure()['message'] );

Fahrzeugsync_Smtp::clear();

fahrzeugsync_assert( 'a mail that goes out clears it', array(), Fahrzeugsync_Smtp::failure() );

fahrzeugsync_section( 'Every check the System tab renders has a shape' );

$rows     = Fahrzeugsync_Smtp::checks();
$statuses = array( Fahrzeugsync_Requirements::OK, Fahrzeugsync_Requirements::WARN, Fahrzeugsync_Requirements::FAIL );
$complete = true;

foreach ( $rows as $row ) {
	foreach ( array( 'key', 'group', 'label', 'value', 'status', 'hint' ) as $field ) {
		if ( ! isset( $row[ $field ] ) ) {
			$complete = false;
		}
	}
	if ( ! in_array( $row['status'], $statuses, true ) ) {
		$complete = false;
	}
}

fahrzeugsync_assert( 'there is at least the delivery row', true, count( $rows ) >= 1 );
fahrzeugsync_assert( 'and it is complete', true, $complete );

fahrzeugsync_section( 'FacetWP reads the same meta keys' );

$definitions = array(
	'q'     => array(
		'type'  => 'search',
		'label' => 'Search',
	),
	'make'  => array(
		'type'  => 'select',
		'label' => 'Make',
		'meta'  => 'make',
	),
	'price' => array(
		'type'  => 'range',
		'label' => 'Price',
		'meta'  => 'price_raw',
	),
);

$choices = Fahrzeugsync_Facetwp::choices( $definitions, array( 'owners' => 'Previous owners' ) );

fahrzeugsync_assert( 'the search box is no source', false, isset( $choices['cf/'] ) );
fahrzeugsync_assert( 'a select is', 'Make', $choices['cf/make'] );
fahrzeugsync_assert( 'a range is', 'Price', $choices['cf/price_raw'] );
fahrzeugsync_assert( 'and a field with no component of its own', 'Previous owners', $choices['cf/owners'] );
fahrzeugsync_assert( 'three of them', 3, count( $choices ) );

$sorts = Fahrzeugsync_Facetwp::sorts(
	array(
		'newest'    => array(
			'label' => 'Newest first',
			'meta'  => '',
			'order' => 'DESC',
			'type'  => '',
		),
		'price-asc' => array(
			'label' => 'Price, lowest first',
			'meta'  => 'price_raw',
			'order' => 'ASC',
			'type'  => 'NUMERIC',
		),
	)
);

fahrzeugsync_assert( 'the key is prefixed and safe to use', true, isset( $sorts['fahrzeugsync_price_asc'] ) );
fahrzeugsync_assert( 'a numeric sort orders numerically', 'meta_value_num', $sorts['fahrzeugsync_price_asc']['query_args']['orderby'] );
fahrzeugsync_assert( 'on the right key', 'price_raw', $sorts['fahrzeugsync_price_asc']['query_args']['meta_key'] );
fahrzeugsync_assert( 'in the right direction', 'ASC', $sorts['fahrzeugsync_price_asc']['query_args']['order'] );
fahrzeugsync_assert( 'a sort without a meta key uses the date', 'date', $sorts['fahrzeugsync_newest']['query_args']['orderby'] );
fahrzeugsync_assert( 'and keeps its label', 'Newest first', $sorts['fahrzeugsync_newest']['label'] );

fahrzeugsync_result();
