<?php

require_once __DIR__ . '/bootstrap.php';

$GLOBALS['fahrzeugsync_test_options'] = array();

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $key, $default = false ) {
		$formats = array(
			'date_format' => 'j. F Y',
			'time_format' => 'H:i',
		);

		if ( isset( $GLOBALS['fahrzeugsync_test_options'][ $key ] ) ) {
			return $GLOBALS['fahrzeugsync_test_options'][ $key ];
		}

		return isset( $formats[ $key ] ) ? $formats[ $key ] : $default;
	}
}

if ( ! class_exists( 'Fahrzeugsync_Importer' ) ) {
	class Fahrzeugsync_Importer {
		const OPT_LAST_RUN = 'fahrzeugsync_last_run';
	}
}

if ( ! function_exists( 'wp_date' ) ) {
	function wp_date( $format, $timestamp = null ) {
		return gmdate( $format, null === $timestamp ? time() : (int) $timestamp );
	}
}

if ( ! function_exists( 'get_gmt_from_date' ) ) {
	function get_gmt_from_date( $date, $format = 'Y-m-d H:i:s' ) {
		$timestamp = strtotime( $date . ' UTC' );

		return $timestamp ? gmdate( $format, $timestamp ) : '';
	}
}

if ( ! function_exists( 'human_time_diff' ) ) {
	function human_time_diff( $from, $to = 0 ) {
		return (int) round( abs( ( $to ? $to : time() ) - $from ) / 60 ) . ' mins';
	}
}

require_once __DIR__ . '/../includes/class-fahrzeugsync-status.php';

$now   = 1800000000;
$ok    = array(
	'time'    => '2026-07-31 10:00:00',
	'seen'    => 12,
	'failed'  => 0,
	'pending' => 0,
);
$fresh = $now - 60;
$old   = $now - Fahrzeugsync_Status::STALE_AFTER - 60;

/**
 * @param bool  $configured
 * @param bool  $running
 * @param array $last
 * @param int   $ts
 * @return string
 */
function level( $configured, $running, $last, $ts ) {
	return Fahrzeugsync_Status::level( $configured, $running, $last, $ts, 1800000000 );
}

fahrzeugsync_section( 'Level: precedence' );

fahrzeugsync_assert(
	'missing credentials outrank everything else',
	Fahrzeugsync_Status::UNCONFIGURED,
	level( false, true, $ok, $fresh )
);
fahrzeugsync_assert(
	'a running import outranks a stale timestamp',
	Fahrzeugsync_Status::RUNNING,
	level( true, true, $ok, $old )
);
fahrzeugsync_assert(
	'configured but never run',
	Fahrzeugsync_Status::NEVER,
	level( true, false, array(), 0 )
);
fahrzeugsync_assert(
	'a run without a usable timestamp counts as never',
	Fahrzeugsync_Status::NEVER,
	level( true, false, $ok, 0 )
);
fahrzeugsync_assert(
	'a run older than the window is stale',
	Fahrzeugsync_Status::STALE,
	level( true, false, $ok, $old )
);
fahrzeugsync_assert(
	'a stale run outranks its own failures',
	Fahrzeugsync_Status::STALE,
	level( true, false, array( 'failed' => 3 ), $old )
);
fahrzeugsync_assert(
	'a fresh run with failures',
	Fahrzeugsync_Status::FAILED,
	level( true, false, array( 'failed' => 3 ), $fresh )
);
fahrzeugsync_assert(
	'a fresh, clean run',
	Fahrzeugsync_Status::OK,
	level( true, false, $ok, $fresh )
);

