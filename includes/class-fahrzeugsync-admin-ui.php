<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Admin_Ui {
	/** @param string $tab */
	public static function form_open( $tab ) {
		printf( '<form method="post" action="%s" class="fahrzeugsync-form">', esc_url( admin_url( 'admin-post.php' ) ) );
		wp_nonce_field( Fahrzeugsync_Admin::NONCE );
		echo '<input type="hidden" name="action" value="fahrzeugsync">';
		echo '<input type="hidden" name="fahrzeugsync_action" value="save">';
		printf( '<input type="hidden" name="fahrzeugsync_tab" value="%s">', esc_attr( $tab ) );
	}

	/**
	 * @param string $action
	 * @param string $label
	 * @param string $type
	 * @param string $confirm
	 * @param string $tab
	 */
	public static function action_button( $action, $label, $type, $confirm = '', $tab = '' ) {
		printf( '<form method="post" action="%s" class="fahrzeugsync-inline-form">', esc_url( admin_url( 'admin-post.php' ) ) );
		wp_nonce_field( Fahrzeugsync_Admin::NONCE );
		echo '<input type="hidden" name="action" value="fahrzeugsync">';
		printf( '<input type="hidden" name="fahrzeugsync_action" value="%s">', esc_attr( $action ) );

		if ( '' !== $tab ) {
			printf( '<input type="hidden" name="fahrzeugsync_tab" value="%s">', esc_attr( $tab ) );
		}

		printf(
			'<button type="submit" class="button button-%s"%s>%s</button>',
			esc_attr( $type ),
			$confirm ? ' data-fahrzeugsync-confirm="' . esc_attr( $confirm ) . '"' : '',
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

		$absolute = Fahrzeugsync_Status::local_time( $timestamp );
		$relative = Fahrzeugsync_Status::relative_time( $timestamp );

		if ( '' === $title ) {
			$title = ( 'relative' === $mode ) ? $absolute : $relative;
		}

		printf(
			'<time datetime="%s" title="%s">%s</time>',
			esc_attr( Fahrzeugsync_Status::iso_time( $timestamp ) ),
			esc_attr( $title ),
			esc_html( 'relative' === $mode ? $relative : $absolute )
		);
	}

	/**
	 * @param string $status
	 * @return string
	 */
	public static function requirement_marker( $status ) {
		if ( Fahrzeugsync_Requirements::FAIL === $status ) {
			return _x( 'Problem', 'requirement check', 'fahrzeugsync' );
		}
		if ( Fahrzeugsync_Requirements::WARN === $status ) {
			return _x( 'Note', 'requirement check', 'fahrzeugsync' );
		}

		return _x( 'OK', 'requirement check', 'fahrzeugsync' );
	}

	/** @param array $status */
	public static function render_status_card( array $status ) {
		?>
		<div class="fahrzeugsync-card fahrzeugsync-status-card fahrzeugsync-sev-bg-<?php echo esc_attr( $status['severity'] ); ?>">
			<div class="fahrzeugsync-status-head">
				<span class="fahrzeugsync-bar-dot fahrzeugsync-sev-<?php echo esc_attr( $status['severity'] ); ?>" aria-hidden="true"></span>
				<h2><?php echo esc_html( $status['label'] ); ?></h2>
			</div>
			<p class="fahrzeugsync-status-explanation"><?php echo esc_html( $status['explanation'] ); ?></p>

			<ul class="fahrzeugsync-metrics">
				<li>
					<span class="fahrzeugsync-metric-value"><?php echo esc_html( number_format_i18n( $status['count'] ) ); ?></span>
					<span class="fahrzeugsync-metric-label"><?php esc_html_e( 'Vehicles published', 'fahrzeugsync' ); ?></span>
				</li>
				<li>
					<span class="fahrzeugsync-metric-value">
						<?php self::print_time( $status['last_ts'], 'relative' ); ?>
					</span>
					<span class="fahrzeugsync-metric-label"><?php esc_html_e( 'Last run', 'fahrzeugsync' ); ?></span>
					<?php if ( $status['last_ts'] ) : ?>
						<span class="fahrzeugsync-metric-note"><?php echo esc_html( Fahrzeugsync_Status::local_time( $status['last_ts'] ) ); ?></span>
					<?php endif; ?>
				</li>
				<li>
					<span class="fahrzeugsync-metric-value">
						<?php
						echo esc_html(
							Fahrzeugsync_Status::next_run_label( (int) $status['next'], time() )
						);
						?>
					</span>
					<span class="fahrzeugsync-metric-label"><?php esc_html_e( 'Next run', 'fahrzeugsync' ); ?></span>
					<?php if ( $status['next'] ) : ?>
						<span class="fahrzeugsync-metric-note"><?php echo esc_html( Fahrzeugsync_Status::local_time( $status['next'] ) ); ?></span>
					<?php endif; ?>
				</li>
				<li>
					<span class="fahrzeugsync-metric-value">
						<?php
						echo esc_html(
							$status['incremental']
								? __( 'changes only', 'fahrzeugsync' )
								: __( 'full', 'fahrzeugsync' )
						);
						?>
					</span>
					<span class="fahrzeugsync-metric-label"><?php esc_html_e( 'Next run type', 'fahrzeugsync' ); ?></span>
				</li>
			</ul>
		</div>
		<?php
	}

	public static function render_lock_notice() {
		$locked_since = Fahrzeugsync_Importer::locked_since();
		if ( ! $locked_since ) {
			return;
		}
		?>
		<div class="fahrzeugsync-result fahrzeugsync-result-error">
			<p>
				<?php
				printf(
					/* translators: %s: how long ago the running import started, e.g. "20 mins". */
					esc_html__( 'The import lock has been set since %s. It remains in place if a run was interrupted by a PHP time limit. Once it is released, the next run can start.', 'fahrzeugsync' ),
					esc_html( Fahrzeugsync_Status::relative_time( $locked_since ) )
				);
				?>
			</p>
			<?php
			self::action_button(
				'unlock',
				__( 'Release the lock', 'fahrzeugsync' ),
				'secondary',
				__( 'Only release the lock if you are certain that no import is running. Two simultaneous runs can interfere with each other. Continue?', 'fahrzeugsync' )
			);
			?>
		</div>
		<?php
	}

	/** @param array $status */
	public static function render_checklist( array $status ) {
		if ( Fahrzeugsync_Status::OK === $status['level'] && $status['count'] > 0 ) {
			return;
		}

		$steps = array(
			array(
				'done'  => $status['configured'],
				'label' => __( 'Store the mobile.de credentials', 'fahrzeugsync' ),
				'url'   => Fahrzeugsync_Status::settings_url( 'settings' ),
				'cta'   => __( 'Enter now', 'fahrzeugsync' ),
			),
			array(
				'done'  => ! empty( $status['tested'] ),
				'label' => __( 'Test the connection', 'fahrzeugsync' ),
				'url'   => Fahrzeugsync_Status::settings_url( 'tools' ),
				'cta'   => __( 'Run the test', 'fahrzeugsync' ),
			),
			array(
				'done'  => $status['count'] > 0,
				'label' => __( 'Import the inventory once', 'fahrzeugsync' ),
				'url'   => Fahrzeugsync_Status::settings_url( 'overview' ),
				'cta'   => __( 'Start the import', 'fahrzeugsync' ),
			),
			array(
				'done'  => $status['count'] > 0 && $status['next'],
				'label' => __( 'Confirm the schedule is running', 'fahrzeugsync' ),
				'url'   => Fahrzeugsync_Status::settings_url( 'settings' ),
				'cta'   => __( 'Check', 'fahrzeugsync' ),
			),
		);
		?>
		<div class="fahrzeugsync-card fahrzeugsync-checklist-card">
			<h2><?php esc_html_e( 'Getting started', 'fahrzeugsync' ); ?></h2>
			<ol class="fahrzeugsync-checklist">
				<?php foreach ( $steps as $step ) : ?>
					<li class="<?php echo $step['done'] ? 'fahrzeugsync-step-done' : 'fahrzeugsync-step-open'; ?>">
						<span class="dashicons <?php echo $step['done'] ? 'dashicons-yes-alt' : 'dashicons-marker'; ?>" aria-hidden="true"></span>
						<span class="fahrzeugsync-step-label"><?php echo esc_html( $step['label'] ); ?></span>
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
