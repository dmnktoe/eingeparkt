<?php
// phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- the answer is base64 by the ALTCHA format; this builds it as the browser does.
// phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.system_calls_shell_exec -- runs the browser's solver under node, when node is there.

require_once __DIR__ . '/bootstrap.php';

require_once __DIR__ . '/../includes/class-fahrzeugsync-challenge.php';

$fahrzeugsync_key = str_repeat( 'k', 64 );
$fahrzeugsync_now = 1786000000;

/**
 * @param array $challenge
 * @param int   $number
 * @return string
 */
function fahrzeugsync_answer( array $challenge, $number ) {
	return base64_encode(
		json_encode(
			array(
				'algorithm' => $challenge['algorithm'],
				'challenge' => $challenge['challenge'],
				'number'    => $number,
				'salt'      => $challenge['salt'],
				'signature' => $challenge['signature'],
			)
		)
	);
}

fahrzeugsync_section( 'What the browser is handed' );

$fahrzeugsync_challenge = Fahrzeugsync_Challenge::create( $fahrzeugsync_key, $fahrzeugsync_now, 4242 );

fahrzeugsync_assert( 'the algorithm ALTCHA names', 'SHA-256', $fahrzeugsync_challenge['algorithm'] );
fahrzeugsync_assert( 'the hash of salt and number', hash( 'sha256', $fahrzeugsync_challenge['salt'] . '4242' ), $fahrzeugsync_challenge['challenge'] );
fahrzeugsync_assert( 'the range to search', Fahrzeugsync_Challenge::MAX_NUMBER, $fahrzeugsync_challenge['maxnumber'] );
fahrzeugsync_assert( 'an expiry inside the salt', $fahrzeugsync_now + Fahrzeugsync_Challenge::LIFETIME, Fahrzeugsync_Challenge::expires( $fahrzeugsync_challenge['salt'] ) );
fahrzeugsync_assert( 'and never the number itself', false, isset( $fahrzeugsync_challenge['number'] ) );
$fahrzeugsync_one = Fahrzeugsync_Challenge::create( $fahrzeugsync_key, $fahrzeugsync_now );
$fahrzeugsync_two = Fahrzeugsync_Challenge::create( $fahrzeugsync_key, $fahrzeugsync_now );
fahrzeugsync_assert( 'two challenges never share a salt', false, $fahrzeugsync_one['salt'] === $fahrzeugsync_two['salt'] );

fahrzeugsync_section( 'What is accepted' );

fahrzeugsync_assert( 'the right number', true, Fahrzeugsync_Challenge::verify( fahrzeugsync_answer( $fahrzeugsync_challenge, 4242 ), $fahrzeugsync_key, $fahrzeugsync_now + 60 ) );
fahrzeugsync_assert( 'until the last second', true, Fahrzeugsync_Challenge::verify( fahrzeugsync_answer( $fahrzeugsync_challenge, 4242 ), $fahrzeugsync_key, $fahrzeugsync_now + Fahrzeugsync_Challenge::LIFETIME ) );

fahrzeugsync_section( 'What is not' );

fahrzeugsync_assert( 'a wrong number', false, Fahrzeugsync_Challenge::verify( fahrzeugsync_answer( $fahrzeugsync_challenge, 4243 ), $fahrzeugsync_key, $fahrzeugsync_now ) );
fahrzeugsync_assert( 'the right number too late', false, Fahrzeugsync_Challenge::verify( fahrzeugsync_answer( $fahrzeugsync_challenge, 4242 ), $fahrzeugsync_key, $fahrzeugsync_now + Fahrzeugsync_Challenge::LIFETIME + 1 ) );
fahrzeugsync_assert( 'a challenge signed with another key', false, Fahrzeugsync_Challenge::verify( fahrzeugsync_answer( $fahrzeugsync_challenge, 4242 ), str_repeat( 'x', 64 ), $fahrzeugsync_now ) );

