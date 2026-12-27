<?php

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-sync-plan.php';

function ad( $id, $modified = '2026-07-28T18:00:00+02:00' ) {
	return array(
		'mobileAdId'       => $id,
		'modificationDate' => $modified,
	);
}

function known( $post_id, $modified = '2026-07-28T18:00:00+02:00' ) {
	return array(
		'post_id'  => $post_id,
		'modified' => $modified,
	);
}

fahrzeugsync_section( 'Plan: create, update, skip' );

$plan = Fahrzeugsync_Sync_Plan::build(
	array(
		ad( 'new-1' ),
		ad( 'known-unchanged' ),
		ad( 'known-changed', '2026-07-29T09:00:00+02:00' ),
	),
	array(
		'known-unchanged' => known( 11 ),
		'known-changed'   => known( 12 ),
		'not-in-feed'     => known( 13 ),
	)
);

fahrzeugsync_assert( 'one new vehicle', 1, count( $plan['create'] ) );
fahrzeugsync_assert( 'the new vehicle is the right one', 'new-1', $plan['create'][0]['mobileAdId'] );
fahrzeugsync_assert( 'one changed', 1, count( $plan['update'] ) );
fahrzeugsync_assert( 'the changed one is the right one', 'known-changed', $plan['update'][0]['mobileAdId'] );
fahrzeugsync_assert( 'one skipped', 1, count( $plan['skip'] ) );
fahrzeugsync_assert( 'the skipped one is the right one', 'known-unchanged', $plan['skip'][0] );
fahrzeugsync_assert( 'three seen', 3, count( $plan['seen'] ) );

fahrzeugsync_section( 'Plan: force re-reads unchanged vehicles too' );

$forced = Fahrzeugsync_Sync_Plan::build( array( ad( 'x' ) ), array( 'x' => known( 1 ) ), true );
fahrzeugsync_assert( 'nothing skipped', 0, count( $forced['skip'] ) );
fahrzeugsync_assert( 'updated instead', 1, count( $forced['update'] ) );

fahrzeugsync_section( 'Plan: unusable entries are ignored' );

$junk = Fahrzeugsync_Sync_Plan::build(
	array( ad( 'good' ), array( 'no' => 'id' ), 'string instead of array', array() ),
	array()
);
fahrzeugsync_assert( 'only the usable ad', 1, count( $junk['create'] ) );
fahrzeugsync_assert( 'only one seen ID', 1, count( $junk['seen'] ) );

fahrzeugsync_section( 'Plan: a missing modificationDate forces an update' );

$undated = Fahrzeugsync_Sync_Plan::build(
	array( array( 'mobileAdId' => 'x' ) ),
	array( 'x' => known( 1 ) )
);
fahrzeugsync_assert( 'updated to be on the safe side', 1, count( $undated['update'] ) );

fahrzeugsync_section( 'Removal: never after a partial pass' );

$partial = Fahrzeugsync_Sync_Plan::removals(
	array( 'a' ),
	array(
		'a' => known( 1 ),
		'b' => known( 2 ),
		'c' => known( 3 ),
	),
	false
);
fahrzeugsync_assert( 'nothing to remove', 0, count( $partial['remove'] ) );
fahrzeugsync_assert_contains( 'with a reason', 'Partial listing', $partial['abort'] );

fahrzeugsync_section( 'Removal: an empty result never deletes the inventory' );

$empty = Fahrzeugsync_Sync_Plan::removals( array(), array( 'a' => known( 1 ) ), true );
fahrzeugsync_assert( 'nothing to remove', 0, count( $empty['remove'] ) );
fahrzeugsync_assert_contains( 'with a reason', 'did not see a single vehicle', $empty['abort'] );

fahrzeugsync_section( 'Removal: the ordinary case' );

$normal = Fahrzeugsync_Sync_Plan::removals(
	array( 'a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i' ),
	array(
		'a'    => known( 1 ),
		'b'    => known( 2 ),
		'c'    => known( 3 ),
		'd'    => known( 4 ),
		'e'    => known( 5 ),
		'f'    => known( 6 ),
		'g'    => known( 7 ),
		'h'    => known( 8 ),
		'i'    => known( 9 ),
		'sold' => known( 99 ),
	),
	true
);
fahrzeugsync_assert( 'no abort', '', $normal['abort'] );
fahrzeugsync_assert( 'exactly one post', array( 99 ), $normal['remove'] );

fahrzeugsync_section( 'Removal: the safety guard on an implausible amount' );

$inventory = array();
$seen      = array();
for ( $i = 1; $i <= 100; $i++ ) {
	$inventory[ 'ad-' . $i ] = known( $i );
	if ( $i <= 50 ) {
		$seen[] = 'ad-' . $i;
	}
}
$guarded = Fahrzeugsync_Sync_Plan::removals( $seen, $inventory, true );
fahrzeugsync_assert( 'nothing removed', 0, count( $guarded['remove'] ) );
fahrzeugsync_assert( 'candidates counted all the same', 50, $guarded['candidates'] );
fahrzeugsync_assert_contains( 'guard named', 'Safety guard', $guarded['abort'] );
fahrzeugsync_assert_contains( 'numbers stated', '50 of 100', $guarded['abort'] );

