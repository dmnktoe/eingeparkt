<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Admin_Notices {
	const NOTICES   = 'fahrzeugsync_notices_';
	const DISMISSED = 'fahrzeugsync_dismissed';

	/** @var array<int, array{type:string,message:string}> */
	private static $notices = array();

	/**
	 * @param string $type
	 * @param string $message
	 */
	public static function notice( $type, $message ) {
		self::$notices[] = array(
			'type'    => $type,
			'message' => $message,
		);
	}

	public static function stash() {
		if ( ! self::$notices ) {
			return;
		}

		set_transient( self::NOTICES . get_current_user_id(), self::$notices, 60 );
	}

	/** @return array<int, array{type:string,message:string}> */
	private static function take() {
		$key     = self::NOTICES . get_current_user_id();
		$stashed = get_transient( $key );
		$stashed = is_array( $stashed ) ? $stashed : array();

		if ( $stashed ) {
			delete_transient( $key );
		}

		return $stashed;
	}

	public static function render_notices() {
		foreach ( self::take() as $notice ) {
			printf(
				'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
				esc_attr( $notice['type'] ),
				wp_kses_post( $notice['message'] )
			);
		}
	}

	public static function global_notice() {
		if ( Fahrzeugsync_Admin::on_page() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && FAHRZEUGSYNC_CPT === $screen->post_type ) {
			self::render_notices();
		}

		$status = Fahrzeugsync_Status::get();
		if ( ! Fahrzeugsync_Status::is_actionable( $status['level'] ) ) {
			if ( '' !== (string) get_user_meta( get_current_user_id(), self::DISMISSED, true ) && Fahrzeugsync_Status::RUNNING !== $status['level'] ) {
				delete_user_meta( get_current_user_id(), self::DISMISSED );
			}

			return;
		}

		if ( (string) get_user_meta( get_current_user_id(), self::DISMISSED, true ) === $status['level'] ) {
			return;
		}

		printf(
			'<div class="notice notice-%s is-dismissible fahrzeugsync-global-notice" data-fahrzeugsync-level="%s"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
			esc_attr( 'error' === $status['severity'] ? 'error' : 'warning' ),
			esc_attr( $status['level'] ),
			esc_html__( 'fahrzeugsync:', 'fahrzeugsync' ),
			esc_html( $status['explanation'] ),
			esc_url( Fahrzeugsync_Status::settings_url( Fahrzeugsync_Status::UNCONFIGURED === $status['level'] ? 'connection' : 'status' ) ),
			esc_html__( 'Open settings', 'fahrzeugsync' )
		);
	}
}
