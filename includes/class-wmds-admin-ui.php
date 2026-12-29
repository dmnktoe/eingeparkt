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
		?>
		<div class="wmds-status-card">
			<div class="wmds-status-head">
				<div class="wmds-status-text">
					<h2><span class="wmds-bar-dot wmds-sev-<?php echo esc_attr( $status['severity'] ); ?>" aria-hidden="true"></span><?php echo esc_html( $status['label'] ); ?></h2>
					<p class="wmds-status-explanation"><?php echo esc_html( $status['explanation'] ); ?></p>
				</div>
				<?php if ( $status['count'] > 0 ) : ?>
					<img class="wmds-status-car" src="<?php echo esc_url( WMDS_URL . 'assets/brand/car.webp' ); ?>" alt="">
				<?php endif; ?>
			</div>

			<ul class="wmds-metrics">
				<li>
					<span class="wmds-metric-value"><?php echo esc_html( number_format_i18n( $status['count'] ) ); ?></span>
					<span class="wmds-metric-label"><?php esc_html_e( 'Vehicles published', 'eingeparkt' ); ?></span>
				</li>
				<li>
					<span class="wmds-metric-value">
						<?php self::print_time( $status['last_ts'], 'relative' ); ?>
					</span>
					<span class="wmds-metric-label"><?php esc_html_e( 'Last run', 'eingeparkt' ); ?></span>
					<?php if ( $status['last_ts'] ) : ?>
						<span class="wmds-metric-note"><?php echo esc_html( WMDS_Status::local_time( $status['last_ts'] ) ); ?></span>
					<?php endif; ?>
				</li>
				<li>
					<span class="wmds-metric-value">
						<?php
						echo esc_html(
							WMDS_Status::next_run_label( (int) $status['next'], time() )
						);
						?>
					</span>
					<span class="wmds-metric-label"><?php esc_html_e( 'Next run', 'eingeparkt' ); ?></span>
					<?php if ( $status['next'] ) : ?>
						<span class="wmds-metric-note"><?php echo esc_html( WMDS_Status::local_time( $status['next'] ) ); ?></span>
					<?php endif; ?>
				</li>
				<li>
					<span class="wmds-metric-value">
						<?php
						echo esc_html(
							$status['incremental']
								? __( 'changes only', 'eingeparkt' )
								: __( 'full', 'eingeparkt' )
						);
						?>
					</span>
					<span class="wmds-metric-label"><?php esc_html_e( 'Next run type', 'eingeparkt' ); ?></span>
				</li>
			</ul>
		</div>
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
					esc_html__( 'The import lock has been set since %s. It remains in place if a run was interrupted by a PHP time limit. Once it is released, the next run can start.', 'eingeparkt' ),
					esc_html( WMDS_Status::relative_time( $locked_since ) )
				);
				?>
			</p>
			<?php
			self::action_button(
				'unlock',
				__( 'Release the lock', 'eingeparkt' ),
				'secondary',
				__( 'Only release the lock if you are certain that no import is running. Two simultaneous runs can interfere with each other. Continue?', 'eingeparkt' )
			);
			?>
		</div>
		<?php
	}

	/** @param array $status */
	public static function render_checklist( array $status ) {
		if ( WMDS_Status::OK === $status['level'] && $status['count'] > 0 ) {
			return;
		}

		$steps = array(
			array(
				'done'  => $status['configured'],
				'label' => __( 'Store the mobile.de credentials', 'eingeparkt' ),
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
				'label' => __( 'Import the inventory once', 'eingeparkt' ),
				'url'   => WMDS_Status::settings_url( 'overview' ),
				'cta'   => __( 'Start the import', 'eingeparkt' ),
			),
			array(
				'done'  => $status['count'] > 0 && $status['next'],
				'label' => __( 'Confirm the schedule is running', 'eingeparkt' ),
				'url'   => WMDS_Status::settings_url( 'settings' ),
				'cta'   => __( 'Check', 'eingeparkt' ),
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
						<?php if ( ! $step['done'] ) : ?>
							<a href="<?php echo esc_url( $step['url'] ); ?>"><?php echo esc_html( $step['cta'] ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
		<?php
	}
}
