<?php

require_once __DIR__ . '/bootstrap.php';

define( 'FAHRZEUGSYNC_CPT', 'fahrzeuge' );

function is_email( $email ) {
	return (bool) filter_var( (string) $email, FILTER_VALIDATE_EMAIL );
}

function add_shortcode_stub() {
}

require_once __DIR__ . '/../includes/class-fahrzeugsync-str.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-num.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-date.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-mail.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-leads.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-lead-form.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-lead-mail.php';

/**
 * @param array $overrides
 * @return array
 */
function fahrzeugsync_lead_data( array $overrides = array() ) {
	return array_merge(
		array(
			'name'    => 'Alex Beispiel',
			'email'   => 'alex@example.invalid',
			'phone'   => '+49 30 1234567',
			'message' => 'When could I come and see the car?',
			'consent' => '1',
		),
		$overrides
	);
}

fahrzeugsync_section( 'What a submission has to carry' );

fahrzeugsync_assert( 'a complete one passes', array(), Fahrzeugsync_Lead_Form::validate( fahrzeugsync_lead_data() ) );

fahrzeugsync_assert(
	'a name is required',
	true,
	isset( Fahrzeugsync_Lead_Form::validate( fahrzeugsync_lead_data( array( 'name' => '   ' ) ) )['name'] )
);
fahrzeugsync_assert(
	'an address is required',
	true,
	isset( Fahrzeugsync_Lead_Form::validate( fahrzeugsync_lead_data( array( 'email' => '' ) ) )['email'] )
);
fahrzeugsync_assert(
	'and it has to look like one',
	true,
	isset( Fahrzeugsync_Lead_Form::validate( fahrzeugsync_lead_data( array( 'email' => 'alex at example' ) ) )['email'] )
);
fahrzeugsync_assert(
	'a message is required',
	true,
	isset( Fahrzeugsync_Lead_Form::validate( fahrzeugsync_lead_data( array( 'message' => '' ) ) )['message'] )
);
fahrzeugsync_assert(
	'a message of two characters is not a message',
	true,
	isset( Fahrzeugsync_Lead_Form::validate( fahrzeugsync_lead_data( array( 'message' => 'hi' ) ) )['message'] )
);
fahrzeugsync_assert(
	'nor is one of six thousand',
	true,
	isset( Fahrzeugsync_Lead_Form::validate( fahrzeugsync_lead_data( array( 'message' => str_repeat( 'a', 6000 ) ) ) )['message'] )
);

fahrzeugsync_assert(
	'a phone number is optional',
	array(),
	Fahrzeugsync_Lead_Form::validate( fahrzeugsync_lead_data( array( 'phone' => '' ) ) )
);
fahrzeugsync_assert(
	'but prose in that field is not a number',
	true,
	isset( Fahrzeugsync_Lead_Form::validate( fahrzeugsync_lead_data( array( 'phone' => 'call me' ) ) )['phone'] )
);
fahrzeugsync_assert(
	'the usual punctuation is fine',
	array(),
	Fahrzeugsync_Lead_Form::validate( fahrzeugsync_lead_data( array( 'phone' => '030 / 123-45 (67)' ) ) )
);

fahrzeugsync_section( 'Consent, when the site asks for it' );

fahrzeugsync_assert(
	'unticked is refused',
	true,
	isset( Fahrzeugsync_Lead_Form::validate( fahrzeugsync_lead_data( array( 'consent' => '' ) ), true )['consent'] )
);
fahrzeugsync_assert(
	'ticked is accepted',
	array(),
	Fahrzeugsync_Lead_Form::validate( fahrzeugsync_lead_data(), true )
);
fahrzeugsync_assert(
	'and nothing is asked when no notice is configured',
	array(),
	Fahrzeugsync_Lead_Form::validate( fahrzeugsync_lead_data( array( 'consent' => '' ) ), false )
);

fahrzeugsync_section( 'The checks a person never notices' );

$now = 1786000000;

fahrzeugsync_assert(
	'a filled honeypot is a robot',
	true,
	Fahrzeugsync_Lead_Form::is_spam(
		array(
			'website' => 'https://example.invalid',
			'opened'  => $now - 60,
		),
		$now
	)
);

fahrzeugsync_assert(
	'a form submitted within a second is a robot',
	true,
	Fahrzeugsync_Lead_Form::is_spam(
		array(
			'website' => '',
			'opened'  => $now - 1,
		),
		$now
	)
);

fahrzeugsync_assert(
	'a form filled in for a minute is a person',
	false,
	Fahrzeugsync_Lead_Form::is_spam(
		array(
			'website' => '',
			'opened'  => $now - 60,
		),
		$now
	)
);

fahrzeugsync_assert(
	'a missing timestamp is refused rather than trusted',
	true,
	Fahrzeugsync_Lead_Form::is_spam( array( 'website' => '' ), $now )
);

fahrzeugsync_assert(
	'so is one from the future',
	true,
	Fahrzeugsync_Lead_Form::is_spam(
		array(
			'website' => '',
			'opened'  => $now + 600,
		),
		$now
	)
);

fahrzeugsync_section( 'How often one visitor may send' );

fahrzeugsync_assert( 'the first is fine', false, Fahrzeugsync_Lead_Form::over_limit( 0 ) );
fahrzeugsync_assert( 'the fifth is still fine', false, Fahrzeugsync_Lead_Form::over_limit( 4 ) );
fahrzeugsync_assert( 'the sixth is not', true, Fahrzeugsync_Lead_Form::over_limit( 5 ) );

fahrzeugsync_section( 'The e-mail that goes out' );

$vehicle = array(
	'title' => 'Audi A4 Avant',
	'url'   => 'https://example.invalid/vehicles/audi-a4/',
	'ad_id' => '427312402',
	'price' => '24,900 €',
);

