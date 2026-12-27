<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Tab_Enquiries {
	/** @return string[] */
	public static function fields() {
		return array(
			'enquiry_enabled',
			'enquiry_recipient',
			'enquiry_copy_seller',
			'enquiry_autoreply',
			'enquiry_store',
			'enquiry_consent',
			'enquiry_challenge',
			'enquiry_spam_words',
			'enquiry_blocklist',
		);
	}

	public static function render() {
		self::received();

		Fahrzeugsync_Admin_Ui::form_open( 'enquiries' );
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'The form on a vehicle page', 'fahrzeugsync' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Visitors can send an enquiry directly from the vehicle page. You receive it by e-mail, including the vehicle concerned; it is also stored under Vehicles → Enquiries so that it is retained if the e-mail is not delivered.', 'fahrzeugsync' ); ?>
			</p>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enquiry form', 'fahrzeugsync' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="fahrzeugsync_enquiry_enabled" value="yes"
								<?php checked( Fahrzeugsync_Settings::flag( 'enquiry_enabled' ) ); ?>>
							<?php esc_html_e( 'Show it on every vehicle page', 'fahrzeugsync' ); ?>
						</label>
						<p class="description">
							<?php
							printf(
								/* translators: %s: the shortcode, already marked up. */
								esc_html__( 'When disabled, the form only appears where %s is inserted.', 'fahrzeugsync' ),
								'<code>[vehicle-enquiry]</code>'
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="fahrzeugsync_enquiry_recipient"><?php esc_html_e( 'Send to', 'fahrzeugsync' ); ?></label>
					</th>
					<td>
						<input name="fahrzeugsync_enquiry_recipient" id="fahrzeugsync_enquiry_recipient" type="text" class="regular-text"
							placeholder="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>"
							value="<?php echo esc_attr( (string) Fahrzeugsync_Settings::get( 'enquiry_recipient' ) ); ?>">
						<p class="description">
							<?php esc_html_e( 'Separate multiple addresses with commas. If empty, the site administrator\'s e-mail address is used.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Also to the seller', 'fahrzeugsync' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="fahrzeugsync_enquiry_copy_seller" value="yes"
								<?php checked( Fahrzeugsync_Settings::flag( 'enquiry_copy_seller' ) ); ?>>
							<?php esc_html_e( 'Send a copy to the address stored in the feed for this vehicle', 'fahrzeugsync' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Confirmation', 'fahrzeugsync' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="fahrzeugsync_enquiry_autoreply" value="yes"
								<?php checked( Fahrzeugsync_Settings::flag( 'enquiry_autoreply' ) ); ?>>
							<?php esc_html_e( 'Send the enquirer a copy of their message', 'fahrzeugsync' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Keep a record', 'fahrzeugsync' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="fahrzeugsync_enquiry_store" value="yes"
								<?php checked( Fahrzeugsync_Settings::flag( 'enquiry_store' ) ); ?>>
							<?php esc_html_e( 'Store every enquiry in the database', 'fahrzeugsync' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Without this option, an enquiry exists only as an e-mail. If delivery fails, it is no longer available.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="fahrzeugsync_enquiry_consent"><?php esc_html_e( 'Privacy notice', 'fahrzeugsync' ); ?></label>
					</th>
					<td>
						<textarea name="fahrzeugsync_enquiry_consent" id="fahrzeugsync_enquiry_consent" rows="3" class="large-text"><?php echo esc_textarea( (string) Fahrzeugsync_Settings::get( 'enquiry_consent' ) ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Displayed next to a checkbox that must be ticked. Leave empty if no consent is required. Links are allowed.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>

		<?php self::spam(); ?>

		<?php submit_button( __( 'Save', 'fahrzeugsync' ) ); ?>
		</form>

		<?php
		self::mail();
	}

	private static function spam() {
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Spam protection', 'fahrzeugsync' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Every form has a hidden field that only robots fill in and refuses messages sent within seconds of opening the page. What a person types in passes those checks; the lists below catch it. An enquiry recognised as spam is not mailed to anyone, is stored under Vehicles → Enquiries → Spam and deleted after 30 days.', 'fahrzeugsync' ); ?>
			</p>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Proof of work', 'fahrzeugsync' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="fahrzeugsync_enquiry_challenge" value="yes"
								<?php checked( Fahrzeugsync_Settings::flag( 'enquiry_challenge' ) ); ?>>
							<?php esc_html_e( 'The visitor\'s browser solves a small computing task before the form is sent', 'fahrzeugsync' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Works like ALTCHA, without a puzzle to click and without an external service: nothing leaves the site, no cookie is set. Visitors notice nothing, but the form can then only be sent with JavaScript enabled. Scripts that post the form directly no longer get through.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="fahrzeugsync_enquiry_spam_words"><?php esc_html_e( 'Spam words', 'fahrzeugsync' ); ?></label>
					</th>
					<td>
						<textarea name="fahrzeugsync_enquiry_spam_words" id="fahrzeugsync_enquiry_spam_words" rows="4" class="large-text code"><?php echo esc_textarea( (string) Fahrzeugsync_Settings::get( 'enquiry_spam_words' ) ); ?></textarea>
						<p class="description">
							<?php
							printf(
								/* translators: %s: the words that are always checked. */
								esc_html__( 'One word or phrase per line; an enquiry whose name or message contains one is spam. Always checked: %s. A message with three or more links is spam too.', 'fahrzeugsync' ),
								'<code>' . esc_html( implode( ', ', Fahrzeugsync_Spam::builtin_words() ) ) . '</code>'
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="fahrzeugsync_enquiry_blocklist"><?php esc_html_e( 'Blocked senders', 'fahrzeugsync' ); ?></label>
					</th>
					<td>
						<textarea name="fahrzeugsync_enquiry_blocklist" id="fahrzeugsync_enquiry_blocklist" rows="4" class="large-text code" placeholder="@example.com"><?php echo esc_textarea( (string) Fahrzeugsync_Settings::get( 'enquiry_blocklist' ) ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'One e-mail address or domain (@example.com) per line. "Mark as spam" adds the sender here: the whole domain for a company address, only the address for providers such as gmail.com or web.de. "Not spam" removes it again.', 'fahrzeugsync' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	private static function received() {
		$new         = Fahrzeugsync_Leads::count_new();
		$spam        = Fahrzeugsync_Leads::count_spam();
		$undelivered = Fahrzeugsync_Leads::count_undelivered();
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Received enquiries', 'fahrzeugsync' ); ?></h2>
			<p>
				<?php
				echo esc_html(
					$new
						/* translators: %d: number of enquiries not yet answered. */
						? sprintf( _n( '%d enquiry has not been answered yet.', '%d enquiries have not been answered yet.', $new, 'fahrzeugsync' ), $new )
						: __( 'All enquiries have been answered.', 'fahrzeugsync' )
				);
				?>
			</p>
			<?php if ( $undelivered ) : ?>
				<p class="fahrzeugsync-lead-undelivered">
					<?php
					/* translators: %d: number of unanswered enquiries whose e-mail did not go out. */
					echo esc_html( sprintf( __( 'Not sent by e-mail: %d', 'fahrzeugsync' ), $undelivered ) );
					?>
				</p>
			<?php endif; ?>
			<?php if ( $spam ) : ?>
				<p class="description">
					<?php
					/* translators: %d: number of enquiries kept as spam. */
					echo esc_html( sprintf( _n( '%d enquiry is kept as spam.', '%d enquiries are kept as spam.', $spam, 'fahrzeugsync' ), $spam ) );
					?>
				</p>
			<?php endif; ?>
			<p>
				<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . Fahrzeugsync_Leads::CPT ) ); ?>">
					<?php esc_html_e( 'Open the enquiries', 'fahrzeugsync' ); ?>
				</a>
				<?php if ( $undelivered ) : ?>
					<a class="button" href="<?php echo esc_url( Fahrzeugsync_Leads::view_url( Fahrzeugsync_Leads::VIEW_UNDELIVERED ) ); ?>">
						<?php esc_html_e( 'Not delivered', 'fahrzeugsync' ); ?>
					</a>
				<?php endif; ?>
				<?php if ( $spam ) : ?>
					<a class="button" href="<?php echo esc_url( Fahrzeugsync_Leads::view_url( Fahrzeugsync_Leads::VIEW_SPAM ) ); ?>">
						<?php esc_html_e( 'Spam', 'fahrzeugsync' ); ?>
					</a>
				<?php endif; ?>
			</p>
		</div>
		<?php
	}

	private static function mail() {
		$found     = Fahrzeugsync_Smtp::detect();
		$transport = $found ? Fahrzeugsync_Smtp::transport( $found['key'] ) : '';
		$sound     = Fahrzeugsync_Smtp::is_authenticated( $found, $transport );
		$failure   = Fahrzeugsync_Smtp::failure();
		?>
		<div class="fahrzeugsync-card">
			<h2><?php esc_html_e( 'Mail delivery', 'fahrzeugsync' ); ?></h2>

			<p class="fahrzeugsync-requirement-summary <?php echo $sound ? 'fahrzeugsync-requirement-ok' : 'fahrzeugsync-requirement-warn'; ?>">
				<span class="fahrzeugsync-requirement-badge <?php echo $sound ? 'fahrzeugsync-requirement-ok' : 'fahrzeugsync-requirement-warn'; ?>">
					<?php echo esc_html( Fahrzeugsync_Admin_Ui::requirement_marker( $sound ? Fahrzeugsync_Requirements::OK : Fahrzeugsync_Requirements::WARN ) ); ?>
				</span>
				<?php echo esc_html( Fahrzeugsync_Smtp::describe( $found, $transport ) ); ?>
			</p>

			<p class="description">
				<?php esc_html_e( 'Enquiries and alerts are sent with wp_mail(). Without an SMTP plugin this means PHP mail(): no authentication, a sender address chosen by the server, and no confirmation that a message was delivered. Enquiries may therefore end up in spam folders unnoticed.', 'fahrzeugsync' ); ?>
			</p>

			<?php if ( $failure ) : ?>
				<table class="widefat striped fahrzeugsync-table">
					<tbody>
						<tr>
							<td><?php esc_html_e( 'Last mail error', 'fahrzeugsync' ); ?></td>
							<td>
								<?php echo esc_html( $failure['message'] ); ?>
								<p class="description">
									<?php Fahrzeugsync_Admin_Ui::print_time( $failure['time'], 'relative' ); ?>
								</p>
							</td>
						</tr>
					</tbody>
				</table>
				<p class="description">
					<?php esc_html_e( 'Recorded for all e-mails sent by this site, not only those of the plugin. The notice is removed automatically once an e-mail has been sent successfully.', 'fahrzeugsync' ); ?>
				</p>
			<?php endif; ?>

			<p>
				<?php Fahrzeugsync_Admin_Ui::action_button( 'test-mail', __( 'Send a test mail', 'fahrzeugsync' ), 'secondary', '', 'enquiries' ); ?>
			</p>
			<p class="description">
				<?php
				printf(
					/* translators: %s: the addresses enquiries are sent to. */
					esc_html__( 'Enquiries: %s', 'fahrzeugsync' ),
					'<strong>' . esc_html( implode( ', ', Fahrzeugsync_Lead_Mail::recipients() ) ) . '</strong>'
				);
				if ( Fahrzeugsync_Alerts::enabled() ) {
					echo '<br>';
					printf(
						/* translators: %s: the addresses sync alerts are sent to. */
						esc_html__( 'Sync alerts: %s', 'fahrzeugsync' ),
						'<strong>' . esc_html( implode( ', ', Fahrzeugsync_Alerts::recipients() ) ) . '</strong>'
					);
				}
				?>
			</p>
		</div>
		<?php
	}
}
