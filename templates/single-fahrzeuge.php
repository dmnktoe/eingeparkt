<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

Fahrzeugsync_Templates::header();

while ( have_posts() ) :
	the_post();
	$vehicle  = new Fahrzeugsync_Vehicle();
	$images   = $vehicle->images();
	$archive  = get_post_type_archive_link( FAHRZEUGSYNC_CPT );
	$logo     = $vehicle->logo_url();
	$enquiry  = Fahrzeugsync_Leads::enabled();
	$phone    = $vehicle->seller_phone();
	$email    = $vehicle->seller_email();
	$sticker  = $vehicle->emission_sticker_url();
	$energy   = $vehicle->energy();
	$subtitle = array_filter(
		array(
			$vehicle->get( 'category' ),
			$vehicle->get( 'condition' ),
			$vehicle->first_registration(),
		)
	);
	?>

<article id="vehicle-<?php the_ID(); ?>" class="fahrzeugsync-scope fahrzeugsync-single<?php echo esc_attr( Fahrzeugsync_Templates::wrapper_class() ); ?>">

	<?php if ( $archive ) : ?>
		<nav class="fahrzeugsync-single__back">
			<a href="<?php echo esc_url( $archive ); ?>">
				<?php Fahrzeugsync_Templates::the_icon( 'arrow-left' ); ?>
				<?php esc_html_e( 'All vehicles', 'fahrzeugsync' ); ?>
			</a>
		</nav>
	<?php endif; ?>

	<header class="fahrzeugsync-single__header">
		<?php if ( $logo ) : ?>
			<span class="fahrzeugsync-single__logo">
				<img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $vehicle->get( 'make' ) ); ?>" width="56" height="56">
			</span>
		<?php endif; ?>
		<div class="fahrzeugsync-single__titles">
			<h1 class="fahrzeugsync-single__title"><?php the_title(); ?></h1>
			<?php if ( $subtitle ) : ?>
				<p class="fahrzeugsync-single__subtitle"><?php echo esc_html( implode( ' · ', $subtitle ) ); ?></p>
			<?php endif; ?>
		</div>
	</header>

	<?php if ( $vehicle->warnings() ) : ?>
		<p class="fahrzeugsync-warning"><?php echo esc_html( implode( ' · ', $vehicle->warnings() ) ); ?></p>
	<?php endif; ?>

	<div class="fahrzeugsync-single__main">

		<?php Fahrzeugsync_Templates::render( 'parts/vehicle-gallery.php', array( 'images' => $images ) ); ?>

		<aside class="fahrzeugsync-summary">
			<?php if ( $vehicle->signals() ) : ?>
				<ul class="fahrzeugsync-signals">
					<?php foreach ( $vehicle->signals() as $signal ) : ?>
						<li class="fahrzeugsync-badge fahrzeugsync-badge--<?php echo esc_attr( $signal['type'] ); ?>"><?php echo esc_html( $signal['label'] ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( $vehicle->price() ) : ?>
				<p class="fahrzeugsync-price">
					<?php if ( $vehicle->previous_price() ) : ?>
						<s class="fahrzeugsync-price__was"><span class="screen-reader-text"><?php esc_html_e( 'Previous price:', 'fahrzeugsync' ); ?></span> <?php echo esc_html( $vehicle->previous_price() ); ?></s>
					<?php endif; ?>
					<span class="fahrzeugsync-price__amount<?php echo $vehicle->previous_price() ? ' fahrzeugsync-price--reduced' : ''; ?>"><?php echo esc_html( $vehicle->price() ); ?></span>
					<small><?php echo esc_html( $vehicle->vat_note() ); ?></small>
					<?php if ( $vehicle->previous_price() ) : ?>
						<small class="fahrzeugsync-price__reference">
							<?php
							/* translators: %s: the lowest price of the 30 days before the reduction, with currency. */
							echo esc_html( sprintf( __( 'Lowest price in the 30 days before the reduction: %s', 'fahrzeugsync' ), $vehicle->previous_price() ) );
							?>
						</small>
					<?php endif; ?>
				</p>
				<?php Fahrzeugsync_Templates::render( 'parts/price-rating.php', array( 'vehicle' => $vehicle ) ); ?>
			<?php endif; ?>

			<?php if ( $vehicle->availability_note() ) : ?>
				<p class="fahrzeugsync-availability"><?php echo esc_html( $vehicle->availability_note() ); ?></p>
			<?php endif; ?>

			<?php if ( $vehicle->facts() ) : ?>
				<dl class="fahrzeugsync-highlights">
					<?php foreach ( $vehicle->facts() as $key => $fact ) : ?>
						<div class="fahrzeugsync-highlight">
							<dt><?php Fahrzeugsync_Templates::the_icon( $key ); ?><span><?php echo esc_html( $fact['label'] ); ?></span></dt>
							<dd><?php echo esc_html( $fact['value'] ); ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>

			<?php if ( $energy->summary() ) : ?>
				<dl class="fahrzeugsync-energy-summary">
					<?php foreach ( $energy->summary() as $row ) : ?>
						<div>
							<dt><?php echo esc_html( $row['label'] ); ?></dt>
							<dd><?php echo esc_html( $row['value'] ); ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>

			<?php if ( $vehicle->inspection() || '' !== $sticker ) : ?>
				<div class="fahrzeugsync-summary__badges">
					<?php if ( '' !== $sticker ) : ?>
						<img class="fahrzeugsync-sticker" src="<?php echo esc_url( $sticker ); ?>"
							alt="<?php echo esc_attr( $vehicle->emission_sticker_label() ); ?>"
							width="36" height="36" loading="lazy">
					<?php endif; ?>
					<?php if ( $vehicle->inspection() ) : ?>
						<span class="fahrzeugsync-inspection"><?php Fahrzeugsync_Templates::the_icon( 'check' ); ?><?php echo esc_html( $vehicle->inspection() ); ?></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $enquiry || $phone || $email ) : ?>
				<div class="fahrzeugsync-summary__actions">
					<?php if ( $enquiry ) : ?>
						<a class="fahrzeugsync-button fahrzeugsync-button--primary fahrzeugsync-button--block" href="#fahrzeugsync-enquiry">
							<?php Fahrzeugsync_Templates::the_icon( 'message' ); ?>
							<?php esc_html_e( 'Enquire now', 'fahrzeugsync' ); ?>
						</a>
					<?php endif; ?>
					<?php if ( $phone ) : ?>
						<a class="fahrzeugsync-button fahrzeugsync-button--block<?php echo $enquiry ? '' : ' fahrzeugsync-button--primary'; ?>"
							href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ); ?>">
							<?php Fahrzeugsync_Templates::the_icon( 'phone' ); ?>
							<?php echo esc_html( $phone ); ?>
						</a>
					<?php endif; ?>
					<?php if ( $email && ! $enquiry ) : ?>
						<a class="fahrzeugsync-button fahrzeugsync-button--block"
							href="mailto:<?php echo esc_attr( $email ); ?>?subject=<?php /* translators: %s: the vehicle title. */ echo rawurlencode( sprintf( __( 'Enquiry about %s', 'fahrzeugsync' ), get_the_title() ) ); ?>">
							<?php Fahrzeugsync_Templates::the_icon( 'mail' ); ?>
							<?php esc_html_e( 'Send an e-mail', 'fahrzeugsync' ); ?>
						</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $vehicle->seller() ) : ?>
				<p class="fahrzeugsync-summary__seller"><?php echo esc_html( $vehicle->seller() ); ?></p>
			<?php endif; ?>

			<?php
			if ( Fahrzeugsync_Settings::flag( 'share_enabled' ) ) {
				Fahrzeugsync_Templates::render( 'parts/share-buttons.php', array( 'vehicle_id' => get_the_ID() ) );
			}
			?>
		</aside>
	</div>

	<?php if ( $vehicle->get( 'enriched_description' ) ) : ?>
		<section class="fahrzeugsync-section fahrzeugsync-description">
			<h2 class="fahrzeugsync-section__title"><?php esc_html_e( 'Description', 'fahrzeugsync' ); ?></h2>
			<div class="fahrzeugsync-description__body">
				<?php echo wp_kses_post( $vehicle->get( 'enriched_description' ) ); ?>
			</div>
		</section>
	<?php endif; ?>

	<?php $specs = $vehicle->specifications( false ); ?>
	<?php if ( $specs ) : ?>
		<section class="fahrzeugsync-section fahrzeugsync-specs">
			<h2 class="fahrzeugsync-section__title"><?php esc_html_e( 'Specifications', 'fahrzeugsync' ); ?></h2>
			<div class="fahrzeugsync-specs__groups">
				<?php foreach ( $specs as $group => $rows ) : ?>
					<div class="fahrzeugsync-specs__group">
						<h3><?php echo esc_html( $group ); ?></h3>
						<dl>
							<?php foreach ( $rows as $label => $value ) : ?>
								<div class="fahrzeugsync-specs__row">
									<dt><?php echo esc_html( $label ); ?></dt>
									<dd><?php echo esc_html( $value ); ?></dd>
								</div>
							<?php endforeach; ?>
						</dl>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php Fahrzeugsync_Templates::render( 'parts/vehicle-energy.php', array( 'vehicle_id' => get_the_ID() ) ); ?>

	<?php $features = $vehicle->features(); ?>
	<?php if ( $features ) : ?>
		<section class="fahrzeugsync-section fahrzeugsync-features">
			<h2 class="fahrzeugsync-section__title"><?php esc_html_e( 'Features', 'fahrzeugsync' ); ?></h2>
			<ul>
				<?php foreach ( $features as $feature ) : ?>
					<li><?php Fahrzeugsync_Templates::the_icon( 'check' ); ?><span><?php echo esc_html( $feature ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php
	if ( $enquiry ) {
		Fahrzeugsync_Templates::render( 'parts/enquiry-form.php', array( 'vehicle_id' => get_the_ID() ) );
	}
	?>

	<?php
	if ( Fahrzeugsync_Settings::flag( 'similar_enabled' ) ) {
		Fahrzeugsync_Templates::render( 'parts/similar-vehicles.php', array( 'vehicle_id' => get_the_ID() ) );
	}
	?>

	<?php if ( $energy->has_values() ) : ?>
		<footer class="fahrzeugsync-legal">
			<p>
				<?php
				printf(
					/* translators: %s: link to the guide, already marked up as an anchor. */
					esc_html__( 'Further information on the official fuel consumption and the official specific CO₂ emissions of new passenger cars can be found in the guide on fuel consumption, CO₂ emissions and electricity consumption of new passenger cars, available free of charge at all points of sale and at %s.', 'fahrzeugsync' ),
					'<a href="https://www.dat.de/" rel="noopener" target="_blank">www.dat.de</a>'
				);
				?>
			</p>
		</footer>
	<?php endif; ?>

</article>

	<?php
endwhile;

Fahrzeugsync_Templates::footer();
