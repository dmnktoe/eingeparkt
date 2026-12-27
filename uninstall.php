<?php

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'fahrzeugsync_settings' );
delete_option( 'fahrzeugsync_last_run' );
delete_option( 'fahrzeugsync_last_test' );
delete_option( 'fahrzeugsync_watermark' );
delete_option( 'fahrzeugsync_mapping_version' );
delete_option( 'fahrzeugsync_log' );
delete_option( 'fahrzeugsync_dashboard' );
delete_option( 'fahrzeugsync_last_alert' );
delete_option( 'fahrzeugsync_mail_failure' );
delete_option( 'fahrzeugsync_facet_version' );
delete_option( 'fahrzeugsync_challenge_key' );

wp_clear_scheduled_hook( 'fahrzeugsync_import_event' );
wp_clear_scheduled_hook( 'fahrzeugsync_import_followup' );
wp_clear_scheduled_hook( 'fahrzeugsync_full_sync_event' );
wp_clear_scheduled_hook( 'fahrzeugsync_alert_event' );
wp_clear_scheduled_hook( 'fahrzeugsync_alert_weekly_event' );

delete_transient( 'fahrzeugsync_import_lock' );
delete_transient( 'fahrzeugsync_makes' );
delete_transient( 'fahrzeugsync_merchant' );
delete_site_transient( 'fahrzeugsync_release' );

delete_metadata( 'user', 0, 'fahrzeugsync_dismissed', '', true );

global $wpdb;
foreach ( array(
	'_transient_fahrzeugsync_refdata_',
	'_transient_timeout_fahrzeugsync_refdata_',
	'_transient_fahrzeugsync_notices_',
	'_transient_timeout_fahrzeugsync_notices_',
	'_transient_fahrzeugsync_facet_',
	'_transient_timeout_fahrzeugsync_facet_',
	'_transient_fahrzeugsync_lead_',
	'_transient_timeout_fahrzeugsync_lead_',
	'_transient_fahrzeugsync_pow_used_',
	'_transient_timeout_fahrzeugsync_pow_used_',
) as $prefix ) {
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( $prefix ) . '%'
		)
	);
}
