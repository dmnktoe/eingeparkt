<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahrzeugsync_args = isset( $args ) && is_array( $args ) ? $args : array();

$fahrzeugsync_vehicle_id = isset( $fahrzeugsync_args['vehicle_id'] ) ? (int) $fahrzeugsync_args['vehicle_id'] : 0;
$fahrzeugsync_heading    = isset( $fahrzeugsync_args['heading'] ) && '' !== $fahrzeugsync_args['heading']
	? (string) $fahrzeugsync_args['heading']
	: __( 'Enquire about this vehicle', 'fahrzeugsync' );

$fahrzeugsync_state   = Fahrzeugsync_Lead_Form::state();
$fahrzeugsync_errors  = $fahrzeugsync_state['errors'];
$fahrzeugsync_values  = $fahrzeugsync_state['values'];
$fahrzeugsync_consent = Fahrzeugsync_Leads::consent_text();

$fahrzeugsync_value = function ( $field ) use ( $fahrzeugsync_values ) {
	return isset( $fahrzeugsync_values[ $field ] ) ? (string) $fahrzeugsync_values[ $field ] : '';
};
?>
<section class="fahrzeugsync-scope fahrzeugsync-enquiry" id="fahrzeugsync-enquiry">
	<h2 class="fahrzeugsync-enquiry__heading"><?php echo esc_html( $fahrzeugsync_heading ); ?></h2>

	<?php if ( $fahrzeugsync_state['sent'] ) : ?>
		<p class="fahrzeugsync-enquiry__sent" role="status">
			<?php esc_html_e( 'Thank you for your enquiry. We will get back to you shortly.', 'fahrzeugsync' ); ?>
		</p>
	<?php else : ?>

		<?php if ( isset( $fahrzeugsync_errors['form'] ) ) : ?>
			<p class="fahrzeugsync-warning" role="alert"><?php echo esc_html( $fahrzeugsync_errors['form'] ); ?></p>
		<?php endif; ?>

		<form class="fahrzeugsync-enquiry__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( Fahrzeugsync_Lead_Form::NONCE ); ?>
			<input type="hidden" name="action" value="<?php echo esc_attr( Fahrzeugsync_Lead_Form::ACTION ); ?>">
			<input type="hidden" name="fahrzeugsync_vehicle" value="<?php echo esc_attr( $fahrzeugsync_vehicle_id ); ?>">
			<input type="hidden" name="fahrzeugsync_opened" value="<?php echo esc_attr( time() ); ?>">
			<?php if ( Fahrzeugsync_Challenge::enabled() ) : ?>
				<?php Fahrzeugsync_Lead_Form::enqueue(); ?>
				<input type="hidden" name="fahrzeugsync_pow" value="">
			<?php endif; ?>

			<p class="fahrzeugsync-enquiry__trap" aria-hidden="true">
				<label for="fahrzeugsync_website"><?php esc_html_e( 'Leave this field empty', 'fahrzeugsync' ); ?></label>
				<input type="text" id="fahrzeugsync_website" name="fahrzeugsync_website" value="" tabindex="-1" autocomplete="off">
			</p>

			<div class="fahrzeugsync-enquiry__fields">
				<p class="fahrzeugsync-field">
					<label for="fahrzeugsync_name">
						<?php esc_html_e( 'Name', 'fahrzeugsync' ); ?> <span aria-hidden="true">*</span>
					</label>
					<input type="text" id="fahrzeugsync_name" name="fahrzeugsync_name" required autocomplete="name"
						value="<?php echo esc_attr( $fahrzeugsync_value( 'name' ) ); ?>"
						<?php echo isset( $fahrzeugsync_errors['name'] ) ? 'aria-invalid="true"' : ''; ?>>
					<?php if ( isset( $fahrzeugsync_errors['name'] ) ) : ?>
						<span class="fahrzeugsync-field__error"><?php echo esc_html( $fahrzeugsync_errors['name'] ); ?></span>
					<?php endif; ?>
				</p>

				<p class="fahrzeugsync-field">
					<label for="fahrzeugsync_email">
						<?php esc_html_e( 'E-mail', 'fahrzeugsync' ); ?> <span aria-hidden="true">*</span>
					</label>
					<input type="email" id="fahrzeugsync_email" name="fahrzeugsync_email" required autocomplete="email"
						value="<?php echo esc_attr( $fahrzeugsync_value( 'email' ) ); ?>"
						<?php echo isset( $fahrzeugsync_errors['email'] ) ? 'aria-invalid="true"' : ''; ?>>
					<?php if ( isset( $fahrzeugsync_errors['email'] ) ) : ?>
						<span class="fahrzeugsync-field__error"><?php echo esc_html( $fahrzeugsync_errors['email'] ); ?></span>
					<?php endif; ?>
				</p>

				<p class="fahrzeugsync-field">
					<label for="fahrzeugsync_phone"><?php esc_html_e( 'Phone', 'fahrzeugsync' ); ?></label>
					<input type="tel" id="fahrzeugsync_phone" name="fahrzeugsync_phone" autocomplete="tel"
						value="<?php echo esc_attr( $fahrzeugsync_value( 'phone' ) ); ?>"
						<?php echo isset( $fahrzeugsync_errors['phone'] ) ? 'aria-invalid="true"' : ''; ?>>
					<?php if ( isset( $fahrzeugsync_errors['phone'] ) ) : ?>
						<span class="fahrzeugsync-field__error"><?php echo esc_html( $fahrzeugsync_errors['phone'] ); ?></span>
					<?php endif; ?>
				</p>
			</div>

			<p class="fahrzeugsync-field fahrzeugsync-field--wide">
				<label for="fahrzeugsync_message">
					<?php esc_html_e( 'Your message', 'fahrzeugsync' ); ?> <span aria-hidden="true">*</span>
				</label>
				<textarea id="fahrzeugsync_message" name="fahrzeugsync_message" rows="5" required
					placeholder="<?php esc_attr_e( 'When could I come and see it?', 'fahrzeugsync' ); ?>"
					<?php echo isset( $fahrzeugsync_errors['message'] ) ? 'aria-invalid="true"' : ''; ?>><?php echo esc_textarea( $fahrzeugsync_value( 'message' ) ); ?></textarea>
				<?php if ( isset( $fahrzeugsync_errors['message'] ) ) : ?>
					<span class="fahrzeugsync-field__error"><?php echo esc_html( $fahrzeugsync_errors['message'] ); ?></span>
				<?php endif; ?>
			</p>

			<?php if ( '' !== $fahrzeugsync_consent ) : ?>
				<p class="fahrzeugsync-field fahrzeugsync-field--consent">
					<label>
						<input type="checkbox" name="fahrzeugsync_consent" value="1" required
							<?php echo isset( $fahrzeugsync_errors['consent'] ) ? 'aria-invalid="true"' : ''; ?>>
						<span><?php echo wp_kses_post( $fahrzeugsync_consent ); ?></span>
					</label>
					<?php if ( isset( $fahrzeugsync_errors['consent'] ) ) : ?>
						<span class="fahrzeugsync-field__error"><?php echo esc_html( $fahrzeugsync_errors['consent'] ); ?></span>
					<?php endif; ?>
				</p>
			<?php endif; ?>

			<?php if ( Fahrzeugsync_Challenge::enabled() ) : ?>
				<noscript>
					<p class="fahrzeugsync-warning"><?php esc_html_e( 'The form needs JavaScript to be sent. Alternatively, please call us.', 'fahrzeugsync' ); ?></p>
				</noscript>
			<?php endif; ?>

			<p class="fahrzeugsync-enquiry__submit">
				<button type="submit" class="fahrzeugsync-button fahrzeugsync-button--primary">
					<?php esc_html_e( 'Send the enquiry', 'fahrzeugsync' ); ?>
				</button>
				<small><?php esc_html_e( 'Fields marked * are required.', 'fahrzeugsync' ); ?></small>
			</p>
		</form>
	<?php endif; ?>
</section>