fahrzeugsync_assert(
	'a pass that left vehicles for the next is not in sync yet',
	Fahrzeugsync_Status::CATCHING_UP,
	level(
		true,
		false,
		array(
			'failed'  => 0,
			'pending' => 60,
		),
		$fresh
	)
);
fahrzeugsync_assert(
	'failures still outrank a backlog',
	Fahrzeugsync_Status::FAILED,
	level(
		true,
		false,
		array(
			'failed'  => 1,
			'pending' => 60,
		),
		$fresh
	)
);
fahrzeugsync_assert( 'catching up is informational', 'info', Fahrzeugsync_Status::severity( Fahrzeugsync_Status::CATCHING_UP ) );
fahrzeugsync_assert( 'and nobody is alerted over it', false, Fahrzeugsync_Status::is_actionable( Fahrzeugsync_Status::CATCHING_UP ) );
fahrzeugsync_assert_contains( 'the explanation names the backlog', '60 vehicles are still to be processed', Fahrzeugsync_Status::explanation( Fahrzeugsync_Status::CATCHING_UP, 60 ) );

fahrzeugsync_section( 'Level: the edge of the stale window' );

fahrzeugsync_assert(
	'exactly at the boundary is not yet stale',
	Fahrzeugsync_Status::OK,
	level( true, false, $ok, $now - Fahrzeugsync_Status::STALE_AFTER )
);
fahrzeugsync_assert(
	'one second past it is',
	Fahrzeugsync_Status::STALE,
	level( true, false, $ok, $now - Fahrzeugsync_Status::STALE_AFTER - 1 )
);

fahrzeugsync_section( 'Severity' );

fahrzeugsync_assert( 'missing credentials are an error', 'error', Fahrzeugsync_Status::severity( Fahrzeugsync_Status::UNCONFIGURED ) );
fahrzeugsync_assert( 'a running import is informational', 'info', Fahrzeugsync_Status::severity( Fahrzeugsync_Status::RUNNING ) );
fahrzeugsync_assert( 'a healthy sync', 'ok', Fahrzeugsync_Status::severity( Fahrzeugsync_Status::OK ) );
fahrzeugsync_assert( 'stale is a warning', 'warning', Fahrzeugsync_Status::severity( Fahrzeugsync_Status::STALE ) );
fahrzeugsync_assert( 'failures are a warning', 'warning', Fahrzeugsync_Status::severity( Fahrzeugsync_Status::FAILED ) );
fahrzeugsync_assert( 'never run is a warning', 'warning', Fahrzeugsync_Status::severity( Fahrzeugsync_Status::NEVER ) );

fahrzeugsync_section( 'Worth interrupting somebody over' );

fahrzeugsync_assert( 'missing credentials', true, Fahrzeugsync_Status::is_actionable( Fahrzeugsync_Status::UNCONFIGURED ) );
fahrzeugsync_assert( 'stale', true, Fahrzeugsync_Status::is_actionable( Fahrzeugsync_Status::STALE ) );
fahrzeugsync_assert( 'failures', true, Fahrzeugsync_Status::is_actionable( Fahrzeugsync_Status::FAILED ) );
fahrzeugsync_assert( 'a healthy sync is not', false, Fahrzeugsync_Status::is_actionable( Fahrzeugsync_Status::OK ) );
fahrzeugsync_assert( 'a running import is not', false, Fahrzeugsync_Status::is_actionable( Fahrzeugsync_Status::RUNNING ) );
fahrzeugsync_assert(
	'waiting for the first run is not - the checklist covers it',
	false,
	Fahrzeugsync_Status::is_actionable( Fahrzeugsync_Status::NEVER )
);

fahrzeugsync_section( 'Every level has words to go with it' );

foreach ( array(
	Fahrzeugsync_Status::UNCONFIGURED,
	Fahrzeugsync_Status::RUNNING,
	Fahrzeugsync_Status::NEVER,
	Fahrzeugsync_Status::STALE,
	Fahrzeugsync_Status::FAILED,
	Fahrzeugsync_Status::OK,
) as $level ) {
	$label       = Fahrzeugsync_Status::label( $level );
	$explanation = Fahrzeugsync_Status::explanation( $level );

	fahrzeugsync_assert( 'label for ' . $level, true, '' !== $label && $label !== $level );
	fahrzeugsync_assert( 'explanation for ' . $level, true, '' !== $explanation );
}

fahrzeugsync_section( 'Times are read in the site format, not in the storage format' );

