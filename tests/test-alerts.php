<?php

require_once __DIR__ . '/bootstrap.php';

define( 'FAHRZEUGSYNC_CPT', 'fahrzeuge' );

class Fahrzeugsync_Status {
	const FAILED  = 'failed';
	const ABORTED = 'aborted';
	const STALE   = 'stale';
	const OK      = 'ok';
	const NEVER   = 'never';

	/**
	 * @param array $stats
	 * @return string
	 */
	public static function summarise( array $stats ) {
		return sprintf(
			'%d seen, %d created, %d failed',
			isset( $stats['seen'] ) ? (int) $stats['seen'] : 0,
			isset( $stats['created'] ) ? (int) $stats['created'] : 0,
			isset( $stats['failed'] ) ? (int) $stats['failed'] : 0
		);
	}

	/**
	 * @param int $timestamp
	 * @return string
	 */
	public static function local_time( $timestamp ) {
		return gmdate( 'Y-m-d H:i', (int) $timestamp );
	}
}

require_once __DIR__ . '/../includes/class-fahrzeugsync-log.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-alerts.php';

$hour = 3600;
$now  = 1786000000;

fahrzeugsync_section( 'When an e-mail is due' );

fahrzeugsync_assert(
	'a failed run with nothing reported yet',
	Fahrzeugsync_Alerts::PROBLEM,
	Fahrzeugsync_Alerts::decide( Fahrzeugsync_Status::FAILED, array(), $now, 6 * $hour )
);

fahrzeugsync_assert(
	'the same failure an hour later is not reported again',
	'',
	Fahrzeugsync_Alerts::decide(
		Fahrzeugsync_Status::FAILED,
		array(
			'level' => Fahrzeugsync_Status::FAILED,
			'time'  => $now - $hour,
		),
		$now,
		6 * $hour
	)
);

fahrzeugsync_assert(
	'once the cooldown has passed, it is',
	Fahrzeugsync_Alerts::PROBLEM,
	Fahrzeugsync_Alerts::decide(
		Fahrzeugsync_Status::FAILED,
		array(
			'level' => Fahrzeugsync_Status::FAILED,
			'time'  => $now - 6 * $hour,
		),
		$now,
		6 * $hour
	)
);

fahrzeugsync_assert(
	'a different problem does not wait for the cooldown',
	Fahrzeugsync_Alerts::PROBLEM,
	Fahrzeugsync_Alerts::decide(
		Fahrzeugsync_Status::STALE,
		array(
			'level' => Fahrzeugsync_Status::FAILED,
			'time'  => $now - 60,
		),
		$now,
		6 * $hour
	)
);

fahrzeugsync_section( 'When it is over' );

fahrzeugsync_assert(
	'a recovery is reported straight away',
	Fahrzeugsync_Alerts::RECOVERY,
	Fahrzeugsync_Alerts::decide(
		Fahrzeugsync_Status::OK,
		array(
			'level' => Fahrzeugsync_Status::FAILED,
			'time'  => $now - 60,
		),
		$now,
		6 * $hour
	)
);

fahrzeugsync_assert(
	'but only once',
	'',
	Fahrzeugsync_Alerts::decide(
		Fahrzeugsync_Status::OK,
		array(
			'level' => Fahrzeugsync_Status::OK,
			'time'  => $now - 60,
		),
		$now,
		6 * $hour
	)
);

fahrzeugsync_section( 'What is not worth an e-mail' );

fahrzeugsync_assert(
	'a healthy sync nobody was warned about',
	'',
	Fahrzeugsync_Alerts::decide( Fahrzeugsync_Status::OK, array(), $now, 6 * $hour )
);

fahrzeugsync_assert(
	'a plugin nobody has set up yet',
	'',
	Fahrzeugsync_Alerts::decide( 'unconfigured', array(), $now, 6 * $hour )
);

fahrzeugsync_assert(
	'and a first run that has not happened yet',
	'',
	Fahrzeugsync_Alerts::decide( Fahrzeugsync_Status::NEVER, array(), $now, 6 * $hour )
);

fahrzeugsync_section( 'The e-mail itself' );

$status = array(
	'level'       => Fahrzeugsync_Status::FAILED,
	'label'       => 'Last run had failures',
	'explanation' => 'Some vehicles could not be processed in the last run.',
	'count'       => 42,
	'last'        => array(
		'seen'    => 44,
		'created' => 0,
		'failed'  => 2,
	),
	'last_ts'     => $now - 900,
	'next'        => $now + 900,
);

$log = array(
	array(
		'time'    => '2026-08-08 09:00:00',
		'message' => 'Image could not be downloaded.',
	),
	array(
		'time'    => '2026-08-08 08:45:00',
		'message' => 'Changes sync: 44 seen.',
	),
);

$mail = Fahrzeugsync_Alerts::compose(
	Fahrzeugsync_Alerts::PROBLEM,
	$status,
	$log,
	'Autohaus Example',
	'https://example.invalid/wp-admin/'
);

fahrzeugsync_assert( 'the subject says which site and what', '[Autohaus Example] Vehicle sync: Last run had failures', $mail['subject'] );
fahrzeugsync_assert_contains( 'the body explains it', 'Some vehicles could not be processed', $mail['body'] );
fahrzeugsync_assert_contains( 'and says how large the inventory is', '42', $mail['body'] );
fahrzeugsync_assert_contains( 'and summarises the run', '44 seen', $mail['body'] );
fahrzeugsync_assert_contains( 'and carries the log', 'Image could not be downloaded.', $mail['body'] );
fahrzeugsync_assert_contains( 'and links to the screen that shows it', 'https://example.invalid/wp-admin/', $mail['body'] );

$recovery = Fahrzeugsync_Alerts::compose(
	Fahrzeugsync_Alerts::RECOVERY,
	array(
		'level' => Fahrzeugsync_Status::OK,
		'label' => 'Up to date',
		'count' => 42,
	),
	array(),
	'Autohaus Example',
	'https://example.invalid/wp-admin/'
);

fahrzeugsync_assert( 'a recovery reads as good news', '[Autohaus Example] The vehicle sync is working again', $recovery['subject'] );
fahrzeugsync_assert( 'and carries no log section it does not have', false, strpos( $recovery['body'], 'From the log' ) );

fahrzeugsync_section( 'The weekly summary' );

$weekly = Fahrzeugsync_Alerts::compose_summary( $status, 'Autohaus Example', 'https://example.invalid/wp-admin/' );

fahrzeugsync_assert( 'it says what it is', '[Autohaus Example] Vehicle sync: weekly summary', $weekly['subject'] );
fahrzeugsync_assert_contains( 'it states the inventory', '42', $weekly['body'] );
fahrzeugsync_assert_contains( 'and when the next run is due', 'Next run', $weekly['body'] );

fahrzeugsync_result();
