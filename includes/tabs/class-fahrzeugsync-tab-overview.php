<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Tab_Overview {
	const RECENT = 5;

	/** @param array $status */
	public static function render( array $status ) {
		Fahrzeugsync_Admin_Ui::render_status_card( $status );
		Fahrzeugsync_Admin_Ui::render_checklist( $status );

		if ( $status['configured'] ) {
			self::sync_card();
		}
		?>
		<div class="fahrzeugsync-columns">
			<?php
			self::enquiries_card();
			self::log_card();
			?>
		</div>
		<?php
	}

	private static function sync_card() {
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Synchronisation', 'fahrzeugsync' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Runs the sync in batches of 20 vehicles until all are processed. Leaving this page interrupts the process; the schedule processes the remaining vehicles automatically.', 'fahrzeugsync' ); ?>
			</p>
			<p>
				<button type="button" class="button button-primary" id="fahrzeugsync-sync">
					<?php esc_html_e( 'Sync now', 'fahrzeugsync' ); ?>
				</button>
			</p>
			<div class="fahrzeugsync-progress" id="fahrzeugsync-progress" hidden>
				<div class="fahrzeugsync-progress-bar"><span id="fahrzeugsync-progress-fill"></span></div>
				<p class="fahrzeugsync-progress-text" id="fahrzeugsync-progress-text" role="status" aria-live="polite"></p>
			</div>
			<div class="fahrzeugsync-result" id="fahrzeugsync-sync-result" role="status" aria-live="polite"></div>
			<noscript>
				<?php Fahrzeugsync_Admin_Ui::action_button( 'sync', __( 'Sync now', 'fahrzeugsync' ), 'primary' ); ?>
			</noscript>
			<?php Fahrzeugsync_Admin_Ui::render_lock_notice(); ?>
			<p class="description">
				<?php
				printf(
					/* translators: %s: the WP-CLI command, already marked up. */
					esc_html__( 'For the initial import of a large inventory, the command line is recommended because it has no time limit: %s', 'fahrzeugsync' ),
					'<code>wp fahrzeugsync sync --full --all</code>'
				);
				?>
			</p>
		</div>
		<?php
	}

	private static function enquiries_card() {
		$leads = get_posts(
			array(
				'post_type'      => Fahrzeugsync_Leads::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => self::RECENT,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => Fahrzeugsync_Leads::view_query( '' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- five rows, on one screen.
			)
		);
		$new   = Fahrzeugsync_Leads::count_new();
		?>
		<div class="fahrzeugsync-card">
			<div class="fahrzeugsync-card-head">
				<h2><?php esc_html_e( 'Recent enquiries', 'fahrzeugsync' ); ?></h2>
				<?php if ( $new ) : ?>
					<span class="fahrzeugsync-pill-count">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: number of enquiries not yet answered. */
								_n( '%d new', '%d new', $new, 'fahrzeugsync' ),
								$new
							)
						);
						?>
					</span>
				<?php endif; ?>
			</div>

			<?php if ( ! $leads ) : ?>
				<p><em><?php esc_html_e( 'No enquiries yet', 'fahrzeugsync' ); ?></em></p>
			<?php else : ?>
				<ul class="fahrzeugsync-recent">
					<?php foreach ( $leads as $lead ) : ?>
						<li class="<?php echo Fahrzeugsync_Leads::is_new( $lead->ID ) ? 'fahrzeugsync-recent-new' : ''; ?>">
							<a href="<?php echo esc_url( (string) get_edit_post_link( $lead->ID ) ); ?>"><?php echo esc_html( get_the_title( $lead ) ); ?></a>
							<span class="fahrzeugsync-recent-meta">
								<?php Fahrzeugsync_Admin_Ui::print_time( (int) get_post_time( 'U', true, $lead ), 'relative' ); ?>
								· <?php echo esc_html( Fahrzeugsync_Leads::status_label( $lead->ID ) ); ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<p>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . Fahrzeugsync_Leads::CPT ) ); ?>">
					<?php esc_html_e( 'All enquiries', 'fahrzeugsync' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	private static function log_card() {
		$log = Fahrzeugsync_Log::entries( self::RECENT );
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Recent log entries', 'fahrzeugsync' ); ?></h2>

			<?php if ( ! $log ) : ?>
				<p><em><?php esc_html_e( 'The log is empty.', 'fahrzeugsync' ); ?></em></p>
			<?php else : ?>
				<ul class="fahrzeugsync-recent">
					<?php foreach ( $log as $entry ) : ?>
						<li class="<?php echo Fahrzeugsync_Log::is_problem( $entry ) ? 'fahrzeugsync-recent-problem' : ''; ?>">
							<span><?php echo esc_html( $entry['message'] ); ?></span>
							<span class="fahrzeugsync-recent-meta">
								<?php Fahrzeugsync_Admin_Ui::print_time( Fahrzeugsync_Status::timestamp( $entry['time'] ), 'relative', $entry['time'] ); ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<p>
				<a href="<?php echo esc_url( Fahrzeugsync_Status::settings_url( 'tools' ) . '#fahrzeugsync-log' ); ?>">
					<?php esc_html_e( 'Full log', 'fahrzeugsync' ); ?>
				</a>
			</p>
		</div>
		<?php
	}
}
