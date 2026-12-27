<?php

require_once __DIR__ . '/bootstrap.php';

$GLOBALS['fahrzeugsync_test_options'] = array( 'admin_email' => 'admin@example.invalid' );
$GLOBALS['fahrzeugsync_test_mail']    = array();

function is_email( $email ) {
	return (bool) filter_var( (string) $email, FILTER_VALIDATE_EMAIL );
}

function get_option( $key, $default = false ) {
	return isset( $GLOBALS['fahrzeugsync_test_options'][ $key ] ) ? $GLOBALS['fahrzeugsync_test_options'][ $key ] : $default;
}

function wp_mail( $to, $subject, $body, $headers = array() ) {
	$GLOBALS['fahrzeugsync_test_mail'][] = array(
		'to'      => $to,
		'subject' => $subject,
		'body'    => $body,
		'headers' => $headers,
	);

	return true;
}

require_once __DIR__ . '/../includes/class-fahrzeugsync-str.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-num.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-date.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-mail.php';

fahrzeugsync_section( 'Strings: measuring and cutting' );

fahrzeugsync_assert( 'length counts characters, not bytes', 4, Fahrzeugsync_Str::length( 'Öl 5W' ) - 1 );
fahrzeugsync_assert( 'an umlaut is one character', 5, Fahrzeugsync_Str::length( 'Größe' ) );
fahrzeugsync_assert( 'nothing has no length', 0, Fahrzeugsync_Str::length( null ) );
fahrzeugsync_assert( 'an array has no length either', 0, Fahrzeugsync_Str::length( array( 'a' ) ) );

fahrzeugsync_assert( 'a short value is not cut', 'Audi', Fahrzeugsync_Str::cut( 'Audi', 10 ) );
fahrzeugsync_assert( 'a long one is', 'Aud', Fahrzeugsync_Str::cut( 'Audi', 3 ) );
fahrzeugsync_assert( 'a cut never splits a character', 'Grö', Fahrzeugsync_Str::cut( 'Größe', 3 ) );
fahrzeugsync_assert( 'a limit of zero means no limit', 'Audi', Fahrzeugsync_Str::cut( 'Audi', 0 ) );

fahrzeugsync_section( 'Strings: collapsing and scrubbing' );

fahrzeugsync_assert( 'runs of whitespace become one space', 'a b c', Fahrzeugsync_Str::collapse( "a  \n b\tc" ) );
fahrzeugsync_assert( 'the ends are trimmed', 'a b', Fahrzeugsync_Str::collapse( '  a b  ' ) );

fahrzeugsync_assert( 'angle brackets come out', 'scriptalert(1)/script', Fahrzeugsync_Str::scrub( '<script>alert(1)</script>' ) );
fahrzeugsync_assert( 'control characters come out', 'ab', Fahrzeugsync_Str::scrub( "a\x00\x1Fb" ) );
fahrzeugsync_assert( 'a limit is applied after collapsing', 'a b', Fahrzeugsync_Str::scrub( '  a   b   c', 3 ) );
fahrzeugsync_assert( 'an array scrubs to nothing', '', Fahrzeugsync_Str::scrub( array( 'a' ) ) );
fahrzeugsync_assert( 'so does null', '', Fahrzeugsync_Str::scrub( null ) );

fahrzeugsync_section( 'Strings: shortening for a human' );

fahrzeugsync_assert( 'a short text is left alone', 'Two words', Fahrzeugsync_Str::shorten( 'Two words', 300 ) );
fahrzeugsync_assert( 'a long one is cut at a word', 'one two…', Fahrzeugsync_Str::shorten( 'one two three four', 10 ) );
fahrzeugsync_assert( 'trailing punctuation goes with it', 'one two…', Fahrzeugsync_Str::shorten( 'one two, three four', 11 ) );
fahrzeugsync_assert(
	'a word longer than the limit is cut mid-word rather than to nothing',
	'donaudampf…',
	Fahrzeugsync_Str::shorten( 'donaudampfschifffahrt', 10 )
);

fahrzeugsync_section( 'Strings: what may go in a mail header' );

fahrzeugsync_assert( 'a newline cannot smuggle a second header', 'Alex Bcc: victim@example.invalid', Fahrzeugsync_Str::one_line( "Alex\r\nBcc: victim@example.invalid" ) );
fahrzeugsync_assert( 'angle brackets cannot fake an address', 'Alex evil@example.invalid', Fahrzeugsync_Str::one_line( 'Alex <evil@example.invalid>' ) );