$stamp = Fahrzeugsync_Status::timestamp( '2026-07-31 11:38:12' );

fahrzeugsync_assert( 'MySQL time to timestamp', 1785497892, $stamp );
fahrzeugsync_assert( 'nothing stored', 0, Fahrzeugsync_Status::timestamp( '' ) );
fahrzeugsync_assert( 'the site date format', '31. July 2026 at 11:38', Fahrzeugsync_Status::local_time( $stamp ) );
fahrzeugsync_assert( 'no timestamp, no date', '—', Fahrzeugsync_Status::local_time( 0 ) );
fahrzeugsync_assert_contains( 'ISO 8601 for the attribute', '2026-07-31T11:38:12', Fahrzeugsync_Status::iso_time( $stamp ) );
fahrzeugsync_assert( 'without a timestamp there is no attribute', '', Fahrzeugsync_Status::iso_time( 0 ) );

fahrzeugsync_assert_contains( 'a past run reads as elapsed', 'ago', Fahrzeugsync_Status::relative_time( time() - 600 ) );
fahrzeugsync_assert_contains( 'a coming run reads as remaining', 'in ', Fahrzeugsync_Status::relative_time( time() + 600 ) );
fahrzeugsync_assert( 'nothing to relate to', '', Fahrzeugsync_Status::relative_time( 0 ) );

fahrzeugsync_section( 'A connection test counts as tested, whether or not a sync has run' );

$GLOBALS['fahrzeugsync_test_options'] = array();
fahrzeugsync_assert( 'nothing tried yet', false, Fahrzeugsync_Status::tested() );

$GLOBALS['fahrzeugsync_test_options'][ Fahrzeugsync_Status::OPT_LAST_TEST ] = array(
	'time' => '2026-07-31 10:00:00',
	'ok'   => false,
);
fahrzeugsync_assert( 'a failed test does not count', false, Fahrzeugsync_Status::tested() );

$GLOBALS['fahrzeugsync_test_options'][ Fahrzeugsync_Status::OPT_LAST_TEST ]['ok'] = true;
fahrzeugsync_assert( 'a passing test counts', true, Fahrzeugsync_Status::tested() );

$GLOBALS['fahrzeugsync_test_options'] = array( Fahrzeugsync_Importer::OPT_LAST_RUN => $ok );
fahrzeugsync_assert( 'so does a sync that has run', true, Fahrzeugsync_Status::tested() );

fahrzeugsync_section( 'An aborted run and a slow schedule' );

$fahrzeugsync_now     = 1800000000;
$fahrzeugsync_aborted = array(
	'failed' => 0,
	'error'  => 'mobile.de responded with HTTP 401.',
);

fahrzeugsync_assert( 'an aborted run has a level of its own', Fahrzeugsync_Status::ABORTED, Fahrzeugsync_Status::level( true, false, $fahrzeugsync_aborted, $fahrzeugsync_now - 60, $fahrzeugsync_now ) );
fahrzeugsync_assert( 'and counts as an error', 'error', Fahrzeugsync_Status::severity( Fahrzeugsync_Status::ABORTED ) );
fahrzeugsync_assert( 'it is something to act on', true, Fahrzeugsync_Status::is_actionable( Fahrzeugsync_Status::ABORTED ) );
fahrzeugsync_assert( 'the summary is the reason', 'mobile.de responded with HTTP 401.', Fahrzeugsync_Status::summarise( $fahrzeugsync_aborted ) );

fahrzeugsync_assert( 'twelve hours is overdue on the default threshold', Fahrzeugsync_Status::STALE, Fahrzeugsync_Status::level( true, false, array( 'failed' => 0 ), $fahrzeugsync_now - 43200, $fahrzeugsync_now ) );
fahrzeugsync_assert( 'and not on a site that syncs once a day', Fahrzeugsync_Status::OK, Fahrzeugsync_Status::level( true, false, array( 'failed' => 0 ), $fahrzeugsync_now - 43200, $fahrzeugsync_now, 172800 ) );

fahrzeugsync_result();
