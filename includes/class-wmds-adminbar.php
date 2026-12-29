<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Adminbar {
	const ID = 'wmds';

	public static function init() {
		add_action( 'admin_bar_menu', array( __CLASS__, 'menu' ), 80 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'styles' ) );
	}

	/** @return bool */
	private static function visible() {
		return is_admin_bar_showing() && current_user_can( 'manage_options' );
	}

	public static function styles() {
		if ( ! self::visible() ) {
			return;
		}

		wp_enqueue_style( 'wmds-admin', WMDS_URL . 'assets/admin.css', array(), WMDS_VERSION );
	}

	/** @param WP_Admin_Bar $bar */
	public static function menu( $bar ) {
		if ( ! self::visible() ) {
			return;
		}

		$status = WMDS_Status::get();

		$bar->add_node(
			array(
				'id'    => self::ID,
				'title' => self::title( $status ),
				'href'  => WMDS_Status::settings_url(),
				'meta'  => array( 'title' => $status['label'] ),
			)
		);

		self::add_state_nodes( $bar, $status );
		self::add_action_nodes( $bar, $status );
	}

	/**
	 * @param array $status
	 * @return string
	 */
	private static function title( array $status ) {
		$text = ( WMDS_Status::UNCONFIGURED === $status['level'] )
			? __( 'eingeparkt', 'eingeparkt' )
			: sprintf(
				/* translators: %d: number of vehicles in the inventory. */
				_n( '%d vehicle', '%d vehicles', $status['count'], 'eingeparkt' ),
				$status['count']
			);

		return sprintf(
			'<span class="ab-icon wmds-sign" aria-hidden="true"></span>'
			. '<span class="ab-label">%s</span>'
			. '<span class="wmds-bar-dot wmds-sev-%s" aria-hidden="true"></span>'
			. '<span class="screen-reader-text">%s</span>',
			esc_html( $text ),
			esc_attr( $status['severity'] ),
			esc_html( $status['label'] )
		);
	}

	/**
	 * @param WP_Admin_Bar $bar
	 * @param array        $status
	 */
	private static function add_state_nodes( $bar, array $status ) {
		$bar->add_node(
			array(
				'parent' => self::ID,
				'id'     => self::ID . '-state',
				'title'  => sprintf(
					'<span class="wmds-bar-dot wmds-sev-%s" aria-hidden="true"></span> %s',
					esc_attr( $status['severity'] ),
					esc_html( $status['label'] )
				),
				'href'   => WMDS_Status::settings_url( 'overview' ),
			)
		);

		if ( ! $status['configured'] ) {
			$bar->add_node(
				array(
					'parent' => self::ID,
					'id'     => self::ID . '-setup',
					'title'  => __( 'Enter login details', 'eingeparkt' ),
					'href'   => WMDS_Status::settings_url( 'settings' ),
				)
			);

			return;
		}

		if ( ! empty( $status['last'] ) ) {
			$bar->add_node(
				array(
					'parent' => self::ID,
					'id'     => self::ID . '-last',
					'title'  => sprintf(
						WMDS_Status::ABORTED === $status['level']
							/* translators: %s: how long ago the last update was tried, e.g. "12 mins ago". */
							? esc_html__( 'Last attempt %s', 'eingeparkt' )
							/* translators: %s: how long ago the vehicles were last updated, e.g. "12 mins ago". */
							: esc_html__( 'Last updated %s', 'eingeparkt' ),
						esc_html( WMDS_Status::relative_time( $status['last_ts'] ) )
					),
					'href'   => WMDS_Status::settings_url( 'overview' ),
				)
			);
		}

		$bar->add_node(
			array(
				'parent' => self::ID,
				'id'     => self::ID . '-next',
				'title'  => self::next_run( (int) $status['next'], time() ),
				'href'   => WMDS_Status::settings_url( 'settings' ),
			)
		);

		if ( $status['pending'] > 0 ) {
			$bar->add_node(
				array(
					'parent' => self::ID,
					'id'     => self::ID . '-pending',
					'title'  => sprintf(
						/* translators: %d: number of vehicles still queued. */
						esc_html__( '%d vehicles still to come', 'eingeparkt' ),
						$status['pending']
					),
					'href'   => WMDS_Status::settings_url( 'overview' ),
				)
			);
		}
	}

	/**
	 * @param WP_Admin_Bar $bar
	 * @param array        $status
	 */
	private static function add_action_nodes( $bar, array $status ) {
		$bar->add_node(
			array(
				'parent' => self::ID,
				'id'     => self::ID . '-list',
				'title'  => __( 'All vehicles', 'eingeparkt' ),
				'href'   => WMDS_Status::list_url(),
			)
		);

		if ( $status['configured'] && ! $status['running'] ) {
			$bar->add_node(
				array(
					'parent' => self::ID,
					'id'     => self::ID . '-sync',
					'title'  => __( 'Update vehicles now', 'eingeparkt' ),
					'href'   => WMDS_Status::action_url( 'sync' ),
				)
			);
		}

		$bar->add_node(
			array(
				'parent' => self::ID,
				'id'     => self::ID . '-settings',
				'title'  => __( 'Overview & settings', 'eingeparkt' ),
				'href'   => WMDS_Status::settings_url(),
			)
		);

		if ( is_singular( WMDS_CPT ) ) {
			self::add_vehicle_nodes( $bar, (int) get_queried_object_id() );
		}
	}

	/**
	 * @param WP_Admin_Bar $bar
	 * @param int          $post_id
	 */
	private static function add_vehicle_nodes( $bar, $post_id ) {
		if ( ! $post_id ) {
			return;
		}

		$ad_id = (string) get_post_meta( $post_id, WMDS_Importer::META_AD_ID, true );
		if ( '' === $ad_id ) {
			return;
		}

		$bar->add_node(
			array(
				'parent' => self::ID,
				'id'     => self::ID . '-refresh',
				'title'  => __( 'Reload this vehicle', 'eingeparkt' ),
				'href'   => WMDS_Status::action_url( 'refresh', array( 'post' => $post_id ) ),
			)
		);

		$detail = (string) get_post_meta( $post_id, 'detail_page_url', true );
		if ( '' !== $detail ) {
			$bar->add_node(
				array(
					'parent' => self::ID,
					'id'     => self::ID . '-source',
					'title'  => __( 'View the ad on mobile.de', 'eingeparkt' ),
					'href'   => $detail,
					'meta'   => array(
						'target' => '_blank',
						'rel'    => 'noopener',
					),
				)
			);
		}
	}

	/**
	 * @param int $next
	 * @param int $now
	 * @return string
	 */
	public static function next_run( $next, $now ) {
		if ( ! $next ) {
			return esc_html__( 'No automatic update planned', 'eingeparkt' );
		}

		if ( $next < $now - 60 ) {
			return sprintf(
				/* translators: %s: a human-readable duration, e.g. "3 hours". */
				esc_html__( 'Update overdue by %s', 'eingeparkt' ),
				esc_html( human_time_diff( $next, $now ) )
			);
		}

		return sprintf(
			/* translators: %s: a human-readable duration, e.g. "12 mins". */
			esc_html__( 'Next update in %s', 'eingeparkt' ),
			esc_html( human_time_diff( $now, $next ) )
		);
	}
}
