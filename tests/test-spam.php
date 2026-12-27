<?php

require_once __DIR__ . '/bootstrap.php';

require_once __DIR__ . '/../includes/class-fahrzeugsync-spam.php';

$fahrzeugsync_words = Fahrzeugsync_Spam::builtin_words();

/**
 * @param array $overrides
 * @return array
 */
function fahrzeugsync_spam_data( array $overrides = array() ) {
	return array_merge(
		array(
			'name'    => 'Alex Beispiel',
			'email'   => 'alex@example.invalid',
			'phone'   => '',
			'message' => 'Guten Tag, Wagen unfallfrei? Besichtigung am Samstag möglich?',
		),
		$overrides
	);
}

fahrzeugsync_section( 'A genuine enquiry gets through' );

fahrzeugsync_assert( 'a question about the car', '', Fahrzeugsync_Spam::reason( fahrzeugsync_spam_data(), array(), $fahrzeugsync_words ) );
fahrzeugsync_assert(
	'with a link to the car it is about',
	'',
	Fahrzeugsync_Spam::reason( fahrzeugsync_spam_data( array( 'message' => 'Is https://example.invalid/fahrzeuge/bmw-520d/ still available?' ) ), array(), $fahrzeugsync_words )
);
fahrzeugsync_assert(
	'with two links, the car and the trade-in',
	'',
	Fahrzeugsync_Spam::reason( fahrzeugsync_spam_data( array( 'message' => 'This one https://a.invalid/1 against mine www.b.invalid/2 ?' ) ), array(), $fahrzeugsync_words )
);
fahrzeugsync_assert(
	'deregistering a car is not unsubscribing',
	'',
	Fahrzeugsync_Spam::reason( fahrzeugsync_spam_data( array( 'message' => 'Fahrzeug abmelden, bitte, Überführung möglich?' ) ), array(), $fahrzeugsync_words )
);
fahrzeugsync_assert(
	'and Seoul is not SEO',
	'',
	Fahrzeugsync_Spam::reason( fahrzeugsync_spam_data( array( 'message' => 'I am moving to Seoul, can you ship the car?' ) ), array(), $fahrzeugsync_words )
);

fahrzeugsync_section( 'Advertising does not' );

$fahrzeugsync_pitch = "Hi team,\n\nIf I were a real customer, would you call me back in the next 5 minutes?\nSee it in action: open https://leads.invalid\n\nNot a fit? Unsubscribe here: https://leads.invalid/unsubscribe.aspx";

fahrzeugsync_assert(
	'an unsubscribe line gives it away',
	'Contains "unsubscribe"',
	Fahrzeugsync_Spam::reason( fahrzeugsync_spam_data( array( 'message' => $fahrzeugsync_pitch ) ), array(), $fahrzeugsync_words )
);
fahrzeugsync_assert(
	'in any letter case',
	'Contains "seo"',
	Fahrzeugsync_Spam::reason( fahrzeugsync_spam_data( array( 'message' => 'We offer SEO for car dealers.' ) ), array(), $fahrzeugsync_words )
);
fahrzeugsync_assert(
	'and in the name field too',
	'Contains "backlinks"',
	Fahrzeugsync_Spam::reason( fahrzeugsync_spam_data( array( 'name' => 'Cheap Backlinks' ) ), array(), $fahrzeugsync_words )
);
fahrzeugsync_assert(
	'a word of the dealer\'s own counts as well',
	'Contains "lead gen"',
	Fahrzeugsync_Spam::reason( fahrzeugsync_spam_data( array( 'message' => 'Kim from Acme Lead Gen here.' ) ), array(), array_merge( $fahrzeugsync_words, array( 'lead gen' ) ) )
);
fahrzeugsync_assert(
	'three links are three too many',
	'Contains 3 links',
	Fahrzeugsync_Spam::reason( fahrzeugsync_spam_data( array( 'message' => 'https://a.invalid https://b.invalid www.c.invalid' ) ), array(), $fahrzeugsync_words )
);

fahrzeugsync_section( 'The blocklist' );

