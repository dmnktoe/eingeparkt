<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Tab_License {
	public static function render() {
		$license = WMDS_License::state();

		if ( WMDS_License::ACTIVE !== $license['status'] ) {
			self::form();
		}
		if ( '' !== $license['key'] ) {
			self::help( $license );
		}
	}

	/**
	 * @param array $license
	 * @return array{severity:string,label:string,explanation:string}
	 */
	private static function verdict( array $license ) {
		switch ( $license['status'] ) {
			case WMDS_License::ACTIVE:
				return array(
					'severity'    => 'ok',
					'label'       => __( 'Licence active', 'eingeparkt' ),
					'explanation' => __( 'New versions arrive like the updates of any other plugin.', 'eingeparkt' ),
				);

			case WMDS_License::EXPIRED:
				return array(
					'severity'    => 'warning',
					'label'       => __( 'Licence ended', 'eingeparkt' ),
					'explanation' => __( 'Your vehicles and the enquiries keep working. New versions are no longer installed.', 'eingeparkt' ),
				);

			case WMDS_License::INACTIVE:
				return array(
					'severity'    => 'warning',
					'label'       => __( 'Not activated for this site', 'eingeparkt' ),
					'explanation' => __( 'The key is valid but not in use at this address, for example because the site has moved.', 'eingeparkt' ),
				);

			default:
				return array(
					'severity'    => 'error',
					'label'       => __( 'Licence key unknown', 'eingeparkt' ),
					'explanation' => __( 'The licence server does not know this key.', 'eingeparkt' ),
				);
		}
	}

	/** @param array $license */
	public static function render_card( array $license ) {
		$verdict = self::verdict( $license );
		$active  = WMDS_License::ACTIVE === $license['status'];
		?>
		<div class="wmds-status-card">
			<div class="wmds-status-text">
				<h2><span class="wmds-bar-dot wmds-sev-<?php echo esc_attr( $verdict['severity'] ); ?>" aria-hidden="true"></span><?php echo esc_html( $verdict['label'] ); ?></h2>
				<p class="wmds-status-explanation"><?php echo esc_html( $verdict['explanation'] ); ?></p>
				<div class="wmds-status-actions">
					<?php
					if ( WMDS_License::INACTIVE === $license['status'] ) {
						WMDS_Admin_Ui::action_button( 'license-activate', __( 'Activate for this site', 'eingeparkt' ), 'primary' );
					}
					if ( self::billed( $license ) ) {
						WMDS_Admin_Ui::action_button( 'license-portal', __( 'Manage subscription', 'eingeparkt' ), 'secondary' );
					}
					WMDS_Admin_Ui::action_button(
						'license-deactivate',
						$active ? __( 'Deactivate', 'eingeparkt' ) : __( 'Remove key', 'eingeparkt' ),
						'secondary',
						__( 'Remove the licence key from this site? Updates stop until a key is entered again.', 'eingeparkt' )
					);
					?>
				</div>
			</div>

			<ul class="wmds-metrics">
				<li>
					<div>
						<span class="wmds-metric-label"><?php esc_html_e( 'Licence key', 'eingeparkt' ); ?></span>
						<span class="wmds-metric-value"><?php echo esc_html( WMDS_License::masked( $license['key'] ) ); ?></span>
						<?php if ( '' !== $license['plan'] ) : ?>
							<span class="wmds-metric-note"><?php echo esc_html( $license['plan'] ); ?></span>
						<?php endif; ?>
					</div>
				</li>
				<?php if ( $license['sites'] > 0 ) : ?>
					<li>
						<div>
							<span class="wmds-metric-label"><?php esc_html_e( 'Sites', 'eingeparkt' ); ?></span>
							<span class="wmds-metric-value">
								<?php
								/* translators: 1: number of sites using the key, 2: number of sites the licence covers. */
								echo esc_html( sprintf( __( '%1$d of %2$d', 'eingeparkt' ), $license['used'], $license['sites'] ) );
								?>
							</span>
						</div>
					</li>
				<?php endif; ?>
				<?php if ( $license['expires'] > 0 ) : ?>
					<li>
						<div>
							<span class="wmds-metric-label">
								<?php
								if ( WMDS_License::EXPIRED === $license['status'] ) {
									esc_html_e( 'Paid until', 'eingeparkt' );
								} elseif ( $license['ends'] ) {
									esc_html_e( 'Ends on', 'eingeparkt' );
								} else {
									esc_html_e( 'Renews on', 'eingeparkt' );
								}
								?>
							</span>
							<span class="wmds-metric-value"><?php echo esc_html( wp_date( get_option( 'date_format' ), $license['expires'] ) ); ?></span>
						</div>
					</li>
				<?php endif; ?>
			</ul>
		</div>
		<?php
	}

	/**
	 * @param array $license
	 * @return bool
	 */
	private static function billed( array $license ) {
		return WMDS_License::UNKNOWN !== $license['status'] && ! $license['manual'];
	}

	/** @param array $license */
	private static function help( array $license ) {
		?>
		<div class="wmds-card">
			<h2><?php esc_html_e( 'Good to know', 'eingeparkt' ); ?></h2>
			<p><?php esc_html_e( 'Moving to another site? Deactivate the key here first, then enter it there.', 'eingeparkt' ); ?></p>
			<?php if ( self::billed( $license ) ) : ?>
				<p><?php esc_html_e( 'Manage subscription leads to Stripe: invoices, payment method, cancellation.', 'eingeparkt' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function form() {
		?>
		<div class="wmds-card">
			<h2><?php esc_html_e( 'Enter a licence key', 'eingeparkt' ); ?></h2>
			<p><?php esc_html_e( 'With a licence, new versions are installed in WordPress. Everything else works without one.', 'eingeparkt' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wmds-license-form">
				<?php wp_nonce_field( WMDS_Admin::NONCE ); ?>
				<input type="hidden" name="action" value="wmds">
				<input type="hidden" name="wmds_action" value="license-activate">
				<label for="wmds-license-key"><?php esc_html_e( 'Licence key', 'eingeparkt' ); ?></label>
				<input type="text" id="wmds-license-key" name="wmds_license_key" class="regular-text code" placeholder="EP-XXXXX-XXXXX-XXXXX-XXXXX-XXXXX" autocomplete="off" spellcheck="false" required>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Activate', 'eingeparkt' ); ?></button>
			</form>

			<p>
				<a href="<?php echo esc_url( WMDS_License::buy_url() ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Buy a licence', 'eingeparkt' ); ?>
				</a>
			</p>
			<p class="description"><?php esc_html_e( 'The licence server receives the key, the address of this site and the plugin version. No vehicle, enquiry or visitor data is sent.', 'eingeparkt' ); ?></p>
		</div>
		<?php
	}
}
