<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Tab_Settings {
	/** @return string[] */
	public static function fields() {
		return array(
			'username',
			'password',
			'seller_id',
			'dealer',
			'interval',
			'language',
			'slug',
			'similar_enabled',
			'share_enabled',
			'price_rating',
			'price_reduced',
			'new_badge',
			'alerts_enabled',
			'alerts_recipient',
			'alerts_cooldown',
			'alerts_weekly',
		);
	}

	/** @param array $status */
	public static function render( array $status ) {
		WMDS_Admin_Ui::form_open( 'settings' );

		self::credentials();
		self::inventory();
		self::schedule( $status );
		self::website();
		self::alerts();

		submit_button( __( 'Save settings', 'eingeparkt' ) );
		echo '</form>';

		if ( WMDS_Settings::is_configured() ) {
			self::forget();
		}
	}

	/** @return array<string,string> */
	public static function languages() {
		return array(
			'de' => __( 'German', 'eingeparkt' ),
			'en' => __( 'English', 'eingeparkt' ),
			'fr' => __( 'French', 'eingeparkt' ),
			'it' => __( 'Italian', 'eingeparkt' ),
			'es' => __( 'Spanish', 'eingeparkt' ),
			'nl' => __( 'Dutch', 'eingeparkt' ),
			'pl' => __( 'Polish', 'eingeparkt' ),
		);
	}

	private static function credentials() {
		?>
		<div class="wmds-card">
			<h2><?php esc_html_e( 'Login for mobile.de', 'eingeparkt' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="wmds_username"><?php esc_html_e( 'Username', 'eingeparkt' ); ?> <span class="wmds-required">*</span></label>
					</th>
					<td>
						<input name="wmds_username" id="wmds_username" type="text" class="regular-text"
							value="<?php echo esc_attr( WMDS_Settings::username() ); ?>">
						<p class="description"><?php esc_html_e( 'You receive the username and password from mobile.de when your access to the Search API is switched on.', 'eingeparkt' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="wmds_password"><?php esc_html_e( 'Password', 'eingeparkt' ); ?> <span class="wmds-required">*</span></label>
					</th>
					<td>
						<span class="wmds-password">
							<input name="wmds_password" id="wmds_password" type="password" class="regular-text"
								autocomplete="new-password"
								placeholder="<?php echo WMDS_Settings::password() ? esc_attr__( '········ (stored)', 'eingeparkt' ) : ''; ?>">
							<button type="button" class="button button-secondary wmds-toggle-password"
								data-target="wmds_password"
								aria-label="<?php esc_attr_e( 'Show password', 'eingeparkt' ); ?>">
								<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
							</button>
						</span>
						<p class="description">
							<?php esc_html_e( 'Stored unencrypted in the WordPress database, as is usual for options. Leave empty to keep the stored password.', 'eingeparkt' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	private static function inventory() {
		$mode = ( '' === WMDS_Settings::seller_id() && '' !== WMDS_Settings::dealer() ) ? 'dealer' : 'id';
		?>
		<div class="wmds-card">
			<h2><?php esc_html_e( 'Your vehicles at mobile.de', 'eingeparkt' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'This tells the website which dealer the vehicles belong to. One of the two is enough.', 'eingeparkt' ); ?>
			</p>

			<fieldset class="wmds-seller-modes">
				<label class="wmds-mode">
					<input type="radio" name="wmds_seller_mode" value="id" <?php checked( $mode, 'id' ); ?>>
					<span><strong><?php esc_html_e( 'Seller ID', 'eingeparkt' ); ?></strong>
						<em><?php esc_html_e( 'recommended', 'eingeparkt' ); ?></em></span>
				</label>
				<div class="wmds-mode-body" data-wmds-mode="id">
					<input name="wmds_seller_id" id="wmds_seller_id" type="text" class="regular-text"
						inputmode="numeric" placeholder="<?php esc_attr_e( 'e.g. 12345678', 'eingeparkt' ); ?>"
						value="<?php echo esc_attr( WMDS_Settings::seller_id() ); ?>">
					<p class="description">
						<?php esc_html_e( 'The dealer\'s number at mobile.de, digits only.', 'eingeparkt' ); ?>
					</p>
				</div>

				<label class="wmds-mode">
					<input type="radio" name="wmds_seller_mode" value="dealer" <?php checked( $mode, 'dealer' ); ?>>
					<span><strong><?php esc_html_e( 'Dealer name', 'eingeparkt' ); ?></strong>
						<em><?php esc_html_e( 'only if you do not have the seller ID', 'eingeparkt' ); ?></em></span>
				</label>
				<div class="wmds-mode-body" data-wmds-mode="dealer">
					<input name="wmds_dealer" id="wmds_dealer" type="text" class="regular-text"
						placeholder="<?php esc_attr_e( 'e.g. EXAMPLEDEALER', 'eingeparkt' ); ?>"
						value="<?php echo esc_attr( WMDS_Settings::dealer() ); ?>">
					<p class="description">
						<?php
						printf(
							/* translators: %s: the URL pattern home.mobile.de/NAME, already marked up. */
							esc_html__( 'The name from %s. This parameter is undocumented and may not be supported by mobile.de in the long term.', 'eingeparkt' ),
							'<code>home.mobile.de/<strong>NAME</strong></code>'
						);
						?>
					</p>
				</div>
			</fieldset>
		</div>
		<?php
	}

	/** @param array $status */
	private static function schedule( array $status ) {
		$intervals = array(
			'wmds_5min'  => __( 'Every 5 minutes', 'eingeparkt' ),
			'wmds_15min' => __( 'Every 15 minutes (recommended)', 'eingeparkt' ),
			'wmds_30min' => __( 'Every 30 minutes', 'eingeparkt' ),
			'wmds_60min' => __( 'Hourly', 'eingeparkt' ),
			'daily'      => __( 'Once a day', 'eingeparkt' ),
		);
		?>
		<div class="wmds-card" id="wmds-schedule">
			<h2><?php esc_html_e( 'Automatic updates', 'eingeparkt' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wmds_interval"><?php esc_html_e( 'Look for changes', 'eingeparkt' ); ?></label></th>
					<td>
						<select name="wmds_interval" id="wmds_interval">
							<?php foreach ( $intervals as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( WMDS_Settings::interval(), $key ); ?>>
									<?php echo esc_html( $label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'New vehicles appear, changes are taken over and sold vehicles disappear, all by itself.', 'eingeparkt' ); ?>
						</p>
						<p class="description">
							<?php
							printf(
								'%s <strong>%s</strong>',
								esc_html__( 'Next automatic update:', 'eingeparkt' ),
								esc_html( $status['next'] ? WMDS_Status::local_time( $status['next'] ) : __( 'not scheduled', 'eingeparkt' ) )
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wmds_language"><?php esc_html_e( 'Language of the vehicle details', 'eingeparkt' ); ?></label></th>
					<td>
						<select name="wmds_language" id="wmds_language">
							<option value="" <?php selected( '', (string) WMDS_Settings::get( 'language' ) ); ?>>
								<?php esc_html_e( 'Site language', 'eingeparkt' ); ?>
							</option>
							<?php foreach ( self::languages() as $code => $label ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>" <?php selected( (string) WMDS_Settings::get( 'language' ), $code ); ?>>
									<?php echo esc_html( $label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'For details such as fuel, transmission and colour. A change shows after the next complete update, at the latest a day later.', 'eingeparkt' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Updates arrive late?', 'eingeparkt' ); ?></th>
					<td>
						<details class="wmds-details">
							<summary><?php esc_html_e( 'Information for your web host', 'eingeparkt' ); ?></summary>
							<?php self::cron_explainer(); ?>
						</details>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	private static function cron_explainer() {
		if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
			echo '<p class="description">';
			echo wp_kses_post(
				sprintf(
					/* translators: 1: DISABLE_WP_CRON, 2: wp cron event run --due-now, 3: wp-cron.php - all marked up as code. */
					__( '<strong>WP-Cron is disabled</strong> (%1$s). This is the recommended setting, provided a system cron calls %2$s or %3$s regularly. Otherwise, no synchronisation takes place.', 'eingeparkt' ),
					'<code>DISABLE_WP_CRON</code>',
					'<code>wp cron event run --due-now</code>',
					'<code>wp-cron.php</code>'
				)
			);
			echo '</p>';

			return;
		}

		echo '<p class="description">';
		echo wp_kses_post(
			sprintf(
				/* translators: %s: the DISABLE_WP_CRON define, already marked up as code. */
				__( '<strong>WP-Cron is triggered by page views, not by a timer.</strong> On sites with little traffic, runs are delayed accordingly. A more reliable option is %s together with a cron job at your host.', 'eingeparkt' ),
				'<code>define( \'DISABLE_WP_CRON\', true );</code>'
			)
		);
		echo '</p>';
		echo '<pre class="wmds-code">*/15 * * * * cd /path/to/site &amp;&amp; wp cron event run --due-now</pre>';
	}

	private static function website() {
		?>
		<div class="wmds-card">
			<h2><?php esc_html_e( 'Website', 'eingeparkt' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wmds_slug"><?php esc_html_e( 'Address', 'eingeparkt' ); ?></label></th>
					<td>
						<code><?php echo esc_html( untrailingslashit( home_url() ) ); ?>/</code>
						<input type="text" name="wmds_slug" id="wmds_slug" class="regular-text code"
							value="<?php echo esc_attr( WMDS_Settings::slug() ); ?>"
							placeholder="<?php echo esc_attr( WMDS_Settings::DEFAULT_SLUG ); ?>">
						<code>/</code>
						<p class="description">
							<?php
							echo wp_kses_post(
								sprintf(
									/* translators: %s: the default slug. */
									esc_html__( 'The archive and all vehicle pages are available under this address. If empty, %s is used. After a change, links to the previous address no longer work.', 'eingeparkt' ),
									'<code>' . esc_html( WMDS_Settings::DEFAULT_SLUG ) . '</code>'
								)
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Similar vehicles', 'eingeparkt' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="wmds_similar_enabled" value="yes"
								<?php checked( WMDS_Settings::flag( 'similar_enabled' ) ); ?>>
							<?php esc_html_e( 'Show similar vehicles at the end of a vehicle page', 'eingeparkt' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Vehicles of the same make first, then those closest in price.', 'eingeparkt' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Sharing', 'eingeparkt' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="wmds_share_enabled" value="yes"
								<?php checked( WMDS_Settings::flag( 'share_enabled' ) ); ?>>
							<?php esc_html_e( 'Offer sharing by WhatsApp, Facebook and e-mail on a vehicle page', 'eingeparkt' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Plain links: nothing is loaded from those services and nothing is sent to them until a visitor clicks. Copying the link is offered as well, and on phones the system\'s own share menu.', 'eingeparkt' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Price signals', 'eingeparkt' ); ?></th>
					<td>
						<fieldset>
							<label>
								<input type="checkbox" name="wmds_price_rating" value="yes"
									<?php checked( WMDS_Settings::flag( 'price_rating' ) ); ?>>
								<?php esc_html_e( 'Show the mobile.de price rating and offer it as a filter', 'eingeparkt' ); ?>
							</label><br>
							<label>
								<input type="checkbox" name="wmds_price_reduced" value="yes"
									<?php checked( WMDS_Settings::flag( 'price_reduced' ) ); ?>>
								<?php esc_html_e( 'Mark a price reduction with the previous price struck through', 'eingeparkt' ); ?>
							</label><br>
							<label>
								<input type="checkbox" name="wmds_new_badge" value="yes"
									<?php checked( WMDS_Settings::flag( 'new_badge' ) ); ?>>
								<?php esc_html_e( 'Mark vehicles listed in the last seven days as just arrived', 'eingeparkt' ); ?>
							</label>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'The struck-through price is the lowest price of the 30 days before the reduction, as the German Price Indication Ordinance (PAngV) requires. It is taken from the prices this site has seen, so a reduction is shown only once the site has watched the vehicle for 30 days before it.', 'eingeparkt' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	private static function alerts() {
		$cooldowns = array(
			3600  => __( 'At most once an hour', 'eingeparkt' ),
			21600 => __( 'At most every six hours', 'eingeparkt' ),
			43200 => __( 'At most every twelve hours', 'eingeparkt' ),
			86400 => __( 'At most once a day', 'eingeparkt' ),
		);
		?>
		<div class="wmds-card">
			<h2><?php esc_html_e( 'Notifications about problems', 'eingeparkt' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'You receive an e-mail when the vehicles can no longer be updated, and another when it works again.', 'eingeparkt' ); ?>
			</p>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Notifications', 'eingeparkt' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="wmds_alerts_enabled" value="yes"
								<?php checked( WMDS_Alerts::enabled() ); ?>>
							<?php esc_html_e( 'Send me an e-mail when the updates stop working', 'eingeparkt' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="wmds_alerts_recipient"><?php esc_html_e( 'Send to', 'eingeparkt' ); ?></label>
					</th>
					<td>
						<input name="wmds_alerts_recipient" id="wmds_alerts_recipient" type="text" class="regular-text"
							placeholder="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>"
							value="<?php echo esc_attr( (string) WMDS_Settings::get( 'alerts_recipient' ) ); ?>">
						<p class="description">
							<?php esc_html_e( 'Separate multiple addresses with commas. If empty, the site administrator\'s e-mail address is used.', 'eingeparkt' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="wmds_alerts_cooldown"><?php esc_html_e( 'How often at most', 'eingeparkt' ); ?></label>
					</th>
					<td>
						<select name="wmds_alerts_cooldown" id="wmds_alerts_cooldown">
							<?php foreach ( $cooldowns as $seconds => $label ) : ?>
								<option value="<?php echo esc_attr( $seconds ); ?>"
									<?php selected( WMDS_Alerts::cooldown(), $seconds ); ?>>
									<?php echo esc_html( $label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'Applies when the same problem recurs. New problems and the recovery notice are sent immediately.', 'eingeparkt' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Weekly summary', 'eingeparkt' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="wmds_alerts_weekly" value="yes"
								<?php checked( WMDS_Settings::flag( 'alerts_weekly' ) ); ?>>
							<?php esc_html_e( 'Send a weekly summary, even if there are no problems', 'eingeparkt' ); ?>
						</label>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	private static function forget() {
		?>
		<div class="wmds-card wmds-danger-card">
			<h2><?php esc_html_e( 'Delete credentials', 'eingeparkt' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Removes the username, password and seller ID or dealer name from the database. Vehicles already imported are kept.', 'eingeparkt' ); ?>
			</p>
			<?php
			WMDS_Admin_Ui::action_button(
				'forget',
				__( 'Delete credentials', 'eingeparkt' ),
				'delete',
				__( 'Delete the stored credentials?', 'eingeparkt' )
			);
			?>
		</div>
		<?php
	}
}