$mail = Fahrzeugsync_Lead_Mail::compose( fahrzeugsync_lead_data(), $vehicle, 'Autohaus Example' );

fahrzeugsync_assert( 'the subject names site and vehicle', '[Autohaus Example] Enquiry: Audi A4 Avant', $mail['subject'] );
fahrzeugsync_assert_contains( 'the body carries the vehicle', 'Audi A4 Avant', $mail['body'] );
fahrzeugsync_assert_contains( 'and the listing number', '427312402', $mail['body'] );
fahrzeugsync_assert_contains( 'and a link back to it', 'https://example.invalid/vehicles/audi-a4/', $mail['body'] );
fahrzeugsync_assert_contains( 'and the price', '24,900 €', $mail['body'] );
fahrzeugsync_assert_contains( 'and who is asking', 'alex@example.invalid', $mail['body'] );
fahrzeugsync_assert_contains( 'and the phone number that was given', '+49 30 1234567', $mail['body'] );
fahrzeugsync_assert_contains( 'and what they asked', 'When could I come and see the car?', $mail['body'] );

$without_phone = Fahrzeugsync_Lead_Mail::compose( fahrzeugsync_lead_data( array( 'phone' => '' ) ), $vehicle, 'Autohaus Example' );
fahrzeugsync_assert( 'an empty phone line is left out', false, strpos( $without_phone['body'], 'Phone' ) );

$no_vehicle = Fahrzeugsync_Lead_Mail::compose( fahrzeugsync_lead_data(), array(), 'Autohaus Example' );
fahrzeugsync_assert( 'an enquiry about nothing in particular still has a subject', '[Autohaus Example] Enquiry', $no_vehicle['subject'] );
fahrzeugsync_assert_contains( 'and still carries the message', 'When could I come', $no_vehicle['body'] );

fahrzeugsync_section( 'What the record says about the mail' );

fahrzeugsync_assert(
	'a mail that went out names where it went',
	'Handed over to the mailer for a@example.invalid, b@example.invalid',
	Fahrzeugsync_Lead_Mail::delivery_note( true, array( 'a@example.invalid', 'b@example.invalid' ), array(), 100 )
);
fahrzeugsync_assert(
	'one that did not carries the error of this attempt',
	'Not sent: SMTP connect() failed.',
	Fahrzeugsync_Lead_Mail::delivery_note(
		false,
		array( 'a@example.invalid' ),
		array(
			'time'    => 100,
			'message' => 'SMTP connect() failed.',
		),
		100
	)
);
fahrzeugsync_assert(
	'but not an older error that belongs to some other mail',
	'Not sent',
	Fahrzeugsync_Lead_Mail::delivery_note(
		false,
		array( 'a@example.invalid' ),
		array(
			'time'    => 50,
			'message' => 'Old error',
		),
		100
	)
);

fahrzeugsync_section( 'What an enquiry can be' );

fahrzeugsync_assert( 'new, by default', Fahrzeugsync_Leads::NEW_LEAD, Fahrzeugsync_Leads::normalise_status( '' ) );
fahrzeugsync_assert( 'answered', Fahrzeugsync_Leads::ANSWERED, Fahrzeugsync_Leads::normalise_status( 'answered' ) );
fahrzeugsync_assert( 'spam', Fahrzeugsync_Leads::SPAM, Fahrzeugsync_Leads::normalise_status( 'spam' ) );
fahrzeugsync_assert( 'and nothing else', Fahrzeugsync_Leads::NEW_LEAD, Fahrzeugsync_Leads::normalise_status( 'deleted' ) );

fahrzeugsync_section( 'Which enquiries each view of the list shows' );

$fahrzeugsync_usual = Fahrzeugsync_Leads::view_query( '' );
fahrzeugsync_assert( 'the usual one leaves spam out', array( Fahrzeugsync_Leads::SPAM ), $fahrzeugsync_usual[0][1]['value'] );
fahrzeugsync_assert( 'and keeps enquiries without a status', 'NOT EXISTS', $fahrzeugsync_usual[0][0]['compare'] );

$fahrzeugsync_spam_view = Fahrzeugsync_Leads::view_query( Fahrzeugsync_Leads::VIEW_SPAM );
fahrzeugsync_assert( 'spam shows spam', Fahrzeugsync_Leads::SPAM, $fahrzeugsync_spam_view[0]['value'] );

$fahrzeugsync_undelivered = Fahrzeugsync_Leads::view_query( Fahrzeugsync_Leads::VIEW_UNDELIVERED );
fahrzeugsync_assert( 'not delivered: only open enquiries', array( Fahrzeugsync_Leads::ANSWERED, Fahrzeugsync_Leads::SPAM ), $fahrzeugsync_undelivered[0][1]['value'] );
fahrzeugsync_assert( 'whose mail did not go out', array( Fahrzeugsync_Leads::META_MAILED, '0' ), array( $fahrzeugsync_undelivered[1]['key'], $fahrzeugsync_undelivered[1]['value'] ) );

fahrzeugsync_section( 'The confirmation the enquirer gets' );

$reply = Fahrzeugsync_Lead_Mail::compose_confirmation( fahrzeugsync_lead_data(), $vehicle, 'Autohaus Example' );

fahrzeugsync_assert( 'it says who it is from', '[Autohaus Example] Confirmation of your enquiry', $reply['subject'] );
fahrzeugsync_assert_contains( 'it greets them by name', 'Alex Beispiel', $reply['body'] );
fahrzeugsync_assert_contains( 'it names the vehicle', 'Audi A4 Avant', $reply['body'] );
fahrzeugsync_assert( 'and does not mail their text to an address nobody verified', false, strpos( $reply['body'], 'When could I come and see the car?' ) );

fahrzeugsync_result();
