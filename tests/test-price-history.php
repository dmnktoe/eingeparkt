<?php

define( 'ABSPATH', __DIR__ . '/wp-stubs/' );

require_once __DIR__ . '/bootstrap.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-price-history.php';

$GLOBALS['fahrzeugsync_test_meta'] = array();

function get_post_meta( $post_id, $key, $single = false ) {
	return isset( $GLOBALS['fahrzeugsync_test_meta'][ $post_id ][ $key ] ) ? $GLOBALS['fahrzeugsync_test_meta'][ $post_id ][ $key ] : '';
}

function update_post_meta( $post_id, $key, $value ) {
	$GLOBALS['fahrzeugsync_test_meta'][ $post_id ][ $key ] = $value;

	return true;
}

function delete_post_meta( $post_id, $key ) {
	unset( $GLOBALS['fahrzeugsync_test_meta'][ $post_id ][ $key ] );

	return true;
}

function fahrzeugsync_fake_reset() {
	$GLOBALS['fahrzeugsync_test_meta'] = array();
}

$day   = 86400;
$start = 1780000000;

fahrzeugsync_section( 'Recording what the site sees' );

fahrzeugsync_fake_reset();
$post = 7;

$derived = Fahrzeugsync_Price_History::record( $post, 50000, $start );
fahrzeugsync_assert( 'the first price is a point of its own', array( array( $start, 50000 ) ), Fahrzeugsync_Price_History::load( $post ) );
fahrzeugsync_assert( 'and nothing is derived from it', '', $derived['price_reference'] );

Fahrzeugsync_Price_History::record( $post, 50000, $start + $day );
fahrzeugsync_assert( 'an unchanged price adds nothing', 1, count( Fahrzeugsync_Price_History::load( $post ) ) );

fahrzeugsync_section( 'A reduction after 30 days of watching' );

$derived = Fahrzeugsync_Price_History::record( $post, 46000, $start + 40 * $day );
fahrzeugsync_assert( 'the previous price is the reference', 50000, $derived['price_reference_raw'] );
fahrzeugsync_assert( 'formatted like the price', '50,000', $derived['price_reference'] );
fahrzeugsync_assert( 'the day of the reduction is kept', gmdate( 'Y-m-d', $start + 40 * $day ), $derived['price_reduced'] );

fahrzeugsync_section( 'A reduction the site has not watched long enough' );

fahrzeugsync_fake_reset();
Fahrzeugsync_Price_History::record( $post, 50000, $start );
$derived = Fahrzeugsync_Price_History::record( $post, 46000, $start + 10 * $day );
fahrzeugsync_assert( 'no reference without the full 30 days before it', '', $derived['price_reference'] );

fahrzeugsync_section( 'The reference is the lowest of the 30 days, not the last price' );

$history = array(
	array( $start, 52000 ),
	array( $start + 35 * $day, 47000 ),
	array( $start + 45 * $day, 49000 ),
	array( $start + 60 * $day, 45000 ),
);
$derived = Fahrzeugsync_Price_History::derive( $history );
fahrzeugsync_assert( 'a lower price inside the window wins', 47000, $derived['price_reference_raw'] );

$history = array(
	array( $start, 44000 ),
	array( $start + 10 * $day, 52000 ),
	array( $start + 50 * $day, 48000 ),
);
$derived = Fahrzeugsync_Price_History::derive( $history );
fahrzeugsync_assert( 'a price that ended before the window does not count', 52000, $derived['price_reference_raw'] );

$history = array(
	array( $start, 44000 ),
	array( $start + 25 * $day, 52000 ),
	array( $start + 40 * $day, 48000 ),
);
$derived = Fahrzeugsync_Price_History::derive( $history );
fahrzeugsync_assert( 'a lower one still in force when the window opened does, so 48,000 is no reduction', '', $derived['price_reference'] );

fahrzeugsync_section( 'Only a reduction counts' );

$derived = Fahrzeugsync_Price_History::derive(
	array(
		array( $start, 45000 ),
		array( $start + 40 * $day, 47000 ),
	)
);
fahrzeugsync_assert( 'a rise derives nothing', '', $derived['price_reduced'] );

fahrzeugsync_section( 'A gap is not a price' );

fahrzeugsync_fake_reset();
Fahrzeugsync_Price_History::record( $post, 50000, $start );
$derived = Fahrzeugsync_Price_History::record( $post, '', $start + 35 * $day );
fahrzeugsync_assert( 'a vehicle without a price forgets what it cost', array(), Fahrzeugsync_Price_History::load( $post ) );
fahrzeugsync_assert( 'and shows no reduction', '', $derived['price_reference'] );
$derived = Fahrzeugsync_Price_History::record( $post, 46000, $start + 40 * $day );
fahrzeugsync_assert( 'a lower price after the gap is a first price, not a reduction', '', $derived['price_reference'] );

Fahrzeugsync_Price_History::forget( $post );
fahrzeugsync_assert( 'a removed vehicle forgets it too', array(), Fahrzeugsync_Price_History::load( $post ) );

fahrzeugsync_section( 'A change is dated to when mobile.de saw it' );

fahrzeugsync_fake_reset();
Fahrzeugsync_Price_History::record( $post, 50000, $start, $start - 90 * $day );
fahrzeugsync_assert( 'the first price is dated to when the site saw it', $start, Fahrzeugsync_Price_History::load( $post )[0][0] );
Fahrzeugsync_Price_History::record( $post, 46000, $start + 41 * $day, $start + 40 * $day );
fahrzeugsync_assert( 'a change to the moment the ad changed', $start + 40 * $day, Fahrzeugsync_Price_History::load( $post )[1][0] );
Fahrzeugsync_Price_History::record( $post, 45000, $start + 50 * $day, $start + 60 * $day );
fahrzeugsync_assert( 'a date in the future is not believed', $start + 50 * $day, Fahrzeugsync_Price_History::load( $post )[2][0] );
Fahrzeugsync_Price_History::record( $post, 44000, $start + 55 * $day, $start + 45 * $day );
fahrzeugsync_assert( 'nor one before the last change', $start + 55 * $day, Fahrzeugsync_Price_History::load( $post )[3][0] );

fahrzeugsync_section( 'The history stays short' );

$pruned = Fahrzeugsync_Price_History::prune(
	array(
		array( $start, 60000 ),
		array( $start + 10 * $day, 58000 ),
		array( $start + 20 * $day, 55000 ),
		array( $start + 80 * $day, 50000 ),
	)
);
fahrzeugsync_assert( 'what lies before the last 30 days goes, but the price then in force stays', array( $start + 20 * $day, $start + 80 * $day ), array( $pruned[0][0], $pruned[1][0] ) );
fahrzeugsync_assert( 'so a reduction after it is still covered', 55000, Fahrzeugsync_Price_History::derive( $pruned )['price_reference_raw'] );

fahrzeugsync_result();
