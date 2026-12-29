<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Tab_Tools {
	/** @param array $status */
	public static function render( array $status ) {
		if ( $status['configured'] ) {
			self::connection();
		}

		self::maintenance();
		self::log();
		self::requirements();
		self::about();
	}

	private static function connection() {
		?>
		<div class="wmds-card">
			<h2><?php esc_html_e( 'Connection', 'eingeparkt' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Asks mobile.de for a single vehicle. Writes nothing.', 'eingeparkt' ); ?></p>
			<p>
				<button type="button" class="button button-secondary" id="wmds-test">
					<?php esc_html_e( 'Test connection', 'eingeparkt' ); ?>
				</button>
			</p>
			<div class="wmds-result" id="wmds-test-result" role="status" aria-live="polite"></div>
			<noscript>
				<?php WMDS_Admin_Ui::action_button( 'test', __( 'Test connection', 'eingeparkt' ), 'secondary' ); ?>
			</noscript>
		</div>

		<?php
	}

	private static function maintenance() {
		?>
		<div class="wmds-card">
			<h2><?php esc_html_e( 'Maintenance', 'eingeparkt' ); ?></h2>
			<table class="wmds-tools">
				<tbody>
					<tr>
						<td>
							<strong><?php esc_html_e( 'Read all vehicles again', 'eingeparkt' ); ?></strong>
							<p class="description">
								<?php esc_html_e( 'Normally only changes are fetched, and everything is compared once a day. This makes the next update read every vehicle.', 'eingeparkt' ); ?>
							</p>
						</td>
						<td>
							<?php
							WMDS_Admin_Ui::action_button(
								'full',
								__( 'Read again', 'eingeparkt' ),
								'secondary',
								__( 'The next update will read every vehicle, which takes longer. Continue?', 'eingeparkt' )
							);
							?>
						</td>
					</tr>
					<tr>
						<td>
							<strong><?php esc_html_e( 'Load the labels again', 'eingeparkt' ); ?></strong>
							<p class="description">
								<?php esc_html_e( 'Helps when names for fuel, transmission or colours are wrong or a make logo is missing.', 'eingeparkt' ); ?>
							</p>
						</td>
						<td>
							<?php WMDS_Admin_Ui::action_button( 'flush', __( 'Load again', 'eingeparkt' ), 'secondary' ); ?>
						</td>
					</tr>
					<?php $orphans = count( WMDS_Images::orphans() ); ?>
					<tr>
						<td>
							<strong><?php esc_html_e( 'Delete unused vehicle images', 'eingeparkt' ); ?></strong>
							<p class="description">
								<?php
								echo esc_html(
									$orphans
										? sprintf(
											/* translators: %d: number of images. */
											_n(
												'%d picture of a vehicle that is no longer on the site is still in the media library. Pictures uploaded by hand are never touched.',
												'%d pictures of vehicles that are no longer on the site are still in the media library. Pictures uploaded by hand are never touched.',
												$orphans,
												'eingeparkt'
											),
											$orphans
										)
										: __( 'The media library holds no pictures of vehicles that are no longer on the site.', 'eingeparkt' )
								);
								?>
							</p>
						</td>
						<td>
							<?php
							if ( $orphans ) {
								WMDS_Admin_Ui::action_button(
									'clean-images',
									__( 'Delete', 'eingeparkt' ),
									'secondary',
									__( 'Delete these pictures from the media library?', 'eingeparkt' )
								);
							}
							?>
						</td>
					</tr>
				</tbody>
			</table>
			<p class="description">
				<?php
				printf(
					/* translators: %s: the WP-CLI command, already marked up. */
					esc_html__( 'For developers: the first import of a large inventory has no time limit on the command line: %s', 'eingeparkt' ),
					'<code>wp wmds sync --full --all</code>'
				);
				?>
			</p>
		</div>
		<?php WMDS_Admin_Ui::render_lock_notice(); ?>
		<?php
	}

	private static function log() {
		$log = WMDS_Log::entries();
		?>
		<div class="wmds-card" id="wmds-log">
			<div class="wmds-card-head">
				<h2><?php esc_html_e( 'Log', 'eingeparkt' ); ?></h2>
				<?php if ( $log ) : ?>
					<div class="wmds-card-tools">
						<label class="wmds-log-filter">
							<input type="checkbox" id="wmds-log-errors-only">
							<?php esc_html_e( 'Problems only', 'eingeparkt' ); ?>
						</label>
						<a class="button button-secondary" href="<?php echo esc_url( WMDS_Status::action_url( 'export-log' ) ); ?>">
							<?php esc_html_e( 'Download', 'eingeparkt' ); ?>
						</a>
						<?php
						WMDS_Admin_Ui::action_button(
							'clear-log',
							__( 'Clear', 'eingeparkt' ),
							'secondary',
							__( 'Clear the log?', 'eingeparkt' ),
							'tools'
						);
						?>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( ! $log ) : ?>
				<p><em><?php esc_html_e( 'The log is empty.', 'eingeparkt' ); ?></em></p>
			<?php else : ?>
				<table class="widefat striped wmds-log">
					<thead>
						<tr>
							<th class="wmds-log-time"><?php esc_html_e( 'Time', 'eingeparkt' ); ?></th>
							<th><?php esc_html_e( 'Message', 'eingeparkt' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $log as $entry ) : ?>
						<tr class="<?php echo WMDS_Log::is_problem( $entry ) ? 'wmds-log-problem' : ''; ?>">
							<td class="wmds-log-time">
								<?php WMDS_Admin_Ui::print_time( WMDS_Status::timestamp( $entry['time'] ), 'absolute', $entry['time'] ); ?>
							</td>
							<td><?php echo esc_html( $entry['message'] ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function requirements() {
		$checks = WMDS_Requirements::all();
		$tally  = WMDS_Requirements::tally();

		$grouped = array();
		foreach ( $checks as $check ) {
			$grouped[ $check['group'] ][] = $check;
		}
		?>
		<div class="wmds-card">
			<h2><?php esc_html_e( 'Requirements', 'eingeparkt' ); ?></h2>

			<?php if ( $tally['fail'] ) : ?>
				<p class="wmds-requirement-summary wmds-requirement-fail">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of failed requirement checks. */
							_n(
								'%d requirement is not met. Reliable synchronisation is not possible until it is resolved.',
								'%d requirements are not met. Reliable synchronisation is not possible until they are resolved.',
								$tally['fail'],
								'eingeparkt'
							),
							$tally['fail']
						)
					);
					?>
				</p>
			<?php elseif ( $tally['warn'] ) : ?>
				<p class="wmds-requirement-summary wmds-requirement-warn">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of requirement checks worth a look. */
							_n(
								'All requirements are met. %d item should be reviewed.',
								'All requirements are met. %d items should be reviewed.',
								$tally['warn'],
								'eingeparkt'
							),
							$tally['warn']
						)
					);
					?>
				</p>
			<?php else : ?>
				<p class="wmds-requirement-summary wmds-requirement-ok">
					<?php esc_html_e( 'Every check passed.', 'eingeparkt' ); ?>
				</p>
			<?php endif; ?>

			<?php foreach ( $grouped as $group => $rows ) : ?>
				<h3><?php echo esc_html( $group ); ?></h3>
				<table class="widefat striped wmds-table wmds-requirements">
					<tbody>
						<?php foreach ( $rows as $row ) : ?>
							<tr class="wmds-requirement-row-<?php echo esc_attr( $row['status'] ); ?>">
								<td class="wmds-requirement-label"><?php echo esc_html( $row['label'] ); ?></td>
								<td class="wmds-requirement-value">
									<span class="wmds-requirement-badge wmds-requirement-<?php echo esc_attr( $row['status'] ); ?>">
										<?php echo esc_html( WMDS_Admin_Ui::requirement_marker( $row['status'] ) ); ?>
									</span>
									<?php echo esc_html( $row['value'] ); ?>
									<?php if ( '' !== $row['hint'] ) : ?>
										<p class="description"><?php echo esc_html( $row['hint'] ); ?></p>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endforeach; ?>

			<p class="description">
				<?php
				printf(
					/* translators: %s: link to the WordPress site health screen, already marked up. */
					esc_html__( 'WordPress provides further server information under %s.', 'eingeparkt' ),
					sprintf(
						'<a href="%s">%s</a>',
						esc_url( admin_url( 'site-health.php?tab=debug' ) ),
						esc_html__( 'Tools → Site Health → Info', 'eingeparkt' )
					)
				);
				?>
			</p>
		</div>
		<?php
	}

	private static function about() {
		$state  = WMDS_Updater::state();
		$newer  = '' !== $state['version'] && version_compare( $state['version'], WMDS_VERSION, '>' );
		$counts = wp_count_posts( WMDS_CPT );
		?>
		<div class="wmds-card">
			<h2><?php esc_html_e( 'eingeparkt', 'eingeparkt' ); ?></h2>

			<p>
				<?php esc_html_e( 'Synchronises a dealer\'s inventory on mobile.de with this site. The mobile.de Search API is queried on a schedule, and each listing is created as a regular WordPress post, compatible with themes, FacetWP and the block editor.', 'eingeparkt' ); ?>
			</p>

			<table class="widefat striped wmds-table">
				<tbody>
					<tr>
						<td><?php esc_html_e( 'Installed version', 'eingeparkt' ); ?></td>
						<td>
							<?php echo esc_html( WMDS_VERSION ); ?>
							<?php if ( $newer ) : ?>
								<strong>
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: version number of the available release. */
											__( '- version %s is available', 'eingeparkt' ),
											$state['version']
										)
									);
									?>
								</strong>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Vehicles published', 'eingeparkt' ); ?></td>
						<td><?php echo esc_html( isset( $counts->publish ) ? (string) (int) $counts->publish : '0' ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Post type', 'eingeparkt' ); ?></td>
						<td><code><?php echo esc_html( WMDS_CPT ); ?></code></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Placing vehicles', 'eingeparkt' ); ?></td>
						<td>
							<a href="<?php echo esc_url( WMDS_Status::settings_url( 'embed' ) ); ?>">
								<?php esc_html_e( 'Blocks, shortcodes and widgets', 'eingeparkt' ); ?>
							</a>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Author', 'eingeparkt' ); ?></td>
						<td>
							<a href="https://yl33ly.dev" target="_blank" rel="noopener noreferrer">yl33ly</a>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Licence', 'eingeparkt' ); ?></td>
						<td>GPL-2.0-or-later</td>
					</tr>
				</tbody>
			</table>
		</div>

		<div class="wmds-card">
			<h2><?php esc_html_e( 'Help and source', 'eingeparkt' ); ?></h2>
			<ul class="wmds-links">
				<li>
					<a href="https://github.com/dmnktoe/eingeparkt" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Source code on GitHub', 'eingeparkt' ); ?>
					</a>
				</li>
				<li>
					<a href="https://github.com/dmnktoe/eingeparkt/issues" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Report a problem', 'eingeparkt' ); ?>
					</a>
				</li>
				<li>
					<a href="https://github.com/dmnktoe/eingeparkt/releases" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Release notes', 'eingeparkt' ); ?>
					</a>
				</li>
				<li>
					<a href="https://services.mobile.de/manual/search-api.html" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'mobile.de Search API documentation', 'eingeparkt' ); ?>
					</a>
				</li>
			</ul>

			<p class="description">
				<?php esc_html_e( 'Not affiliated with mobile.de. Access to the Search API is arranged with mobile.de directly.', 'eingeparkt' ); ?>
			</p>
		</div>
		<?php
	}
}
