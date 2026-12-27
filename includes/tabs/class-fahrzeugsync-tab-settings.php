<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Tab_Settings {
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
		Fahrzeugsync_Admin_Ui::form_open( 'settings' );

		self::credentials();
		self::inventory();
		self::schedule( $status );
		self::website();
		self::alerts();

		submit_button( __( 'Save settings', 'fahrzeugsync' ) );
		echo '</form>';

		if ( Fahrzeugsync_Settings::is_configured() ) {
			self::forget();
		}
	}

	/** @return array<string,string> */
	public static function languages() {
		return array(
			'de' => __( 'German', 'fahrzeugsync' ),
			'en' => __( 'English', 'fahrzeugsync' ),
			'fr' => __( 'French', 'fahrzeugsync' ),
			'it' => __( 'Italian', 'fahrzeugsync' ),
			'es' => __( 'Spanish', 'fahrzeugsync' ),
			'nl' => __( 'Dutch', 'fahrzeugsync' ),
			'pl' => __( 'Polish', 'fahrzeugsync' ),
		);
	}

	private static function credentials() {
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'API credentials', 'fahrzeugsync' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="fahrzeugsync_username"><?php esc_html_e( 'Username', 'fahrzeugsync' ); ?> <span class="fahrzeugsync-required">*</span></label>
					</th>
					<td>
						<input name="fahrzeugsync_username" id="fahrzeugsync_username" type="text" class="regular-text"
							value="<?php echo esc_attr( Fahrzeugsync_Settings::username() ); ?>">
						<p class="description"><?php esc_html_e( 'Your mobile.de API username.', 'fahrzeugsync' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="fahrzeugsync_password"><?php esc_html_e( 'Password', 'fahrzeugsync' ); ?> <span class="fahrzeugsync-required">*</span></label>
					</th>
					<td>
						<span class="fahrzeugsync-password">
							<input name="fahrzeugsync_password" id="fahrzeugsync_password" type="password" class="regular-text"
								autocomplete="new-password"
								placeholder="<?php echo Fahrzeugsync_Settings::password() ? esc_attr__( '········ (stored)', 'fahrzeugsync' ) : ''; ?>">
							<button type="button" class="button button-secondary fahrzeugsync-toggle-password"
								data-target="fahrzeugsync_password"
								aria-label="<?php esc_attr_e( 'Show password', 'fahrzeugsync' ); ?>">
								<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
							</button>
						</span>
						<p class="description">
							<?php esc_html_e( 'Stored unencrypted in the WordPress database, as is usual for options. Leave empty to keep the stored password.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	private static function inventory() {
		$mode = ( '' === Fahrzeugsync_Settings::seller_id() && '' !== Fahrzeugsync_Settings::dealer() ) ? 'dealer' : 'id';
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Which inventory', 'fahrzeugsync' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Use only one of the two options. Saving clears the other.', 'fahrzeugsync' ); ?>
			</p>

			<fieldset class="fahrzeugsync-seller-modes">
				<label class="fahrzeugsync-mode">
					<input type="radio" name="fahrzeugsync_seller_mode" value="id" <?php checked( $mode, 'id' ); ?>>
					<span><strong><?php esc_html_e( 'Seller ID', 'fahrzeugsync' ); ?></strong>
						<em><?php esc_html_e( 'recommended', 'fahrzeugsync' ); ?></em></span>
				</label>
				<div class="fahrzeugsync-mode-body" data-fahrzeugsync-mode="id">
					<input name="fahrzeugsync_seller_id" id="fahrzeugsync_seller_id" type="text" class="regular-text"
						inputmode="numeric" placeholder="<?php esc_attr_e( 'e.g. 12345678', 'fahrzeugsync' ); ?>"
						value="<?php echo esc_attr( Fahrzeugsync_Settings::seller_id() ); ?>">
					<p class="description">
						<?php esc_html_e( 'The dealer\'s numeric identifier. This is the method mobile.de documents for querying an inventory.', 'fahrzeugsync' ); ?>
					</p>
				</div>

				<label class="fahrzeugsync-mode">
					<input type="radio" name="fahrzeugsync_seller_mode" value="dealer" <?php checked( $mode, 'dealer' ); ?>>
					<span><strong><?php esc_html_e( 'Dealer name (vanity)', 'fahrzeugsync' ); ?></strong>
						<em><?php esc_html_e( 'undocumented', 'fahrzeugsync' ); ?></em></span>
				</label>
				<div class="fahrzeugsync-mode-body" data-fahrzeugsync-mode="dealer">
					<input name="fahrzeugsync_dealer" id="fahrzeugsync_dealer" type="text" class="regular-text"
						placeholder="<?php esc_attr_e( 'e.g. EXAMPLEDEALER', 'fahrzeugsync' ); ?>"
						value="<?php echo esc_attr( Fahrzeugsync_Settings::dealer() ); ?>">
					<p class="description">
						<?php
						printf(
							/* translators: %s: the URL pattern home.mobile.de/NAME, already marked up. */
							esc_html__( 'The name from %s. This parameter is undocumented and may not be supported by mobile.de in the long term.', 'fahrzeugsync' ),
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
			'fahrzeugsync_5min'  => __( 'Every 5 minutes', 'fahrzeugsync' ),
			'fahrzeugsync_15min' => __( 'Every 15 minutes (recommended)', 'fahrzeugsync' ),
			'fahrzeugsync_30min' => __( 'Every 30 minutes', 'fahrzeugsync' ),
			'fahrzeugsync_60min' => __( 'Hourly', 'fahrzeugsync' ),
			'daily'              => __( 'Once a day', 'fahrzeugsync' ),
		);
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Synchronisation', 'fahrzeugsync' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="fahrzeugsync_interval"><?php esc_html_e( 'Run every', 'fahrzeugsync' ); ?></label></th>
					<td>
						<select name="fahrzeugsync_interval" id="fahrzeugsync_interval">
							<?php foreach ( $intervals as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( Fahrzeugsync_Settings::interval(), $key ); ?>>
									<?php echo esc_html( $label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'Each run retrieves the listings changed since the last one and checks whether mobile.de still lists as many vehicles as the site shows. If not, the run reads the whole inventory and removes the vehicles that are gone. A full sync also runs once a day.', 'fahrzeugsync' ); ?>
						</p>
						<p class="description">
							<?php
							printf(
								'%s <strong>%s</strong>',
								esc_html__( 'Next scheduled run:', 'fahrzeugsync' ),
								esc_html( $status['next'] ? Fahrzeugsync_Status::local_time( $status['next'] ) : __( 'not scheduled', 'fahrzeugsync' ) )
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="fahrzeugsync_language"><?php esc_html_e( 'Label language', 'fahrzeugsync' ); ?></label></th>
					<td>
						<select name="fahrzeugsync_language" id="fahrzeugsync_language">
							<option value="" <?php selected( '', (string) Fahrzeugsync_Settings::get( 'language' ) ); ?>>
								<?php esc_html_e( 'Site language', 'fahrzeugsync' ); ?>
							</option>
							<?php foreach ( self::languages() as $code => $label ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>" <?php selected( (string) Fahrzeugsync_Settings::get( 'language' ), $code ); ?>>
									<?php echo esc_html( $label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'Language of the reference data labels (transmission, fuel, colours …). Labels are applied during import, so a change takes effect after the next full sync.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'How runs are triggered', 'fahrzeugsync' ); ?></th>
					<td><?php self::cron_explainer(); ?></td>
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
					__( '<strong>WP-Cron is disabled</strong> (%1$s). This is the recommended setting, provided a system cron calls %2$s or %3$s regularly. Otherwise, no synchronisation takes place.', 'fahrzeugsync' ),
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
				__( '<strong>WP-Cron is triggered by page views, not by a timer.</strong> On sites with little traffic, runs are delayed accordingly. A more reliable option is %s together with a cron job at your host.', 'fahrzeugsync' ),
				'<code>define( \'DISABLE_WP_CRON\', true );</code>'
			)
		);
		echo '</p>';
		echo '<pre class="fahrzeugsync-code">*/15 * * * * cd /path/to/site &amp;&amp; wp cron event run --due-now</pre>';
	}

	private static function website() {
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Website', 'fahrzeugsync' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="fahrzeugsync_slug"><?php esc_html_e( 'Address', 'fahrzeugsync' ); ?></label></th>
					<td>
						<code><?php echo esc_html( untrailingslashit( home_url() ) ); ?>/</code>
						<input type="text" name="fahrzeugsync_slug" id="fahrzeugsync_slug" class="regular-text code"
							value="<?php echo esc_attr( Fahrzeugsync_Settings::slug() ); ?>"
							placeholder="<?php echo esc_attr( Fahrzeugsync_Settings::DEFAULT_SLUG ); ?>">
						<code>/</code>
						<p class="description">
							<?php
							echo wp_kses_post(
								sprintf(
									/* translators: %s: the default slug. */
									esc_html__( 'The archive and all vehicle pages are available under this address. If empty, %s is used. After a change, links to the previous address no longer work.', 'fahrzeugsync' ),
									'<code>' . esc_html( Fahrzeugsync_Settings::DEFAULT_SLUG ) . '</code>'
								)
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Similar vehicles', 'fahrzeugsync' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="fahrzeugsync_similar_enabled" value="yes"
								<?php checked( Fahrzeugsync_Settings::flag( 'similar_enabled' ) ); ?>>
							<?php esc_html_e( 'Show similar vehicles at the end of a vehicle page', 'fahrzeugsync' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Vehicles of the same make first, then those closest in price.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Sharing', 'fahrzeugsync' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="fahrzeugsync_share_enabled" value="yes"
								<?php checked( Fahrzeugsync_Settings::flag( 'share_enabled' ) ); ?>>
							<?php esc_html_e( 'Offer sharing by WhatsApp, Facebook and e-mail on a vehicle page', 'fahrzeugsync' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Plain links: nothing is loaded from those services and nothing is sent to them until a visitor clicks. Copying the link is offered as well, and on phones the system\'s own share menu.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Price signals', 'fahrzeugsync' ); ?></th>
					<td>
						<fieldset>
							<label>
								<input type="checkbox" name="fahrzeugsync_price_rating" value="yes"
									<?php checked( Fahrzeugsync_Settings::flag( 'price_rating' ) ); ?>>
								<?php esc_html_e( 'Show the mobile.de price rating and offer it as a filter', 'fahrzeugsync' ); ?>
							</label><br>
							<label>
								<input type="checkbox" name="fahrzeugsync_price_reduced" value="yes"
									<?php checked( Fahrzeugsync_Settings::flag( 'price_reduced' ) ); ?>>
								<?php esc_html_e( 'Mark a price reduction with the previous price struck through', 'fahrzeugsync' ); ?>
							</label><br>
							<label>
								<input type="checkbox" name="fahrzeugsync_new_badge" value="yes"
									<?php checked( Fahrzeugsync_Settings::flag( 'new_badge' ) ); ?>>
								<?php esc_html_e( 'Mark vehicles listed in the last seven days as just arrived', 'fahrzeugsync' ); ?>
							</label>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'The struck-through price is the lowest price of the 30 days before the reduction, as the German Price Indication Ordinance (PAngV) requires. It is taken from the prices this site has seen, so a reduction is shown only once the site has watched the vehicle for 30 days before it.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	private static function alerts() {
		$cooldowns = array(
			3600  => __( 'At most once an hour', 'fahrzeugsync' ),
			21600 => __( 'At most every six hours', 'fahrzeugsync' ),
			43200 => __( 'At most every twelve hours', 'fahrzeugsync' ),
			86400 => __( 'At most once a day', 'fahrzeugsync' ),
		);
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Notifications about problems', 'fahrzeugsync' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'When enabled, an e-mail is sent if a run fails or is overdue — once per problem, not for every run. An e-mail is also sent once the sync is working again.', 'fahrzeugsync' ); ?>
			</p>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Notifications', 'fahrzeugsync' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="fahrzeugsync_alerts_enabled" value="yes"
								<?php checked( Fahrzeugsync_Alerts::enabled() ); ?>>
							<?php esc_html_e( 'Send an e-mail notification when the sync encounters a problem', 'fahrzeugsync' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="fahrzeugsync_alerts_recipient"><?php esc_html_e( 'Send to', 'fahrzeugsync' ); ?></label>
					</th>
					<td>
						<input name="fahrzeugsync_alerts_recipient" id="fahrzeugsync_alerts_recipient" type="text" class="regular-text"
							placeholder="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>"
							value="<?php echo esc_attr( (string) Fahrzeugsync_Settings::get( 'alerts_recipient' ) ); ?>">
						<p class="description">
							<?php esc_html_e( 'Separate multiple addresses with commas. If empty, the site administrator\'s e-mail address is used.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="fahrzeugsync_alerts_cooldown"><?php esc_html_e( 'How often at most', 'fahrzeugsync' ); ?></label>
					</th>
					<td>
						<select name="fahrzeugsync_alerts_cooldown" id="fahrzeugsync_alerts_cooldown">
							<?php foreach ( $cooldowns as $seconds => $label ) : ?>
								<option value="<?php echo esc_attr( $seconds ); ?>"
									<?php selected( Fahrzeugsync_Alerts::cooldown(), $seconds ); ?>>
									<?php echo esc_html( $label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'Applies when the same problem recurs. New problems and the recovery notice are sent immediately.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Weekly summary', 'fahrzeugsync' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="fahrzeugsync_alerts_weekly" value="yes"
								<?php checked( Fahrzeugsync_Settings::flag( 'alerts_weekly' ) ); ?>>
							<?php esc_html_e( 'Send a weekly summary, even if there are no problems', 'fahrzeugsync' ); ?>
						</label>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	private static function forget() {
		?>
		<div class="fahrzeugsync-card fahrzeugsync-danger-card">
			<h2><?php esc_html_e( 'Delete credentials', 'fahrzeugsync' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Removes the username, password and seller ID or dealer name from the database. Vehicles already imported are kept.', 'fahrzeugsync' ); ?>
			</p>
			<?php
			Fahrzeugsync_Admin_Ui::action_button(
				'forget',
				__( 'Delete credentials', 'fahrzeugsync' ),
				'delete',
				__( 'Delete the stored credentials?', 'fahrzeugsync' )
			);
			?>
		</div>
		<?php
	}
}