$fahrzeugsync_forged              = $fahrzeugsync_challenge;
$fahrzeugsync_forged['salt']      = 'cafe?expires=' . ( $fahrzeugsync_now + 999999 );
$fahrzeugsync_forged['challenge'] = hash( 'sha256', $fahrzeugsync_forged['salt'] . '1' );
fahrzeugsync_assert( 'a puzzle the visitor made up', false, Fahrzeugsync_Challenge::verify( fahrzeugsync_answer( $fahrzeugsync_forged, 1 ), $fahrzeugsync_key, $fahrzeugsync_now ) );

$fahrzeugsync_later         = $fahrzeugsync_challenge;
$fahrzeugsync_later['salt'] = str_replace( 'expires=' . ( $fahrzeugsync_now + Fahrzeugsync_Challenge::LIFETIME ), 'expires=' . ( $fahrzeugsync_now + 999999 ), $fahrzeugsync_challenge['salt'] );
fahrzeugsync_assert( 'an expiry moved into the future', false, Fahrzeugsync_Challenge::verify( fahrzeugsync_answer( $fahrzeugsync_later, 4242 ), $fahrzeugsync_key, $fahrzeugsync_now + Fahrzeugsync_Challenge::LIFETIME + 1 ) );

fahrzeugsync_assert( 'an empty field', false, Fahrzeugsync_Challenge::verify( '', $fahrzeugsync_key, $fahrzeugsync_now ) );
fahrzeugsync_assert( 'something that is not base64', false, Fahrzeugsync_Challenge::verify( '%%%', $fahrzeugsync_key, $fahrzeugsync_now ) );
fahrzeugsync_assert( 'base64 of something that is not JSON', false, Fahrzeugsync_Challenge::verify( base64_encode( 'hello' ), $fahrzeugsync_key, $fahrzeugsync_now ) );
fahrzeugsync_assert(
	'a number written as text',
	null,
	Fahrzeugsync_Challenge::decode( base64_encode( json_encode( array_merge( $fahrzeugsync_challenge, array( 'number' => '4242' ) ) ) ) )
);
fahrzeugsync_assert( 'a salt without an expiry', 0, Fahrzeugsync_Challenge::expires( 'cafe' ) );

fahrzeugsync_section( 'The browser can solve it' );

$fahrzeugsync_node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );

if ( '' === $fahrzeugsync_node ) {
	echo "  skip  node is not installed; the solver in assets/enquiry.js is not run\n";
} else {
	$fahrzeugsync_random = Fahrzeugsync_Challenge::create( $fahrzeugsync_key, $fahrzeugsync_now );
	$fahrzeugsync_script = 'var s = require(' . json_encode( dirname( __DIR__ ) . '/assets/enquiry.js' ) . ');'
		. 'var c = ' . json_encode( $fahrzeugsync_random ) . ';'
		. 'global.btoa = function (t) { return Buffer.from(t, "binary").toString("base64"); };'
		. 's.solve(c, function (n) { process.stdout.write(s.payload(c, n)); });';

	$fahrzeugsync_posted = (string) shell_exec( escapeshellarg( $fahrzeugsync_node ) . ' -e ' . escapeshellarg( $fahrzeugsync_script ) );

	fahrzeugsync_assert( 'its SHA-256 is SHA-256', true, 0 === strpos( (string) shell_exec( escapeshellarg( $fahrzeugsync_node ) . ' -e ' . escapeshellarg( 'process.stdout.write(require(' . json_encode( dirname( __DIR__ ) . '/assets/enquiry.js' ) . ').sha256("abc"))' ) ), hash( 'sha256', 'abc' ) ) );
	fahrzeugsync_assert( 'and its answer is accepted', true, Fahrzeugsync_Challenge::verify( $fahrzeugsync_posted, $fahrzeugsync_key, $fahrzeugsync_now + 10 ) );
}

fahrzeugsync_result();
