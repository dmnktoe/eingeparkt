<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahrzeugsync_args = isset( $args ) && is_array( $args ) ? $args : array();

$fahrzeugsync_vehicle = new Fahrzeugsync_Vehicle( isset( $fahrzeugsync_args['vehicle_id'] ) ? (int) $fahrzeugsync_args['vehicle_id'] : 0 );
$fahrzeugsync_energy  = $fahrzeugsync_vehicle->energy();

if ( ! $fahrzeugsync_energy->has_values() ) {
	return;
}

$fahrzeugsync_classes = $fahrzeugsync_energy->classes();
$fahrzeugsync_costs   = $fahrzeugsync_energy->costs();
$fahrzeugsync_notes   = $fahrzeugsync_energy->cost_notes();
?>
<section class="fahrzeugsync-section fahrzeugsync-energy" id="fahrzeugsync-energy">
	<h2 class="fahrzeugsync-section__title"><?php esc_html_e( 'Consumption and emissions', 'fahrzeugsync' ); ?></h2>

	<div class="fahrzeugsync-energy__body">
		<?php if ( $fahrzeugsync_classes ) : ?>
			<div class="fahrzeugsync-energy__labels">
				<?php foreach ( $fahrzeugsync_classes as $fahrzeugsync_class ) : ?>
					<figure class="fahrzeugsync-co2">
						<figcaption class="fahrzeugsync-co2__caption">
							<?php esc_html_e( 'CO₂ class', 'fahrzeugsync' ); ?>
							<?php if ( '' !== $fahrzeugsync_class['label'] ) : ?>
								<span><?php echo esc_html( $fahrzeugsync_class['label'] ); ?></span>
							<?php endif; ?>
						</figcaption>
						<ol class="fahrzeugsync-co2__scale">
							<?php foreach ( Fahrzeugsync_Energy::scale() as $fahrzeugsync_step ) : ?>
								<?php $fahrzeugsync_current = $fahrzeugsync_step === $fahrzeugsync_class['class']; ?>
								<li class="fahrzeugsync-co2__step fahrzeugsync-co2__step--<?php echo esc_attr( strtolower( $fahrzeugsync_step ) ); ?><?php echo $fahrzeugsync_current ? ' is-current' : ''; ?>"
									<?php echo $fahrzeugsync_current ? 'aria-current="true"' : ''; ?>>
									<span class="fahrzeugsync-co2__bar"><?php echo esc_html( $fahrzeugsync_step ); ?></span>
									<?php if ( $fahrzeugsync_current ) : ?>
										<span class="fahrzeugsync-co2__marker"><?php echo esc_html( $fahrzeugsync_step ); ?></span>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ol>
					</figure>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<dl class="fahrzeugsync-energy__values">
			<?php foreach ( $fahrzeugsync_energy->values() as $fahrzeugsync_row ) : ?>
				<div class="fahrzeugsync-specs__row">
					<dt><?php echo esc_html( $fahrzeugsync_row['label'] ); ?></dt>
					<dd><?php echo esc_html( $fahrzeugsync_row['value'] ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
	</div>

	<?php if ( $fahrzeugsync_costs ) : ?>
		<h3 class="fahrzeugsync-energy__subtitle"><?php esc_html_e( 'Costs', 'fahrzeugsync' ); ?></h3>
		<dl class="fahrzeugsync-energy__costs">
			<?php foreach ( $fahrzeugsync_costs as $fahrzeugsync_label => $fahrzeugsync_value ) : ?>
				<div class="fahrzeugsync-specs__row">
					<dt><?php echo esc_html( $fahrzeugsync_label ); ?></dt>
					<dd><?php echo esc_html( $fahrzeugsync_value ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
		<?php foreach ( $fahrzeugsync_notes as $fahrzeugsync_note ) : ?>
			<p class="fahrzeugsync-energy__note"><?php echo esc_html( $fahrzeugsync_note ); ?></p>
		<?php endforeach; ?>
	<?php endif; ?>
</section>
