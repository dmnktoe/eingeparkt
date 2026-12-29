<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Admin_Ui {
	/** @param string $tab */
	public static function form_open( $tab ) {
		printf( '<form method="post" action="%s" class="wmds-form">', esc_url( admin_url( 'admin-post.php' ) ) );
		wp_nonce_field( WMDS_Admin::NONCE );
		echo '<input type="hidden" name="action" value="wmds">';
		echo '<input type="hidden" name="wmds_action" value="save">';
		printf( '<input type="hidden" name="wmds_tab" value="%s">', esc_attr( $tab ) );
	}

	/**
	 * @param string $action
	 * @param string $label
	 * @param string $type
	 * @param string $confirm
	 * @param string $tab
	 */
	public static function action_button( $action, $label, $type, $confirm = '', $tab = '' ) {
		printf( '<form method="post" action="%s" class="wmds-inline-form">', esc_url( admin_url( 'admin-post.php' ) ) );
		wp_nonce_field( WMDS_Admin::NONCE );
		echo '<input type="hidden" name="action" value="wmds">';
		printf( '<input type="hidden" name="wmds_action" value="%s">', esc_attr( $action ) );

		if ( '' !== $tab ) {
			printf( '<input type="hidden" name="wmds_tab" value="%s">', esc_attr( $tab ) );
		}

		printf(
			'<button type="submit" class="button button-%s"%s>%s</button>',
			esc_attr( $type ),
			$confirm ? ' data-wmds-confirm="' . esc_attr( $confirm ) . '"' : '',
			esc_html( $label )
		);

		echo '</form>';
	}

	/**
	 * @param int    $timestamp
	 * @param string $mode
	 * @param string $title
	 */
	public static function print_time( $timestamp, $mode = 'absolute', $title = '' ) {
		$timestamp = (int) $timestamp;
		if ( ! $timestamp ) {
			echo '—';
			return;
		}

		$absolute = WMDS_Status::local_time( $timestamp );
		$relative = WMDS_Status::relative_time( $timestamp );

		if ( '' === $title ) {
			$title = ( 'relative' === $mode ) ? $absolute : $relative;
		}

		printf(
			'<time datetime="%s" title="%s">%s</time>',
			esc_attr( WMDS_Status::iso_time( $timestamp ) ),
			esc_attr( $title ),
			esc_html( 'relative' === $mode ? $relative : $absolute )
		);
	}

	/**
	 * @param string $status
	 * @return string
	 */
	public static function requirement_marker( $status ) {
		if ( WMDS_Requirements::FAIL === $status ) {
			return _x( 'Problem', 'requirement check', 'eingeparkt' );
		}
		if ( WMDS_Requirements::WARN === $status ) {
			return _x( 'Note', 'requirement check', 'eingeparkt' );
		}

		return _x( 'OK', 'requirement check', 'eingeparkt' );
	}

	/** @param array $status */
	public static function render_status_card( array $status ) {
		$new = WMDS_Leads::count_new();
		?>
		<div class="wmds-status-card">
			<div class="wmds-status-head">
				<div class="wmds-status-text">
					<h2><span class="wmds-bar-dot wmds-sev-<?php echo esc_attr( $status['severity'] ); ?>" aria-hidden="true"></span><?php echo esc_html( $status['label'] ); ?></h2>
					<p class="wmds-status-explanation"><?php echo esc_html( $status['explanation'] ); ?></p>
					<?php self::render_status_actions( $status ); ?>
				</div>
				<?php if ( $status['count'] > 0 ) : ?>
					<img class="wmds-status-car" src="<?php echo esc_url( WMDS_URL . 'assets/brand/car.webp' ); ?>" alt="">
				<?php endif; ?>
			</div>

			<ul class="wmds-metrics">
				<li>
					<a href="<?php echo esc_url( WMDS_Status::list_url() ); ?>">
						<span class="wmds-metric-label"><?php esc_html_e( 'Vehicles on the website', 'eingeparkt' ); ?></span>
						<span class="wmds-metric-value"><?php echo esc_html( number_format_i18n( $status['count'] ) ); ?></span>
						<span class="wmds-metric-note"><?php esc_html_e( 'Show all vehicles', 'eingeparkt' ); ?></span>
					</a>
				</li>
				<li>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . WMDS_Leads::CPT ) ); ?>">
						<span class="wmds-metric-label"><?php esc_html_e( 'New enquiries', 'eingeparkt' ); ?></span>
						<span class="wmds-metric-value"><?php echo esc_html( number_format_i18n( $new ) ); ?></span>
						<span class="wmds-metric-note"><?php echo $new ? esc_html__( 'Read and answer', 'eingeparkt' ) : esc_html__( 'Show all enquiries', 'eingeparkt' ); ?></span>
					</a>
				</li>
				<li>
					<div>
						<span class="wmds-metric-label"><?php echo WMDS_Status::ABORTED === $status['level'] ? esc_html__( 'Last attempt', 'eingeparkt' ) : esc_html__( 'Last updated', 'eingeparkt' ); ?></span>
						<span class="wmds-metric-value"><?php self::print_time( $status['last_ts'], 'relative' ); ?></span>
						<?php if ( $status['configured'] && $status['next'] ) : ?>
							<span class="wmds-metric-note">
								<?php
								printf(
									/* translators: %s: when the next automatic update is due, e.g. "in 12 mins" or "overdue". */
									esc_html__( 'Next automatic update: %s', 'eingeparkt' ),
									esc_html( WMDS_Status::next_run_label( (int) $status['next'], time() ) )
								);
								?>
							</span>
						<?php endif; ?>
					</div>
				</li>
			</ul>
		</div>
		<?php
	}

	/** @param array $status */
	private static function render_status_actions( array $status ) {
		if ( WMDS_Status::RUNNING === $status['level'] ) {
			return;
		}

		if ( ! $status['configured'] ) {
			printf(
				'<p class="wmds-status-actions"><a class="button button-primary" href="%s">%s</a></p>',
				esc_url( WMDS_Status::settings_url( 'settings' ) ),
				esc_html__( 'Enter login details', 'eingeparkt' )
			);

			return;
		}

		$links = array(
			WMDS_Status::ABORTED => array( WMDS_Status::settings_url( 'settings' ), __( 'Check login details', 'eingeparkt' ) ),
			WMDS_Status::FAILED  => array( WMDS_Status::settings_url( 'tools' ) . '#wmds-log', __( 'Show details', 'eingeparkt' ) ),
			WMDS_Status::STALE   => array( WMDS_Status::settings_url( 'settings' ) . '#wmds-schedule', __( 'Information for your web host', 'eingeparkt' ) ),
		);
		$label = $status['count'] > 0 ? __( 'Update vehicles now', 'eingeparkt' ) : __( 'Import vehicles', 'eingeparkt' );
		?>
		<div class="wmds-status-actions">
			<button type="button" class="button button-primary" id="wmds-sync"><?php echo esc_html( $label ); ?></button>
			<?php if ( isset( $links[ $status['level'] ] ) ) : ?>
				<a class="button" href="<?php echo esc_url( $links[ $status['level'] ][0] ); ?>"><?php echo esc_html( $links[ $status['level'] ][1] ); ?></a>
			<?php endif; ?>
			<noscript><?php self::action_button( 'sync', $label, 'primary' ); ?></noscript>
		</div>
		<div class="wmds-progress" id="wmds-progress" hidden>
			<div class="wmds-progress-bar"><span id="wmds-progress-fill"></span></div>
			<p class="wmds-progress-text" id="wmds-progress-text" role="status" aria-live="polite"></p>
		</div>
		<div class="wmds-result" id="wmds-sync-result" role="status" aria-live="polite"></div>
		<?php
	}

	public static function render_lock_notice() {
		$locked_since = WMDS_Importer::locked_since();
		if ( ! $locked_since ) {
			return;
		}
		?>
		<div class="wmds-result wmds-result-error">
			<p>
				<?php
				printf(
					/* translators: %s: how long ago the running import started, e.g. "20 mins". */
					esc_html__( 'An update has been running since %s. If nothing has happened for a long time, it got stuck. Release it so that the next one can start.', 'eingeparkt' ),
					esc_html( WMDS_Status::relative_time( $locked_since ) )
				);
				?>
			</p>
			<?php
			self::action_button(
				'unlock',
				__( 'Release the stuck update', 'eingeparkt' ),
				'secondary',
				__( 'Only do this if the update has clearly got stuck. Two updates at the same time can interfere with each other. Continue?', 'eingeparkt' )
			);
			?>
		</div>
		<?php
	}

	/** @param array $status */
	public static function render_checklist( array $status ) {
		if ( $status['configured'] && $status['count'] > 0 ) {
			return;
		}

		$steps = array(
			array(
				'done'  => $status['configured'],
				'label' => __( 'Enter the login details from mobile.de', 'eingeparkt' ),
				'url'   => WMDS_Status::settings_url( 'settings' ),
				'cta'   => __( 'Enter now', 'eingeparkt' ),
			),
			array(
				'done'  => ! empty( $status['tested'] ),
				'label' => __( 'Test the connection', 'eingeparkt' ),
				'url'   => WMDS_Status::settings_url( 'tools' ),
				'cta'   => __( 'Run the test', 'eingeparkt' ),
			),
			array(
				'done'  => $status['count'] > 0,
				'label' => __( 'Import your vehicles with the button above', 'eingeparkt' ),
				'url'   => '',
				'cta'   => '',
			),
		);
		?>
		<div class="wmds-card wmds-checklist-card">
			<h2><?php esc_html_e( 'Getting started', 'eingeparkt' ); ?></h2>
			<ol class="wmds-checklist">
				<?php foreach ( $steps as $step ) : ?>
					<li class="<?php echo $step['done'] ? 'wmds-step-done' : 'wmds-step-open'; ?>">
						<span class="dashicons <?php echo $step['done'] ? 'dashicons-yes-alt' : 'dashicons-marker'; ?>" aria-hidden="true"></span>
						<span class="wmds-step-label"><?php echo esc_html( $step['label'] ); ?></span>
						<?php if ( ! $step['done'] && $step['url'] ) : ?>
							<a href="<?php echo esc_url( $step['url'] ); ?>"><?php echo esc_html( $step['cta'] ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
		<?php
	}
}
