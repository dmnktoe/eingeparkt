<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahrzeugsync_args = isset( $args ) && is_array( $args ) ? $args : array();

$fahrzeugsync_heading = isset( $fahrzeugsync_args['heading'] ) ? $fahrzeugsync_args['heading'] : 'h3';
if ( ! in_array( $fahrzeugsync_heading, array( 'h2', 'h3', 'h4' ), true ) ) {
	$fahrzeugsync_heading = 'h3';
}

$fahrzeugsync_show_warnings = ! empty( $fahrzeugsync_args['warnings'] );

$vehicle = new Fahrzeugsync_Vehicle();

$fahrzeugsync_badges = array();
if ( $vehicle->has( 'condition' ) ) {
	$fahrzeugsync_badges[] = array(
		'label' => $vehicle->get( 'condition' ),
		'type'  => 'neutral',
	);
}
foreach ( $vehicle->signals() as $fahrzeugsync_signal ) {
	$fahrzeugsync_badges[] = $fahrzeugsync_signal;
}
if ( 'true' === $vehicle->get( 'available_now' ) ) {
	$fahrzeugsync_badges[] = array(
		'label' => __( 'Available now', 'fahrzeugsync' ),
		'type'  => 'positive',
	);
}
if ( $fahrzeugsync_show_warnings ) {
	foreach ( $vehicle->warnings() as $fahrzeugsync_warning ) {
		$fahrzeugsync_badges[] = array(
			'label' => $fahrzeugsync_warning,
			'type'  => 'warning',
		);
	}
}

$fahrzeugsync_logo  = $vehicle->logo_url();
$fahrzeugsync_facts = $vehicle->facts();

unset( $fahrzeugsync_facts['registration'] );

$fahrzeugsync_energy = $vehicle->energy()->summary_line();

$fahrzeugsync_meta = trim( $vehicle->get( 'category' ) . ' · ' . $vehicle->first_registration(), ' ·' );
?>
<li class="fahrzeugsync-card">
	<a class="fahrzeugsync-card__link" href="<?php the_permalink(); ?>">
		<div class="fahrzeugsync-card__image">
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy' ) ); ?>
			<?php else : ?>
				<span class="fahrzeugsync-card__placeholder" aria-hidden="true"><?php Fahrzeugsync_Templates::the_icon( 'images' ); ?></span>
			<?php endif; ?>

			<?php if ( $fahrzeugsync_badges ) : ?>
				<ul class="fahrzeugsync-card__badges">
					<?php foreach ( $fahrzeugsync_badges as $fahrzeugsync_badge ) : ?>
						<li class="fahrzeugsync-badge fahrzeugsync-badge--<?php echo esc_attr( $fahrzeugsync_badge['type'] ); ?>">
							<?php echo esc_html( $fahrzeugsync_badge['label'] ); ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<div class="fahrzeugsync-card__body">
			<div class="fahrzeugsync-card__head">
				<?php if ( $fahrzeugsync_logo ) : ?>
					<span class="fahrzeugsync-card__logo">
						<img src="<?php echo esc_url( $fahrzeugsync_logo ); ?>" alt="<?php echo esc_attr( $vehicle->get( 'make' ) ); ?>"
							loading="lazy" width="40" height="40">
					</span>
				<?php endif; ?>
				<div class="fahrzeugsync-card__titles">
					<<?php echo esc_html( $fahrzeugsync_heading ); ?> class="fahrzeugsync-card__title"><?php the_title(); ?></<?php echo esc_html( $fahrzeugsync_heading ); ?>>
					<?php if ( '' !== $fahrzeugsync_meta ) : ?>
						<p class="fahrzeugsync-card__meta"><?php echo esc_html( $fahrzeugsync_meta ); ?></p>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( $fahrzeugsync_facts ) : ?>
				<ul class="fahrzeugsync-facts fahrzeugsync-card__facts">
					<?php foreach ( $fahrzeugsync_facts as $fahrzeugsync_key => $fahrzeugsync_fact ) : ?>
						<li class="fahrzeugsync-fact">
							<?php Fahrzeugsync_Templates::the_icon( $fahrzeugsync_key ); ?>
							<span class="screen-reader-text"><?php echo esc_html( $fahrzeugsync_fact['label'] ); ?>:</span>
							<span class="fahrzeugsync-fact__value"><?php echo esc_html( $fahrzeugsync_fact['value'] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( '' !== $fahrzeugsync_energy ) : ?>
				<p class="fahrzeugsync-card__energy"><?php echo esc_html( $fahrzeugsync_energy ); ?></p>
			<?php endif; ?>

			<?php if ( $vehicle->price() ) : ?>
				<?php Fahrzeugsync_Templates::render( 'parts/price-rating.php', array( 'vehicle' => $vehicle ) ); ?>
			<?php endif; ?>

			<div class="fahrzeugsync-card__footer">
				<?php if ( $vehicle->price() ) : ?>
					<p class="fahrzeugsync-card__price">
						<span class="fahrzeugsync-card__amounts">
							<span class="fahrzeugsync-card__amount<?php echo $vehicle->previous_price() ? ' fahrzeugsync-price--reduced' : ''; ?>"><?php echo esc_html( $vehicle->price() ); ?></span>
							<?php if ( $vehicle->previous_price() ) : ?>
								<s class="fahrzeugsync-price__was"><span class="screen-reader-text"><?php esc_html_e( 'Previous price:', 'fahrzeugsync' ); ?></span> <?php echo esc_html( $vehicle->previous_price() ); ?></s>
							<?php endif; ?>
						</span>
						<small><?php echo esc_html( $vehicle->vat_note() ); ?></small>
					</p>
				<?php endif; ?>
				<span class="fahrzeugsync-card__more">
					<span class="screen-reader-text"><?php esc_html_e( 'View vehicle', 'fahrzeugsync' ); ?></span>
					<?php Fahrzeugsync_Templates::the_icon( 'arrow-right' ); ?>
				</span>
			</div>
		</div>
	</a>
</li>
