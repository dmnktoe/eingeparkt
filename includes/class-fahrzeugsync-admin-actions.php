<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Admin_Actions {
	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'fahrzeugsync' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( Fahrzeugsync_Admin::NONCE );

		$action = isset( $_REQUEST['fahrzeugsync_action'] ) ? sanitize_key( wp_unslash( $_REQUEST['fahrzeugsync_action'] ) ) : '';

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( 'POST' !== $method && ! in_array( $action, array( 'sync', 'refresh', 'check-update', 'export-log' ), true ) ) {
			wp_die( esc_html__( 'This action must be submitted from its form.', 'fahrzeugsync' ), '', array( 'response' => 405 ) );
		}

		if ( 'export-log' === $action ) {
			self::export_log();
		}

		$handlers = array(
			'save'         => array( __CLASS__, 'do_save' ),
			'test'         => array( __CLASS__, 'do_test' ),
			'sync'         => array( __CLASS__, 'do_sync' ),
			'full'         => array( __CLASS__, 'do_full' ),
			'flush'        => array( __CLASS__, 'do_flush' ),
			'clear-log'    => array( __CLASS__, 'do_clear_log' ),
			'forget'       => array( __CLASS__, 'do_forget' ),
			'refresh'      => array( __CLASS__, 'do_refresh' ),
			'unlock'       => array( __CLASS__, 'do_unlock' ),
			'check-update' => array( __CLASS__, 'do_check_update' ),
			'test-mail'    => array( __CLASS__, 'do_test_mail' ),
			'clean-images' => array( __CLASS__, 'do_clean_images' ),
			'merchant-key' => array( __CLASS__, 'do_merchant_key' ),
		);

		if ( isset( $handlers[ $action ] ) ) {
			call_user_func( $handlers[ $action ] );
		}

		Fahrzeugsync_Admin_Notices::stash();
		wp_safe_redirect( self::redirect_target( $action ) );
		exit;
	}

	/**
	 * @param string $action
	 * @return string
	 */
	private static function redirect_target( $action ) {
		if ( 'check-update' === $action ) {
			return self_admin_url( 'update-core.php?force-check=1' );
		}

		if ( 'refresh' === $action ) {
			$referer = wp_get_referer();
			if ( $referer ) {
				return $referer;
			}

			return Fahrzeugsync_Status::list_url();
		}

		$tabs = array(
			'save'         => 'settings',
			'forget'       => 'settings',
			'test'         => 'tools',
			'sync'         => 'overview',
			'full'         => 'tools',
			'clear-log'    => 'tools',
			'flush'        => 'tools',
			'unlock'       => 'tools',
			'clean-images' => 'tools',
			'test-mail'    => 'enquiries',
			'merchant-key' => 'embed',
		);

		$tab = isset( $tabs[ $action ] ) ? $tabs[ $action ] : '';

		$submitted = isset( $_REQUEST['fahrzeugsync_tab'] ) ? sanitize_key( wp_unslash( $_REQUEST['fahrzeugsync_tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified in handle() before this runs.
		if ( array_key_exists( $submitted, Fahrzeugsync_Admin::tabs() ) ) {
			$tab = $submitted;
		}

		return Fahrzeugsync_Status::settings_url( $tab );
	}

	private static function do_save() {
		// phpcs:disable WordPress.Security.NonceVerification -- verified in handle() before this runs.
		$tab     = isset( $_POST['fahrzeugsync_tab'] ) ? sanitize_key( wp_unslash( $_POST['fahrzeugsync_tab'] ) ) : '';
		$forms   = Fahrzeugsync_Admin::forms();
		$request = wp_unslash( $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		if ( ! isset( $forms[ $tab ] ) ) {
			Fahrzeugsync_Admin_Notices::notice( 'error', __( 'Nothing was saved: the form did not specify which settings it contains.', 'fahrzeugsync' ) );

			return;
		}

		$before = array();
		foreach ( $forms[ $tab ] as $key ) {
			$before[ $key ] = Fahrzeugsync_Settings::get( $key );
		}

		$values = Fahrzeugsync_Settings::from_request( $forms[ $tab ], is_array( $request ) ? $request : array() );

		if ( isset( $values['seller_id'] ) ) {
			$mode = isset( $request['fahrzeugsync_seller_mode'] ) ? sanitize_key( (string) $request['fahrzeugsync_seller_mode'] ) : 'id';

			if ( 'dealer' === $mode ) {
				$values['seller_id'] = '';
			} else {
				$values['dealer'] = '';
			}
		}

		Fahrzeugsync_Settings::update( $values );

		self::after_save( $before );

		Fahrzeugsync_Admin_Notices::notice( 'success', __( 'Settings saved.', 'fahrzeugsync' ) );
	}

	/** @param array $before */
	private static function after_save( array $before ) {
		$changed = array();
		foreach ( $before as $key => $value ) {
			if ( (string) Fahrzeugsync_Settings::get( $key ) !== (string) $value ) {
				$changed[] = $key;
			}
		}

		if ( array_intersect( array( 'username', 'password', 'seller_id', 'dealer' ), $changed ) ) {
			delete_option( Fahrzeugsync_Status::OPT_LAST_TEST );
		}

		if ( in_array( 'interval', $changed, true ) ) {
			Fahrzeugsync_Plugin::resync_schedule();
		}

		if ( in_array( 'slug', $changed, true ) ) {
			delete_option( 'rewrite_rules' );
		}

		if ( array_key_exists( 'alerts_enabled', $before ) ) {
			if ( in_array( 'alerts_enabled', $changed, true ) && Fahrzeugsync_Alerts::enabled() ) {
				Fahrzeugsync_Alerts::forget();
			}

			Fahrzeugsync_Alerts::schedule();
		}
	}

	private static function do_forget() {
		Fahrzeugsync_Settings::update(
			array(
				'username'  => '',
				'password'  => '',
				'seller_id' => '',
				'dealer'    => '',
			)
		);

		delete_option( Fahrzeugsync_Status::OPT_LAST_TEST );

		Fahrzeugsync_Admin_Notices::notice( 'success', __( 'Credentials deleted. No vehicles will be imported until new credentials are saved.', 'fahrzeugsync' ) );
	}

	private static function do_unlock() {
		Fahrzeugsync_Importer::unlock();

		Fahrzeugsync_Admin_Notices::notice( 'success', __( 'The import lock has been released. You can start a new run.', 'fahrzeugsync' ) );
	}

	private static function do_test() {
		$result = self::test_result();

		Fahrzeugsync_Admin_Notices::notice( $result['ok'] ? 'success' : 'error', $result['message'] );
	}

	/** @return array{ok:bool,message:string} */
	public static function test_result() {
		$result = Fahrzeugsync_Settings::client()->search( 1, 1 );

		Fahrzeugsync_Status::record_test( ! is_wp_error( $result ) );

		if ( is_wp_error( $result ) ) {
			return array(
				'ok'      => false,
				'message' => sprintf(
					/* translators: %s: error message returned by the API. */
					__( 'Connection test failed: %s', 'fahrzeugsync' ),
					$result->get_error_message()
				),
			);
		}

		$message = sprintf(
			/* translators: %d: number of vehicles in the inventory. */
			__( 'Connection OK – %d vehicles in the inventory.', 'fahrzeugsync' ),
			$result['total']
		);

		if ( ! empty( $result['capped'] ) ) {
			$message .= ' ' . sprintf(
				/* translators: %d: maximum number of ads reachable through pagination. */
				__( 'Note: the API returns at most %d vehicles across paginated requests, so a reconciliation would be incomplete.', 'fahrzeugsync' ),
				Fahrzeugsync_Client::PAGINATION_CAP
			);
		}

		return array(
			'ok'      => true,
			'message' => $message,
		);
	}

	private static function do_sync() {
		$stats = self::run_pass( true );

		if ( is_wp_error( $stats ) ) {
			Fahrzeugsync_Admin_Notices::notice(
				'error',
				sprintf(
					/* translators: %s: error message from the import run. */
					__( 'Run failed: %s', 'fahrzeugsync' ),
					$stats->get_error_message()
				)
			);
			return;
		}

		$message = Fahrzeugsync_Status::summarise( $stats );

		if ( $stats['pending'] > 0 ) {
			$message .= ' ' . sprintf(
				/* translators: %d: number of vehicles still pending. */
				__( '%d vehicles pending. Processing will continue automatically.', 'fahrzeugsync' ),
				$stats['pending']
			);
		}

		Fahrzeugsync_Admin_Notices::notice( 'success', $message );
	}

	/**
	 * @param bool $full
	 * @param bool $reschedule
	 * @return array|WP_Error
	 */
	public static function run_pass( $full, $reschedule = true ) {
		@set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- disabled on many hosts, the failure is harmless.

		$importer = new Fahrzeugsync_Importer();
		$stats    = $importer->run(
			array(
				'full'       => (bool) $full,
				'reschedule' => (bool) $reschedule,
			)
		);

		Fahrzeugsync_Posts::flush_makes();

		return $stats;
	}

	private static function do_full() {
		delete_option( Fahrzeugsync_Importer::OPT_WATERMARK );

		Fahrzeugsync_Admin_Notices::notice(
			'success',
			__( 'Change marker reset. The next run reads the entire inventory and removes sold vehicles.', 'fahrzeugsync' )
		);
	}

	private static function do_flush() {
		Fahrzeugsync_Refdata::flush();
		Fahrzeugsync_Logos::flush();
		Fahrzeugsync_Posts::flush_makes();

		Fahrzeugsync_Admin_Notices::notice( 'success', __( 'Reference data reset. It will be retrieved again on the next run.', 'fahrzeugsync' ) );
	}

	private static function do_check_update() {
		Fahrzeugsync_Updater::flush();
		delete_site_transient( 'update_plugins' );
	}

	private static function do_test_mail() {
		$to   = Fahrzeugsync_Mail::test_recipients();
		$site = wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES );
		$list = implode( ', ', $to );

		$sent = Fahrzeugsync_Mail::send(
			$to,
			/* translators: %s: site name. */
			sprintf( __( '[%s] Test mail', 'fahrzeugsync' ), $site ),
			__( 'This is a test mail from the fahrzeugsync plugin. It was sent the same way as enquiries and sync alerts.', 'fahrzeugsync' )
		);

		if ( $sent ) {
			/* translators: %s: the addresses the test mail was sent to. */
			Fahrzeugsync_Admin_Notices::notice( 'success', sprintf( __( 'The test mail to %s has been handed over for delivery. If it does not arrive within a few minutes, please check the spam folder and the mail settings of the site.', 'fahrzeugsync' ), $list ) );

			return;
		}

		/* translators: %s: the addresses the test mail was meant for. */
		Fahrzeugsync_Admin_Notices::notice( 'error', sprintf( __( 'WordPress could not send the test mail to %s.', 'fahrzeugsync' ), $list ) );
	}

	private static function do_clean_images() {
		$deleted = Fahrzeugsync_Images::delete_orphans();

		Fahrzeugsync_Admin_Notices::notice(
			'success',
			sprintf(
				/* translators: %d: number of pictures deleted. */
				_n( '%d unused vehicle picture deleted.', '%d unused vehicle pictures deleted.', $deleted, 'fahrzeugsync' ),
				$deleted
			)
		);
	}

	private static function do_merchant_key() {
		Fahrzeugsync_Settings::update( array( 'merchant_key' => '' ) );
		Fahrzeugsync_Merchant::key();

		Fahrzeugsync_Admin_Notices::notice( 'success', __( 'The feed has a new address. Enter it in Merchant Center; the old one no longer works.', 'fahrzeugsync' ) );
	}

	private static function do_clear_log() {
		Fahrzeugsync_Log::clear();

		Fahrzeugsync_Admin_Notices::notice( 'success', __( 'Log cleared.', 'fahrzeugsync' ) );
	}

	private static function do_refresh() {
		$post_id = isset( $_REQUEST['post'] ) ? (int) $_REQUEST['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification -- verified in handle() before this runs.

		if ( ! $post_id || FAHRZEUGSYNC_CPT !== get_post_type( $post_id ) ) {
			Fahrzeugsync_Admin_Notices::notice( 'error', __( 'This entry is not a vehicle.', 'fahrzeugsync' ) );
			return;
		}

		$ad_id = (string) get_post_meta( $post_id, Fahrzeugsync_Importer::META_AD_ID, true );
		if ( '' === $ad_id ) {
			Fahrzeugsync_Admin_Notices::notice( 'error', __( 'This vehicle has no mobile.de ad ID and cannot be reloaded.', 'fahrzeugsync' ) );
			return;
		}

		delete_post_meta( $post_id, Fahrzeugsync_Importer::META_HASH );
		delete_post_meta( $post_id, Fahrzeugsync_Images::META_LIST );

		$importer = new Fahrzeugsync_Importer();
		$result   = $importer->refresh( $ad_id );

		if ( is_wp_error( $result ) ) {
			Fahrzeugsync_Admin_Notices::notice(
				'error',
				sprintf(
					/* translators: %s: error message from the API. */
					__( 'Reload failed: %s', 'fahrzeugsync' ),
					$result->get_error_message()
				)
			);
			return;
		}

		Fahrzeugsync_Posts::flush_makes();

		Fahrzeugsync_Admin_Notices::notice(
			'success',
			sprintf(
				/* translators: %s: the vehicle title. */
				__( '“%s” was read again from mobile.de.', 'fahrzeugsync' ),
				get_the_title( $post_id )
			)
		);
	}

	private static function export_log() {
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="fahrzeugsync-log.txt"' );

		foreach ( Fahrzeugsync_Log::entries() as $entry ) {
			echo Fahrzeugsync_Log::line( $entry ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text/plain, sent as an attachment.
		}

		exit;
	}
}