fahrzeugsync_section( 'Removal: just under the limit is allowed' );

$seen_70 = array();
for ( $i = 31; $i <= 100; $i++ ) {
	$seen_70[] = 'ad-' . $i;
}
$limit_case = Fahrzeugsync_Sync_Plan::removals( $seen_70, $inventory, true );
fahrzeugsync_assert( 'no abort', '', $limit_case['abort'] );
fahrzeugsync_assert( '30 posts removed', 30, count( $limit_case['remove'] ) );

fahrzeugsync_section( 'Removal: a small inventory is not blocked by the percentage' );

$small = array();
for ( $i = 1; $i <= 8; $i++ ) {
	$small[ 'k-' . $i ] = known( $i );
}
$three = Fahrzeugsync_Sync_Plan::removals( array( 'k-4', 'k-5', 'k-6', 'k-7', 'k-8' ), $small, true );
fahrzeugsync_assert( 'no abort', '', $three['abort'] );
fahrzeugsync_assert( 'three removed', 3, count( $three['remove'] ) );

$four = Fahrzeugsync_Sync_Plan::removals( array( 'k-5', 'k-6', 'k-7', 'k-8' ), $small, true );
fahrzeugsync_assert_contains( 'four of eight trips it', 'Safety guard', $four['abort'] );

fahrzeugsync_section( 'Removal: an empty inventory is harmless' );

$nothing = Fahrzeugsync_Sync_Plan::removals( array( 'a' ), array(), true );
fahrzeugsync_assert( 'no abort', '', $nothing['abort'] );
fahrzeugsync_assert( 'nothing to remove', 0, count( $nothing['remove'] ) );

fahrzeugsync_section( 'The fingerprint detects real changes' );

$a = array(
	'title'       => 'Audi A4',
	'description' => 'text',
	'meta'        => array(
		'price' => '10.000',
		'make'  => 'Audi',
	),
);
$b = array(
	'title'       => 'Audi A4',
	'description' => 'text',
	'meta'        => array(
		'make'  => 'Audi',
		'price' => '10.000',
	),
);
$c = array(
	'title'       => 'Audi A4',
	'description' => 'text',
	'meta'        => array(
		'make'  => 'Audi',
		'price' => '9.500',
	),
);

fahrzeugsync_assert(
	'meta field order does not matter',
	Fahrzeugsync_Sync_Plan::content_hash( $a ),
	Fahrzeugsync_Sync_Plan::content_hash( $b )
);
fahrzeugsync_assert(
	'a changed price gives a different hash',
	false,
	Fahrzeugsync_Sync_Plan::content_hash( $a ) === Fahrzeugsync_Sync_Plan::content_hash( $c )
);

fahrzeugsync_section( 'Images: a swapped photo is detected via the hash' );

$images = array(
	array(
		'url'  => 'a.jpg',
		'hash' => 'h1',
	),
	array(
		'url'  => 'b.jpg',
		'hash' => 'h2',
	),
);

fahrzeugsync_assert( 'unchanged', false, Fahrzeugsync_Sync_Plan::images_changed( array( 'h1', 'h2' ), $images ) );
fahrzeugsync_assert( 'one image swapped', true, Fahrzeugsync_Sync_Plan::images_changed( array( 'h1', 'x' ), $images ) );
fahrzeugsync_assert( 'order changed', true, Fahrzeugsync_Sync_Plan::images_changed( array( 'h2', 'h1' ), $images ) );
fahrzeugsync_assert( 'an image added', true, Fahrzeugsync_Sync_Plan::images_changed( array( 'h1' ), $images ) );
fahrzeugsync_assert( 'never imported before', true, Fahrzeugsync_Sync_Plan::images_changed( null, $images ) );
fahrzeugsync_assert(
	'no hashes in the feed',
	false,
	Fahrzeugsync_Sync_Plan::images_changed(
		array( 'h1' ),
		array(
			array(
				'url'  => 'a.jpg',
				'hash' => '',
			),
		)
	)
);

fahrzeugsync_section( 'Watermark: newest value minus one minute' );

fahrzeugsync_assert(
	'the newest of several dates',
	'2026-07-28T16:28:13+00:00',
	Fahrzeugsync_Sync_Plan::next_watermark(
		array(
			'2026-07-20T10:00:00+02:00',
			'2026-07-28T18:29:13+02:00',
			'2026-07-25T12:00:00+02:00',
		)
	)
);
fahrzeugsync_assert( 'no dates at all', '', Fahrzeugsync_Sync_Plan::next_watermark( array() ) );
fahrzeugsync_assert( 'nothing usable', '', Fahrzeugsync_Sync_Plan::next_watermark( array( '', 'not a date' ) ) );

fahrzeugsync_result();