fahrzeugsync_section( 'Numbers: what a person typed' );

fahrzeugsync_assert( 'a plain number', 5000.0, Fahrzeugsync_Num::from_input( '5000' ) );
fahrzeugsync_assert( 'a full stop is a thousands separator', 12500.0, Fahrzeugsync_Num::from_input( '12.500' ) );
fahrzeugsync_assert( 'so is a space', 12500.0, Fahrzeugsync_Num::from_input( '12 500' ) );
fahrzeugsync_assert( 'a comma is the decimal mark', 12.5, Fahrzeugsync_Num::from_input( '12,5' ) );
fahrzeugsync_assert( 'both in one number', 12500.5, Fahrzeugsync_Num::from_input( '12.500,50' ) );
fahrzeugsync_assert( 'several full stops group thousands', 1234567.0, Fahrzeugsync_Num::from_input( '1.234.567' ) );
fahrzeugsync_assert( 'a number field sends a decimal with a full stop', 12500.5, Fahrzeugsync_Num::from_input( '12500.5' ) );
fahrzeugsync_assert( 'two digits after it are cents', 44990.5, Fahrzeugsync_Num::from_input( '44990.50' ) );
fahrzeugsync_assert( 'one digit after it is a decimal too', 1.5, Fahrzeugsync_Num::from_input( '1.5' ) );
fahrzeugsync_assert( 'prose is not a number', null, Fahrzeugsync_Num::from_input( 'cheap' ) );
fahrzeugsync_assert( 'nor is nothing', null, Fahrzeugsync_Num::from_input( '' ) );
fahrzeugsync_assert( 'nor is an array', null, Fahrzeugsync_Num::from_input( array( '1' ) ) );

fahrzeugsync_section( 'Numbers: what the feed stated' );

fahrzeugsync_assert( 'a whole number stays an integer', 118, Fahrzeugsync_Num::from_feed( '118' ) );
fahrzeugsync_assert(
	'a full stop is the decimal mark here, not a thousands separator',
	4.9,
	Fahrzeugsync_Num::from_feed( '4.9' )
);
fahrzeugsync_assert( 'a comma is read as one too', 4.9, Fahrzeugsync_Num::from_feed( '4,9' ) );
fahrzeugsync_assert( 'a trailing zero still yields an integer', 5, Fahrzeugsync_Num::from_feed( '5.0' ) );
fahrzeugsync_assert( 'prose is not a number', null, Fahrzeugsync_Num::from_feed( 'unknown' ) );

fahrzeugsync_assert(
	'the two readings disagree about 12.500, which is why there are two',
	true,
	Fahrzeugsync_Num::from_input( '12.500' ) !== Fahrzeugsync_Num::from_feed( '12.500' )
);

fahrzeugsync_section( 'Dates' );

fahrzeugsync_assert( 'the feed writes a month without a separator', '2027-05-01', Fahrzeugsync_Date::iso_month( '202705' ) );
fahrzeugsync_assert( 'or with one', '2019-06-01', Fahrzeugsync_Date::iso_month( '2019-06' ) );
fahrzeugsync_assert( 'a full date keeps its month', '2019-06-01', Fahrzeugsync_Date::iso_month( '2019-06-14' ) );
fahrzeugsync_assert( 'a German month is read too', '2019-06-01', Fahrzeugsync_Date::iso_month( '06.2019' ) );
fahrzeugsync_assert( 'anything else is no month', '', Fahrzeugsync_Date::iso_month( 'soon' ) );
fahrzeugsync_assert( 'and neither is nothing', '', Fahrzeugsync_Date::iso_month( '' ) );

fahrzeugsync_assert( 'a month reads back as MM.YYYY', '06.2019', Fahrzeugsync_Date::month_year( '2019-06-01' ) );
fahrzeugsync_assert( 'what is not a month is left alone', 'soon', Fahrzeugsync_Date::month_year( 'soon' ) );

fahrzeugsync_assert( 'a day reads back as DD.MM.YYYY', '14.06.2019', Fahrzeugsync_Date::day( '2019-06-14' ) );
fahrzeugsync_assert( 'what is not a day is left alone', 'later', Fahrzeugsync_Date::day( 'later' ) );

