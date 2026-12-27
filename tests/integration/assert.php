<?php

$GLOBALS['fahrzeugsync_it_failures'] = array();

/**
 * @param string $label
 * @param bool   $condition
 * @param string $detail
 */
function fahrzeugsync_it_ok( $label, $condition, $detail = '' ) {
	if ( $condition ) {
		WP_CLI::log( '   ok    ' . $label );
		return;
	}

	$GLOBALS['fahrzeugsync_it_failures'][] = $label . ( '' !== $detail ? ' - ' . $detail : '' );
	WP_CLI::log( '   FAIL  ' . $label . ( '' !== $detail ? ' - ' . $detail : '' ) );
}

/**
 * @param string $label
 * @param mixed  $expected
 * @param mixed  $actual
 */
function fahrzeugsync_it_same( $label, $expected, $actual ) {
	fahrzeugsync_it_ok(
		$label,
		$expected === $actual,
		'expected ' . wp_json_encode( $expected ) . ', got ' . wp_json_encode( $actual )
	);
}

/**
 * @param string $status
 * @return array
 */
function fahrzeugsync_it_posts( $status = 'publish' ) {
	$found = array();

	$posts = get_posts(
		array(
			'post_type'   => FAHRZEUGSYNC_CPT,
			'post_status' => $status,
			'numberposts' => 50,
			'orderby'     => 'ID',
			'order'       => 'ASC',
		)
	);

	foreach ( $posts as $post ) {
		$found[ (string) get_post_meta( $post->ID, Fahrzeugsync_Importer::META_AD_ID, true ) ] = $post;
	}

	return $found;
}

/**
 * @param int $post_id
 * @return int[]
 */
function fahrzeugsync_it_attachment_ids( $post_id ) {
	$ids = array();
	foreach ( get_attached_media( 'image', $post_id ) as $attachment ) {
		$ids[] = (int) $attachment->ID;
	}
	sort( $ids );

	return $ids;
}

/** @return array */
function fahrzeugsync_it_snapshot() {
	$file = rtrim( (string) getenv( 'FAHRZEUGSYNC_MOCK_STATE' ), '/' ) . '/snapshot.json';
	if ( ! is_readable( $file ) ) {
		return array();
	}

	$data = json_decode( (string) file_get_contents( $file ), true );

	return is_array( $data ) ? $data : array();
}

/** @param array $data */
function fahrzeugsync_it_write_snapshot( array $data ) {
	$file = rtrim( (string) getenv( 'FAHRZEUGSYNC_MOCK_STATE' ), '/' ) . '/snapshot.json';
	file_put_contents( $file, wp_json_encode( $data ) );
}

/** @return string */
function fahrzeugsync_it_german() {
	return 'de_DE';
}

/**
 * @param string $key
 * @return mixed
 */
function fahrzeugsync_it_last_run( $key ) {
	$last = get_option( Fahrzeugsync_Importer::OPT_LAST_RUN, array() );

	return isset( $last[ $key ] ) ? $last[ $key ] : null;
}

$fahrzeugsync_it_phase = (string) getenv( 'FAHRZEUGSYNC_IT_PHASE' );

WP_CLI::log( '-- assertions: ' . $fahrzeugsync_it_phase );

