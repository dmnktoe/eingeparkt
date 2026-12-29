<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Tab_Overview {
	const RECENT = 5;

	/** @param array $status */
	public static function render( array $status ) {
		WMDS_Admin_Ui::render_checklist( $status );
		?>
		<div class="wmds-columns">
			<?php
			self::enquiries_card();
			self::help_card();
			?>
		</div>
		<?php
	}

	private static function enquiries_card() {
		$leads = get_posts(
			array(
				'post_type'      => WMDS_Leads::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => self::RECENT,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => WMDS_Leads::view_query( '' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- five rows, on one screen.
			)
		);
		$new   = WMDS_Leads::count_new();
		?>
		<div class="wmds-card">
			<div class="wmds-card-head">
				<h2><?php esc_html_e( 'Recent enquiries', 'eingeparkt' ); ?></h2>
				<?php if ( $new ) : ?>
					<span class="wmds-pill-count">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: number of enquiries not yet answered. */
								_n( '%d new', '%d new', $new, 'eingeparkt' ),
								$new
							)
						);
						?>
					</span>
				<?php endif; ?>
			</div>

			<?php if ( ! $leads ) : ?>
				<p><em><?php esc_html_e( 'No enquiries yet. They appear here as soon as someone uses the form on a vehicle page.', 'eingeparkt' ); ?></em></p>
			<?php else : ?>
				<ul class="wmds-recent">
					<?php foreach ( $leads as $lead ) : ?>
						<li class="<?php echo WMDS_Leads::is_new( $lead->ID ) ? 'wmds-recent-new' : ''; ?>">
							<a href="<?php echo esc_url( (string) get_edit_post_link( $lead->ID ) ); ?>"><?php echo esc_html( get_the_title( $lead ) ); ?></a>
							<span class="wmds-recent-meta">
								<?php WMDS_Admin_Ui::print_time( (int) get_post_time( 'U', true, $lead ), 'relative' ); ?>
								· <?php echo esc_html( WMDS_Leads::status_label( $lead->ID ) ); ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<p>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . WMDS_Leads::CPT ) ); ?>">
					<?php esc_html_e( 'All enquiries', 'eingeparkt' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	private static function help_card() {
		$archive = get_post_type_archive_link( WMDS_CPT );
		$links   = array(
			array( $archive ? $archive : home_url( '/' ), __( 'See the vehicles on the website', 'eingeparkt' ) ),
			array( WMDS_Status::settings_url( 'enquiries' ), __( 'Choose who receives the enquiries', 'eingeparkt' ) ),
			array( WMDS_Status::settings_url( 'design' ), __( 'Change colours and corners', 'eingeparkt' ) ),
			array( WMDS_Status::settings_url( 'embed' ), __( 'Show vehicles on another page', 'eingeparkt' ) ),
		);
		?>
		<div class="wmds-card">
			<h2><?php esc_html_e( 'What would you like to do?', 'eingeparkt' ); ?></h2>
			<ul class="wmds-tasks">
				<?php foreach ( $links as $link ) : ?>
					<li><a href="<?php echo esc_url( $link[0] ); ?>"><?php echo esc_html( $link[1] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
			<p class="wmds-hint">
				<strong><?php esc_html_e( 'Changing a price, a photo or a text?', 'eingeparkt' ); ?></strong>
				<?php esc_html_e( 'Do it at mobile.de. The website takes it over by itself.', 'eingeparkt' ); ?>
			</p>
		</div>
		<?php
	}
}