fahrzeugsync_assert(
	'an address on it is caught',
	'Sender is on the blocklist (alex@example.invalid)',
	Fahrzeugsync_Spam::reason( fahrzeugsync_spam_data(), array( 'alex@example.invalid' ), $fahrzeugsync_words )
);
fahrzeugsync_assert( 'in any letter case', 'alex@example.invalid', Fahrzeugsync_Spam::blocked( 'Alex@Example.INVALID', array( 'alex@example.invalid' ) ) );
fahrzeugsync_assert( 'a domain covers every address there', '@example.invalid', Fahrzeugsync_Spam::blocked( 'kim@example.invalid', array( '@example.invalid' ) ) );
fahrzeugsync_assert( 'with or without the @', 'example.invalid', Fahrzeugsync_Spam::blocked( 'kim@example.invalid', array( 'example.invalid' ) ) );
fahrzeugsync_assert( 'and its subdomains', '@example.invalid', Fahrzeugsync_Spam::blocked( 'kim@mail.example.invalid', array( '@example.invalid' ) ) );
fahrzeugsync_assert( 'but not a domain that merely ends the same', '', Fahrzeugsync_Spam::blocked( 'kim@notexample.invalid', array( '@example.invalid' ) ) );
fahrzeugsync_assert( 'an address blocks only itself', '', Fahrzeugsync_Spam::blocked( 'sam@example.invalid', array( 'alex@example.invalid' ) ) );
fahrzeugsync_assert( 'and no address is never blocked', '', Fahrzeugsync_Spam::blocked( '', array( '@example.invalid' ) ) );

fahrzeugsync_section( 'Marking as spam teaches the list' );

fahrzeugsync_assert( 'a company is blocked by its domain', array( '@leadseller.invalid' ), Fahrzeugsync_Spam::learn( array(), 'hello@leadseller.invalid' ) );
fahrzeugsync_assert( 'somebody at a shared provider only by the address', array( 'spammer@gmail.com' ), Fahrzeugsync_Spam::learn( array(), 'Spammer@gmail.com' ) );
fahrzeugsync_assert( 'an address already covered is not added twice', array( '@leadseller.invalid' ), Fahrzeugsync_Spam::learn( array( '@leadseller.invalid' ), 'other@leadseller.invalid' ) );
fahrzeugsync_assert( 'nor is an address that is none', array(), Fahrzeugsync_Spam::learn( array(), 'nobody' ) );

$fahrzeugsync_full = array();
for ( $fahrzeugsync_i = 0; $fahrzeugsync_i < Fahrzeugsync_Spam::MAX_BLOCKED; $fahrzeugsync_i++ ) {
	$fahrzeugsync_full[] = '@d' . $fahrzeugsync_i . '.invalid';
}
$fahrzeugsync_full = Fahrzeugsync_Spam::learn( $fahrzeugsync_full, 'x@new.invalid' );
fahrzeugsync_assert( 'a full list stays at its size', Fahrzeugsync_Spam::MAX_BLOCKED, count( $fahrzeugsync_full ) );
fahrzeugsync_assert( 'by dropping the oldest entry', array( '@d1.invalid', '@new.invalid' ), array( $fahrzeugsync_full[0], end( $fahrzeugsync_full ) ) );

fahrzeugsync_section( 'Not spam undoes it' );

fahrzeugsync_assert(
	'the entry that caught the sender comes off',
	array( 'other@gmail.com' ),
	Fahrzeugsync_Spam::forget( array( '@example.invalid', 'other@gmail.com' ), 'alex@example.invalid' )
);
fahrzeugsync_assert(
	'and so does the address itself',
	array(),
	Fahrzeugsync_Spam::forget( array( 'alex@example.invalid' ), 'ALEX@example.invalid' )
);

fahrzeugsync_section( 'A list as typed' );

fahrzeugsync_assert(
	'one entry a line, commas too, trimmed, lower case, once',
	array( 'seo', 'lead gen', 'crypto' ),
	Fahrzeugsync_Spam::lines( "SEO\r\n  lead gen , crypto\n\nseo\n" )
);
fahrzeugsync_assert( 'an empty text is an empty list', array(), Fahrzeugsync_Spam::lines( '' ) );

fahrzeugsync_result();
