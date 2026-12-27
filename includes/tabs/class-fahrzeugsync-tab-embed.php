<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Tab_Embed {
	/** @return string[] */
	public static function fields() {
		return array( 'cf7_store', 'cf7_copy_seller', 'facetwp_reindex', 'merchant_enabled', 'merchant_store_code' );
	}

	public static function render() {
		self::usage();

		Fahrzeugsync_Admin_Ui::form_open( 'embed' );
		self::contact_form_7();
		self::facetwp();
		self::merchant();
		submit_button( __( 'Save', 'fahrzeugsync' ) );
		echo '</form>';

		if ( Fahrzeugsync_Merchant::enabled() ) {
			self::merchant_report();
		}
	}

	private static function usage() {
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'How to place vehicles on the site', 'fahrzeugsync' ); ?></h2>
			<p>
				<?php
				echo wp_kses_post(
					sprintf(
						/* translators: 1: post type name, 2: archive URL. */
						esc_html__( 'Blocks in the editor, shortcodes in content or templates, and a dashboard widget in wp-admin. The post type is %1$s; the archive is %2$s.', 'fahrzeugsync' ),
						'<code>' . esc_html( FAHRZEUGSYNC_CPT ) . '</code>',
						'<a href="' . esc_url( home_url( '/' . Fahrzeugsync_Settings::slug() . '/' ) ) . '"><code>/' . esc_html( Fahrzeugsync_Settings::slug() ) . '/</code></a>'
					)
				);
				?>
			</p>
		</div>

		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Blocks', 'fahrzeugsync' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Inserter → fahrzeugsync. Each block renders the matching shortcode.', 'fahrzeugsync' ); ?>
			</p>
			<table class="widefat striped fahrzeugsync-table fahrzeugsync-usage-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Block', 'fahrzeugsync' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Name', 'fahrzeugsync' ); ?></th>
						<th scope="col"><?php esc_html_e( 'What it does', 'fahrzeugsync' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( Fahrzeugsync_Catalog::blocks() as $block ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $block['title'] ); ?></strong></td>
							<td><code><?php echo esc_html( $block['name'] ); ?></code></td>
							<td><?php echo esc_html( $block['description'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Shortcodes', 'fahrzeugsync' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Same attributes as the block sidebar controls.', 'fahrzeugsync' ); ?>
			</p>
			<table class="widefat striped fahrzeugsync-table fahrzeugsync-usage-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Shortcode', 'fahrzeugsync' ); ?></th>
						<th scope="col"><?php esc_html_e( 'What it does', 'fahrzeugsync' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Example', 'fahrzeugsync' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( Fahrzeugsync_Catalog::shortcodes() as $shortcode ) : ?>
						<tr>
							<td>
								<strong><?php echo esc_html( $shortcode['title'] ); ?></strong><br>
								<code>[<?php echo esc_html( $shortcode['tag'] ); ?>]</code>
							</td>
							<td><?php echo esc_html( $shortcode['description'] ); ?></td>
							<td><code class="fahrzeugsync-usage-example"><?php echo esc_html( $shortcode['example'] ); ?></code></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<h3><?php esc_html_e( 'Vehicle list attributes', 'fahrzeugsync' ); ?></h3>
			<table class="widefat striped fahrzeugsync-table fahrzeugsync-usage-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Attribute', 'fahrzeugsync' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Values', 'fahrzeugsync' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Default', 'fahrzeugsync' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><code>posts_per_page</code></td>
						<td><?php esc_html_e( 'Number of vehicles', 'fahrzeugsync' ); ?></td>
						<td><code>6</code></td>
					</tr>
					<tr>
						<td><code>layout</code></td>
						<td><code>grid</code>, <code>list</code></td>
						<td><code>grid</code></td>
					</tr>
					<tr>
						<td><code>columns</code></td>
						<td><code>2</code>, <code>3</code>, <code>4</code></td>
						<td><?php esc_html_e( 'Theme default', 'fahrzeugsync' ); ?></td>
					</tr>
					<tr>
						<td><code>filters</code></td>
						<td><code>yes</code>, <code>no</code></td>
						<td><code>no</code></td>
					</tr>
					<tr>
						<td><code>pagination</code></td>
						<td><code>yes</code>, <code>no</code></td>
						<td><code>no</code></td>
					</tr>
					<tr>
						<td><code>heading</code></td>
						<td><code>h2</code>, <code>h3</code>, <code>h4</code></td>
						<td><code>h3</code></td>
					</tr>
					<tr>
						<td><code>orderby</code> / <code>order</code></td>
						<td><?php esc_html_e( 'WordPress orderby; ASC or DESC', 'fahrzeugsync' ); ?></td>
						<td><code>date</code> / <code>DESC</code></td>
					</tr>
					<tr>
						<td><code>make</code>, <code>model</code>, <code>fuel</code>, …</td>
						<td><?php esc_html_e( 'Any vehicle meta key filters the list', 'fahrzeugsync' ); ?></td>
						<td>—</td>
					</tr>
				</tbody>
			</table>
		</div>

		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Widgets', 'fahrzeugsync' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Admin only. For the front end use a block or shortcode.', 'fahrzeugsync' ); ?>
			</p>
			<table class="widefat striped fahrzeugsync-table fahrzeugsync-usage-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Widget', 'fahrzeugsync' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Where', 'fahrzeugsync' ); ?></th>
						<th scope="col"><?php esc_html_e( 'What it does', 'fahrzeugsync' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( Fahrzeugsync_Catalog::widgets() as $widget ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $widget['title'] ); ?></strong></td>
							<td><?php echo esc_html( $widget['where'] ); ?></td>
							<td><?php echo esc_html( $widget['description'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * @param bool   $active
	 * @param string $version
	 * @param string $name
	 */
	private static function badge( $active, $version, $name ) {
		if ( ! $active ) {
			printf(
				'<p class="fahrzeugsync-requirement-summary"><span class="fahrzeugsync-requirement-badge">%s</span> %s</p>',
				esc_html__( 'Not installed', 'fahrzeugsync' ),
				esc_html(
					sprintf(
						/* translators: %s: name of the third-party plugin. */
						__( '%s is not active on this site. The following settings therefore have no effect.', 'fahrzeugsync' ),
						$name
					)
				)
			);

			return;
		}

		printf(
			'<p class="fahrzeugsync-requirement-summary fahrzeugsync-requirement-ok"><span class="fahrzeugsync-requirement-badge fahrzeugsync-requirement-ok">%s</span> %s</p>',
			esc_html__( 'Active', 'fahrzeugsync' ),
			esc_html( '' === $version ? $name : $name . ' ' . $version )
		);
	}

	private static function contact_form_7() {
		?>
		<div class="fahrzeugsync-card">
			<h2>Contact Form 7</h2>

			<?php self::badge( Fahrzeugsync_Cf7::active(), Fahrzeugsync_Cf7::version(), 'Contact Form 7' ); ?>

			<p class="description">
				<?php esc_html_e( 'A custom form can refer to the vehicle currently being viewed. Mail tags in the form\'s mail template are filled in automatically when the form is submitted from a vehicle page; no additional form field is required.', 'fahrzeugsync' ); ?>
			</p>

			<table class="widefat striped fahrzeugsync-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Mail tag', 'fahrzeugsync' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Value', 'fahrzeugsync' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( Fahrzeugsync_Cf7::properties() as $property => $label ) : ?>
						<tr>
							<td><code>[<?php echo esc_html( Fahrzeugsync_Cf7::TAG . $property ); ?>]</code></td>
							<td><?php echo esc_html( $label ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<p class="description">
				<?php
				printf(
					/* translators: 1: an example form tag, 2: the field option, both already marked up. */
					esc_html__( 'The same values are available as a form tag if they should be submitted with the form: %1$s, where %2$s accepts any of the names above.', 'fahrzeugsync' ),
					'<code>[fahrzeugsync_vehicle vehicle field:price]</code>',
					'<code>field:</code>'
				);
				?>
			</p>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Keep a record', 'fahrzeugsync' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="fahrzeugsync_cf7_store" value="yes"
								<?php checked( Fahrzeugsync_Cf7::stores() ); ?>>
							<?php esc_html_e( 'Store submissions from vehicle pages under Enquiries', 'fahrzeugsync' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Name, e-mail address, phone number and message are taken from the form\'s field names. Submissions from other pages are not recorded.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Also to the seller', 'fahrzeugsync' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="fahrzeugsync_cf7_copy_seller" value="yes"
								<?php checked( Fahrzeugsync_Cf7::copies_seller() ); ?>>
							<?php esc_html_e( 'Add the address stored in the feed for this vehicle as a recipient', 'fahrzeugsync' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Applies only to the e-mail sent to you, not to the confirmation sent to the visitor.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<p class="description">
				<?php
				printf(
					/* translators: %s: link to the Enquiries tab, already marked up. */
					esc_html__( 'The plugin\'s built-in form can be disabled under %s so that only one form appears on a vehicle page.', 'fahrzeugsync' ),
					sprintf(
						'<a href="%s">%s</a>',
						esc_url( Fahrzeugsync_Status::settings_url( 'enquiries' ) ),
						esc_html__( 'Enquiries', 'fahrzeugsync' )
					)
				);
				?>
			</p>
		</div>
		<?php
	}

	private static function facetwp() {
		?>
		<div class="fahrzeugsync-card">
			<h2>FacetWP</h2>

			<?php self::badge( Fahrzeugsync_Facetwp::active(), Fahrzeugsync_Facetwp::version(), 'FacetWP' ); ?>

			<p class="description">
				<?php esc_html_e( 'The plugin includes its own filters and does not require FacetWP. Existing FacetWP setups continue to work: the meta keys are unchanged, appear in the facet source list under "mobile.de" with readable labels, and the filter bar\'s sort orders are also available to FacetWP templates.', 'fahrzeugsync' ); ?>
			</p>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Re-index', 'fahrzeugsync' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="fahrzeugsync_facetwp_reindex" value="yes"
								<?php checked( Fahrzeugsync_Facetwp::reindexes() ); ?>>
							<?php esc_html_e( 'Re-index a vehicle once the sync has finished saving it', 'fahrzeugsync' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'FacetWP indexes when a post is saved. The import saves the post first and the meta data afterwards, so FacetWP\'s automatic index reflects the state before the update, which leads to outdated counts. Keep this enabled unless the index is maintained elsewhere.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}
	private static function merchant() {
		?>
		<div class="fahrzeugsync-card" id="fahrzeugsync-merchant">
			<h2><?php esc_html_e( 'Google vehicle ads', 'fahrzeugsync' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'A feed of the inventory for Google Merchant Center, the basis for vehicle ads with picture, price and location in Google Search. The feed lists passenger cars only and refreshes itself whenever the sync changes a vehicle.', 'fahrzeugsync' ); ?>
			</p>
			<p class="description">
				<?php esc_html_e( 'In Germany and the rest of Europe, vehicle ads are in an open beta: Google enables them for a Merchant Center account on request. The dealership needs a Google Business Profile, whose store code goes below.', 'fahrzeugsync' ); ?>
			</p>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Feed', 'fahrzeugsync' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="fahrzeugsync_merchant_enabled" value="yes"
								<?php checked( Fahrzeugsync_Merchant::enabled() ); ?>>
							<?php esc_html_e( 'Provide the vehicle ads feed', 'fahrzeugsync' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="fahrzeugsync_merchant_store_code"><?php esc_html_e( 'Store code', 'fahrzeugsync' ); ?></label></th>
					<td>
						<input name="fahrzeugsync_merchant_store_code" id="fahrzeugsync_merchant_store_code" type="text" class="regular-text code"
							value="<?php echo esc_attr( Fahrzeugsync_Merchant::store_code() ); ?>">
						<p class="description">
							<?php esc_html_e( 'The store code of the dealership in its Google Business Profile, exactly as written there (letters are case-sensitive).', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	private static function merchant_report() {
		$report = Fahrzeugsync_Merchant::report();
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Vehicle ads feed', 'fahrzeugsync' ); ?></h2>

			<p>
				<label for="fahrzeugsync-merchant-url"><strong><?php esc_html_e( 'Feed address for Merchant Center', 'fahrzeugsync' ); ?></strong></label><br>
				<input id="fahrzeugsync-merchant-url" type="text" class="large-text code" readonly
					value="<?php echo esc_attr( Fahrzeugsync_Merchant::url() ); ?>">
			</p>
			<p class="description">
				<?php esc_html_e( 'Add a primary data source for vehicle ads in Merchant Center and let it fetch this address daily. The address carries a key because the feed lists vehicle identification numbers; keep it to Merchant Center.', 'fahrzeugsync' ); ?>
			</p>

			<?php if ( '' === Fahrzeugsync_Merchant::store_code() ) : ?>
				<div class="notice notice-warning inline">
					<p><?php esc_html_e( 'No store code yet: Google refuses vehicles that do not name the dealership they stand at.', 'fahrzeugsync' ); ?></p>
				</div>
			<?php endif; ?>

			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: vehicles in the feed, 2: vehicles left out. */
						__( '%1$d vehicles in the feed, %2$d left out.', 'fahrzeugsync' ),
						$report['listed'],
						$report['left_out']
					)
				);
				?>
			</p>

			<?php if ( $report['vehicles'] ) : ?>
				<h3><?php esc_html_e( 'Checklist', 'fahrzeugsync' ); ?></h3>
				<table class="widefat striped fahrzeugsync-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Vehicle', 'fahrzeugsync' ); ?></th>
							<th scope="col"><?php esc_html_e( 'In the feed', 'fahrzeugsync' ); ?></th>
							<th scope="col"><?php esc_html_e( 'What is missing', 'fahrzeugsync' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $report['vehicles'] as $item ) : ?>
							<tr>
								<td><a href="<?php echo esc_url( (string) get_edit_post_link( $item['post_id'] ) ); ?>"><?php echo esc_html( $item['title'] ); ?></a></td>
								<td><?php echo $item['listed'] ? esc_html__( 'Yes', 'fahrzeugsync' ) : esc_html__( 'No', 'fahrzeugsync' ); ?></td>
								<td>
									<ul class="fahrzeugsync-merchant-problems">
										<?php foreach ( $item['problems'] as $problem ) : ?>
											<li class="<?php echo $problem['blocking'] ? 'fahrzeugsync-merchant-problem--blocking' : 'fahrzeugsync-merchant-problem--hint'; ?>">
												<?php echo esc_html( $problem['label'] ); ?>
											</li>
										<?php endforeach; ?>
									</ul>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p class="description">
					<?php esc_html_e( 'A vehicle without picture, price, make, model, year, mileage or colour is left out of the feed. The rest is listed and Merchant Center decides; what it rejects it names under Products → Needs attention.', 'fahrzeugsync' ); ?>
				</p>
			<?php elseif ( $report['listed'] ) : ?>
				<p class="fahrzeugsync-requirement-ok"><?php esc_html_e( 'Every vehicle has what the feed needs.', 'fahrzeugsync' ); ?></p>
			<?php endif; ?>

			<p>
				<?php
				Fahrzeugsync_Admin_Ui::action_button(
					'merchant-key',
					__( 'New feed address', 'fahrzeugsync' ),
					'secondary',
					__( 'The current address stops working and Merchant Center needs the new one. Continue?', 'fahrzeugsync' ),
					'embed'
				);
				?>
			</p>
		</div>
		<?php
	}
}