if ( 'unconfigured' === $fahrzeugsync_it_phase ) {
	$status = Fahrzeugsync_Status::get();

	fahrzeugsync_it_same( 'level', Fahrzeugsync_Status::UNCONFIGURED, $status['level'] );
	fahrzeugsync_it_same( 'not configured', false, $status['configured'] );
	fahrzeugsync_it_same( 'nothing imported yet', 0, $status['count'] );
	fahrzeugsync_it_same( 'no incremental state', false, $status['incremental'] );
	fahrzeugsync_it_ok( 'the state asks to be acted on', Fahrzeugsync_Status::is_actionable( $status['level'] ) );
	fahrzeugsync_it_ok( 'sync event scheduled by activation', false !== wp_next_scheduled( FAHRZEUGSYNC_CRON_HOOK ) );
} elseif ( 'full-sync' === $fahrzeugsync_it_phase ) {
	$published = fahrzeugsync_it_posts();

	fahrzeugsync_it_same( 'two vehicles published', 2, count( $published ) );
	fahrzeugsync_it_ok( 'ad 424776053 has a post', isset( $published['424776053'] ) );
	fahrzeugsync_it_ok( 'ad 427312402 has a post', isset( $published['427312402'] ) );

	if ( isset( $published['424776053'] ) && isset( $published['427312402'] ) ) {
		$rover = $published['424776053'];
		$volvo = $published['427312402'];

		fahrzeugsync_it_same( 'make resolved through refdata', 'Land Rover Defender 90 Standheizung Kamera LED Recaro', $rover->post_title );
		fahrzeugsync_it_same( 'second title stays independent', 'Volvo V90 Kombi Navi Leder LED Kamera 1.Hand AHK', $volvo->post_title );

		fahrzeugsync_it_same( 'modification date stored', '2026-07-28T18:29:13+02:00', get_post_meta( $rover->ID, Fahrzeugsync_Importer::META_MODIFIED, true ) );
		fahrzeugsync_it_ok( 'content hash stored', '' !== (string) get_post_meta( $rover->ID, Fahrzeugsync_Importer::META_HASH, true ) );

		fahrzeugsync_it_same( 'fuel label from refdata', 'Diesel', get_post_meta( $rover->ID, 'fuel', true ) );
		fahrzeugsync_it_same( 'gearbox label from refdata', 'Manual', get_post_meta( $rover->ID, 'gearbox', true ) );
		fahrzeugsync_it_same( 'category label from refdata', 'Off-Road/Pick-up', get_post_meta( $rover->ID, 'category', true ) );
		fahrzeugsync_it_same( 'price formatted', '42,999', get_post_meta( $rover->ID, 'price', true ) );
		fahrzeugsync_it_same( 'mileage formatted', '129,000', get_post_meta( $rover->ID, 'mileage', true ) );
		fahrzeugsync_it_same( 'previous owners from the second ad', '1', get_post_meta( $volvo->ID, 'owners', true ) );

		fahrzeugsync_it_same( 'seller name comes from the detail call', 'Musterhaendler GmbH', get_post_meta( $rover->ID, 'seller', true ) );
		fahrzeugsync_it_ok( 'post content filled from the detail call', false !== strpos( $rover->post_content, 'intercooler' ) );
		fahrzeugsync_it_ok(
			'CREOLE markup rendered to HTML',
			false !== strpos( (string) get_post_meta( $rover->ID, 'enriched_description', true ), '<strong>' )
		);
		fahrzeugsync_it_ok(
			'list markup rendered for the second ad',
			false !== strpos( (string) get_post_meta( $volvo->ID, 'enriched_description', true ), '<li>' )
		);

		$rover_images = fahrzeugsync_it_attachment_ids( $rover->ID );
		$volvo_images = fahrzeugsync_it_attachment_ids( $volvo->ID );

		fahrzeugsync_it_same( 'both images of the first ad imported', 2, count( $rover_images ) );
		fahrzeugsync_it_same( 'both images of the second ad imported', 2, count( $volvo_images ) );

		fahrzeugsync_it_same(
			'image hashes recorded in order',
			array( '99c3997d960b89eae1b66fb104c8d8a2', '626f22c8cd526fa930ad9542eb510f85' ),
			get_post_meta( $rover->ID, Fahrzeugsync_Images::META_LIST, true )
		);

		fahrzeugsync_it_ok( 'featured image set', in_array( (int) get_post_thumbnail_id( $rover->ID ), $rover_images, true ) );

		$thumb_file = get_attached_file( (int) get_post_thumbnail_id( $rover->ID ) );
		fahrzeugsync_it_ok( 'image file written to the uploads folder', $thumb_file && file_exists( $thumb_file ) && filesize( $thumb_file ) > 0, (string) $thumb_file );

		$meta = wp_get_attachment_metadata( (int) get_post_thumbnail_id( $rover->ID ) );
		fahrzeugsync_it_same( 'attachment metadata generated', 160, isset( $meta['width'] ) ? (int) $meta['width'] : 0 );

		fahrzeugsync_it_write_snapshot(
			array(
				'posts'  => array(
					'424776053' => (int) $rover->ID,
					'427312402' => (int) $volvo->ID,
				),
				'images' => array(
					'424776053' => $rover_images,
					'427312402' => $volvo_images,
				),
			)
		);
	}

	fahrzeugsync_it_same( 'watermark advanced', '2026-07-28T20:06:51+00:00', (string) get_option( Fahrzeugsync_Importer::OPT_WATERMARK, '' ) );
	fahrzeugsync_it_same( 'run reported as full', true, fahrzeugsync_it_last_run( 'full' ) );
	fahrzeugsync_it_same( 'two vehicles seen', 2, fahrzeugsync_it_last_run( 'seen' ) );
	fahrzeugsync_it_same( 'two vehicles created', 2, fahrzeugsync_it_last_run( 'created' ) );
	fahrzeugsync_it_same( 'four images counted', 4, fahrzeugsync_it_last_run( 'images' ) );
	fahrzeugsync_it_same( 'nothing failed', 0, fahrzeugsync_it_last_run( 'failed' ) );

	fahrzeugsync_it_ok(
		'reference data cached in a transient',
		is_array( get_transient( Fahrzeugsync_Refdata::PREFIX . 'en_' . md5( 'fuels' ) ) )
	);
	fahrzeugsync_it_ok( 'sync event scheduled by activation', false !== wp_next_scheduled( FAHRZEUGSYNC_CRON_HOOK ) );
	fahrzeugsync_it_ok( 'lock released', false === get_transient( Fahrzeugsync_Importer::LOCK ) );

	$status = Fahrzeugsync_Status::get();
	fahrzeugsync_it_same( 'status level', Fahrzeugsync_Status::OK, $status['level'] );
	fahrzeugsync_it_same( 'status counts the inventory', 2, $status['count'] );
	fahrzeugsync_it_same( 'status sees the watermark', true, $status['incremental'] );
	fahrzeugsync_it_same( 'status reports no run in flight', false, $status['running'] );
	fahrzeugsync_it_ok( 'status carries the next run', false !== $status['next'] );
	fahrzeugsync_it_ok( 'the state needs no action', ! Fahrzeugsync_Status::is_actionable( $status['level'] ) );
} elseif ( 'unchanged' === $fahrzeugsync_it_phase ) {
	$snapshot  = fahrzeugsync_it_snapshot();
	$published = fahrzeugsync_it_posts();

	fahrzeugsync_it_same( 'still two vehicles', 2, count( $published ) );
	fahrzeugsync_it_same( 'incremental pass', false, fahrzeugsync_it_last_run( 'full' ) );
	fahrzeugsync_it_same( 'only the ad above the watermark seen', 1, fahrzeugsync_it_last_run( 'seen' ) );
	fahrzeugsync_it_same( 'it was skipped', 1, fahrzeugsync_it_last_run( 'skipped' ) );
	fahrzeugsync_it_same( 'nothing created', 0, fahrzeugsync_it_last_run( 'created' ) );
	fahrzeugsync_it_same( 'nothing updated', 0, fahrzeugsync_it_last_run( 'updated' ) );
	fahrzeugsync_it_same( 'nothing removed', 0, fahrzeugsync_it_last_run( 'removed' ) );
	fahrzeugsync_it_same( 'no image re-downloaded', 0, fahrzeugsync_it_last_run( 'images' ) );

	foreach ( array( '424776053', '427312402' ) as $ad_id ) {
		fahrzeugsync_it_same(
			'post ' . $ad_id . ' kept its ID',
			isset( $snapshot['posts'][ $ad_id ] ) ? (int) $snapshot['posts'][ $ad_id ] : 0,
			isset( $published[ $ad_id ] ) ? (int) $published[ $ad_id ]->ID : 0
		);
		fahrzeugsync_it_same(
			'attachments of ' . $ad_id . ' untouched',
			isset( $snapshot['images'][ $ad_id ] ) ? $snapshot['images'][ $ad_id ] : array(),
			isset( $published[ $ad_id ] ) ? fahrzeugsync_it_attachment_ids( $published[ $ad_id ]->ID ) : array()
		);
	}
} elseif ( 'updated' === $fahrzeugsync_it_phase ) {
	$snapshot  = fahrzeugsync_it_snapshot();
	$published = fahrzeugsync_it_posts();

	fahrzeugsync_it_same( 'still two vehicles', 2, count( $published ) );
	fahrzeugsync_it_same( 'one vehicle updated', 1, fahrzeugsync_it_last_run( 'updated' ) );
	fahrzeugsync_it_same( 'nothing created', 0, fahrzeugsync_it_last_run( 'created' ) );

	if ( isset( $published['427312402'] ) ) {
		$volvo = $published['427312402'];

		fahrzeugsync_it_same(
			'the same post was reused',
			isset( $snapshot['posts']['427312402'] ) ? (int) $snapshot['posts']['427312402'] : 0,
			(int) $volvo->ID
		);
		fahrzeugsync_it_same( 'new title stored', 'Volvo V90 Facelift Edition', $volvo->post_title );
		fahrzeugsync_it_same( 'new modification date stored', '2026-07-29T09:00:00+02:00', get_post_meta( $volvo->ID, Fahrzeugsync_Importer::META_MODIFIED, true ) );
		fahrzeugsync_it_same(
			'unchanged images were not imported again',
			isset( $snapshot['images']['427312402'] ) ? $snapshot['images']['427312402'] : array(),
			fahrzeugsync_it_attachment_ids( $volvo->ID )
		);
	}

	fahrzeugsync_it_same( 'watermark followed the change', '2026-07-29T06:59:00+00:00', (string) get_option( Fahrzeugsync_Importer::OPT_WATERMARK, '' ) );
} elseif ( 'reloaded' === $fahrzeugsync_it_phase ) {
	$snapshot  = fahrzeugsync_it_snapshot();
	$published = fahrzeugsync_it_posts();

	fahrzeugsync_it_same( 'still two vehicles', 2, count( $published ) );

	if ( isset( $published['424776053'] ) ) {
		$rover = $published['424776053'];

		fahrzeugsync_it_same(
			'the same post was reused',
			isset( $snapshot['posts']['424776053'] ) ? (int) $snapshot['posts']['424776053'] : 0,
			(int) $rover->ID
		);
		fahrzeugsync_it_same( 'the freshly read title landed', 'Land Rover Defender 90 Works V8', $rover->post_title );
		fahrzeugsync_it_same( 'the detail fields survived', 'Musterhaendler GmbH', get_post_meta( $rover->ID, 'seller', true ) );
		fahrzeugsync_it_same(
			'unchanged images were not imported again',
			isset( $snapshot['images']['424776053'] ) ? $snapshot['images']['424776053'] : array(),
			fahrzeugsync_it_attachment_ids( $rover->ID )
		);
	}

	fahrzeugsync_it_same(
		'the other vehicle was left alone',
		'Volvo V90 Facelift Edition',
		isset( $published['427312402'] ) ? $published['427312402']->post_title : ''
	);

	$log   = Fahrzeugsync_Log::entries();
	$first = is_array( $log ) && $log ? (string) $log[0]['message'] : '';
	fahrzeugsync_it_ok( 'the reload is in the log', false !== strpos( $first, 'Reloaded 424776053 on request' ), $first );

	fahrzeugsync_it_same( 'the run statistics were not touched', 1, fahrzeugsync_it_last_run( 'updated' ) );
} elseif ( 'removed' === $fahrzeugsync_it_phase ) {
	$snapshot  = fahrzeugsync_it_snapshot();
	$published = fahrzeugsync_it_posts();
	$trashed   = fahrzeugsync_it_posts( 'trash' );

	fahrzeugsync_it_same( 'one vehicle left', 1, count( $published ) );
	fahrzeugsync_it_ok( 'the remaining one is the first ad', isset( $published['424776053'] ) );
	fahrzeugsync_it_same(
		'it kept its ID',
		isset( $snapshot['posts']['424776053'] ) ? (int) $snapshot['posts']['424776053'] : 0,
		isset( $published['424776053'] ) ? (int) $published['424776053']->ID : 0
	);
	fahrzeugsync_it_ok( 'the withdrawn ad went to the trash', isset( $trashed['427312402'] ) );
	fahrzeugsync_it_same( 'one removal reported', 1, fahrzeugsync_it_last_run( 'removed' ) );
	fahrzeugsync_it_same( 'full pass reported', true, fahrzeugsync_it_last_run( 'full' ) );
	fahrzeugsync_it_same(
		'watermark recomputed from what is left',
		'2026-07-28T16:28:13+00:00',
		(string) get_option( Fahrzeugsync_Importer::OPT_WATERMARK, '' )
	);
} elseif ( 'api-error' === $fahrzeugsync_it_phase ) {
	$snapshot = fahrzeugsync_it_snapshot();

	fahrzeugsync_it_same( 'the surviving vehicle is still published', 1, count( fahrzeugsync_it_posts() ) );
	fahrzeugsync_it_same( 'the trashed one stayed in the trash', 1, count( fahrzeugsync_it_posts( 'trash' ) ) );
	fahrzeugsync_it_same( 'the watermark stays discarded, so the next run is the full one that was asked for', '', (string) get_option( Fahrzeugsync_Importer::OPT_WATERMARK, '' ) );

	$last = get_option( Fahrzeugsync_Importer::OPT_LAST_RUN, array() );
	fahrzeugsync_it_same( 'the aborted run is on record', true, is_array( $last ) && ! empty( $last['error'] ) );
	fahrzeugsync_it_same( 'and the status says so', Fahrzeugsync_Status::ABORTED, Fahrzeugsync_Status::get()['level'] );
	fahrzeugsync_it_same( 'lock released after the failure', false, get_transient( Fahrzeugsync_Importer::LOCK ) );

	$log   = Fahrzeugsync_Log::entries();
	$first = is_array( $log ) && $log ? (string) $log[0]['message'] : '';
	fahrzeugsync_it_ok( 'failure written to the log', false !== strpos( $first, 'HTTP 500' ), $first );

	fahrzeugsync_it_ok( 'snapshot still readable', isset( $snapshot['posts'] ) );
} elseif ( 'translation' === $fahrzeugsync_it_phase ) {
	$mofile = FAHRZEUGSYNC_DIR . 'languages/fahrzeugsync-de_DE.mo';

	fahrzeugsync_it_ok( 'the compiled catalogue ships', file_exists( $mofile ), $mofile );

	unload_textdomain( 'fahrzeugsync' );
	add_filter( 'locale', 'fahrzeugsync_it_german' );
	load_plugin_textdomain( 'fahrzeugsync', false, 'fahrzeugsync/languages' );

	fahrzeugsync_it_same( 'WordPress resolves the locale', 'de_DE', get_locale() );
	fahrzeugsync_it_same( 'post type label', 'Fahrzeuge', __( 'Vehicles', 'fahrzeugsync' ) );
	fahrzeugsync_it_same( 'settings screen title', 'Sync-Einstellungen', __( 'Sync Settings', 'fahrzeugsync' ) );
	fahrzeugsync_it_same( 'an untranslated string falls through', 'fahrzeugsync nonexistent', __( 'fahrzeugsync nonexistent', 'fahrzeugsync' ) );

	remove_filter( 'locale', 'fahrzeugsync_it_german' );
} elseif ( 'uninstalled' === $fahrzeugsync_it_phase ) {
	$active = (array) get_option( 'active_plugins', array() );
	fahrzeugsync_it_ok(
		'the plugin is deactivated',
		! in_array( 'fahrzeugsync/fahrzeugsync.php', $active, true )
	);

	foreach ( array( 'fahrzeugsync_settings', 'fahrzeugsync_last_run', 'fahrzeugsync_watermark', 'fahrzeugsync_log', 'fahrzeugsync_dashboard' ) as $option ) {
		fahrzeugsync_it_same( 'option ' . $option . ' removed', false, get_option( $option, false ) );
	}

	foreach ( array( 'fahrzeugsync_import_lock', 'fahrzeugsync_makes', 'fahrzeugsync_notices_probe' ) as $transient ) {
		fahrzeugsync_it_same( 'transient ' . $transient . ' removed', false, get_transient( $transient ) );
	}

	fahrzeugsync_it_same(
		'the reference data cache is gone',
		false,
		get_transient( 'fahrzeugsync_refdata_en_' . md5( 'fuels' ) )
	);

	$admin = get_user_by( 'login', 'admin' );
	fahrzeugsync_it_same(
		'the dismissed notice is forgotten',
		'',
		$admin ? (string) get_user_meta( $admin->ID, 'fahrzeugsync_dismissed', true ) : 'no admin user'
	);

	foreach ( array( 'fahrzeugsync_import_event', 'fahrzeugsync_full_sync_event' ) as $hook ) {
		fahrzeugsync_it_same( 'event ' . $hook . ' unscheduled', false, wp_next_scheduled( $hook ) );
	}

	$vehicles = get_posts(
		array(
			'post_type'   => 'fahrzeuge',
			'post_status' => 'publish',
			'numberposts' => 50,
		)
	);

	fahrzeugsync_it_same( 'the vehicles stayed', 1, count( $vehicles ) );
	fahrzeugsync_it_same(
		'with their meta',
		'424776053',
		$vehicles ? (string) get_post_meta( $vehicles[0]->ID, 'mobileAdId', true ) : ''
	);
	fahrzeugsync_it_ok(
		'and their images',
		$vehicles && count( get_attached_media( 'image', $vehicles[0]->ID ) ) > 0
	);
} else {
	WP_CLI::error( 'Unknown phase: ' . $fahrzeugsync_it_phase );
}

if ( $GLOBALS['fahrzeugsync_it_failures'] ) {
	WP_CLI::error( count( $GLOBALS['fahrzeugsync_it_failures'] ) . ' assertion(s) failed in phase ' . $fahrzeugsync_it_phase . '.' );
}

WP_CLI::success( 'Phase ' . $fahrzeugsync_it_phase . ' passed.' );