fahrzeugsync_assert( 'the year is a number', 2019, Fahrzeugsync_Date::year( '2019-06-14' ) );
fahrzeugsync_assert( 'no year, no number', '', Fahrzeugsync_Date::year( 'nope' ) );

fahrzeugsync_section( 'Mail: who it goes to' );

fahrzeugsync_assert(
	'one configured address',
	array( 'sales@example.invalid' ),
	Fahrzeugsync_Mail::addresses( 'sales@example.invalid' )
);
fahrzeugsync_assert(
	'several, separated by commas and sloppy spacing',
	array( 'a@example.invalid', 'b@example.invalid' ),
	Fahrzeugsync_Mail::addresses( ' a@example.invalid ,b@example.invalid ' )
);
fahrzeugsync_assert(
	'anything that is not an address is dropped',
	array( 'a@example.invalid' ),
	Fahrzeugsync_Mail::addresses( 'a@example.invalid, not-an-address' )
);
fahrzeugsync_assert(
	'the same address twice is one recipient',
	array( 'a@example.invalid' ),
	Fahrzeugsync_Mail::addresses( 'a@example.invalid, a@example.invalid' )
);
fahrzeugsync_assert(
	'an empty field falls back to the administrator, never to nobody',
	array( 'admin@example.invalid' ),
	Fahrzeugsync_Mail::addresses( '' )
);
fahrzeugsync_assert(
	'so does a field with nothing usable in it',
	array( 'admin@example.invalid' ),
	Fahrzeugsync_Mail::addresses( 'nonsense' )
);
fahrzeugsync_assert(
	'an extra address is added after the configured ones',
	array( 'a@example.invalid', 'seller@example.invalid' ),
	Fahrzeugsync_Mail::addresses( 'a@example.invalid', array( 'seller@example.invalid' ) )
);
fahrzeugsync_assert(
	'an extra address already on the list is not added twice',
	array( 'a@example.invalid' ),
	Fahrzeugsync_Mail::addresses( 'a@example.invalid', array( 'a@example.invalid' ) )
);

fahrzeugsync_section( 'Mail: how it goes out' );

$GLOBALS['fahrzeugsync_test_mail'] = array();

fahrzeugsync_assert( 'a mail with a subject is sent', true, Fahrzeugsync_Mail::send( array( 'a@example.invalid' ), 'Subject', 'Body' ) );
fahrzeugsync_assert( 'it is plain text', 'Content-Type: text/plain; charset=UTF-8', $GLOBALS['fahrzeugsync_test_mail'][0]['headers'][0] );

Fahrzeugsync_Mail::send( array( 'a@example.invalid' ), 'Subject', 'Body', array( 'Reply-To: x@example.invalid' ) );
fahrzeugsync_assert( 'extra headers survive', 'Reply-To: x@example.invalid', $GLOBALS['fahrzeugsync_test_mail'][1]['headers'][1] );

fahrzeugsync_assert( 'a mail to nobody is not sent', false, Fahrzeugsync_Mail::send( array(), 'Subject', 'Body' ) );
fahrzeugsync_assert( 'a mail without a subject is not sent', false, Fahrzeugsync_Mail::send( array( 'a@example.invalid' ), '', 'Body' ) );
fahrzeugsync_assert( 'and neither reached wp_mail', 2, count( $GLOBALS['fahrzeugsync_test_mail'] ) );

fahrzeugsync_assert(
	'a reply-to carries the name',
	'Reply-To: "Alex" <alex@example.invalid>',
	Fahrzeugsync_Mail::reply_to( 'Alex', 'alex@example.invalid' )
);
fahrzeugsync_assert(
	'without a name it is the address alone',
	'Reply-To: alex@example.invalid',
	Fahrzeugsync_Mail::reply_to( '', 'alex@example.invalid' )
);
fahrzeugsync_assert(
	'a name cannot inject a header',
	'Reply-To: "Alex Bcc: victim@example.invalid" <alex@example.invalid>',
	Fahrzeugsync_Mail::reply_to( "Alex\nBcc: victim@example.invalid", 'alex@example.invalid' )
);

fahrzeugsync_assert( 'a comma in the name does not make two addresses', 'Reply-To: "Doe, John" <john@example.invalid>', Fahrzeugsync_Mail::reply_to( 'Doe, John', 'john@example.invalid' ) );

fahrzeugsync_result();
