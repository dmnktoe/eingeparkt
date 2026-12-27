<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahrzeugsync_args = isset( $args ) && is_array( $args ) ? $args : array();

$fahrzeugsync_images = isset( $fahrzeugsync_args['images'] ) && is_array( $fahrzeugsync_args['images'] ) ? array_values( $fahrzeugsync_args['images'] ) : array();

foreach ( $fahrzeugsync_images as $fahrzeugsync_index => $fahrzeugsync_image ) {
	$fahrzeugsync_image = array_merge(
		array(
			'url'   => '',
			'thumb' => '',
			'full'  => '',
			'alt'   => '',
		),
		(array) $fahrzeugsync_image
	);

	$fahrzeugsync_image['thumb'] = '' !== $fahrzeugsync_image['thumb'] ? $fahrzeugsync_image['thumb'] : $fahrzeugsync_image['url'];
	$fahrzeugsync_image['full']  = '' !== $fahrzeugsync_image['full'] ? $fahrzeugsync_image['full'] : $fahrzeugsync_image['url'];

	$fahrzeugsync_images[ $fahrzeugsync_index ] = $fahrzeugsync_image;
}

if ( ! $fahrzeugsync_images ) :
	if ( has_post_thumbnail() ) :
		?>
		<div class="fahrzeugsync-gallery">
			<div class="fahrzeugsync-gallery__main">
				<?php the_post_thumbnail( 'large' ); ?>
			</div>
		</div>
	<?php else : ?>
		<div class="fahrzeugsync-gallery">
			<div class="fahrzeugsync-gallery__main fahrzeugsync-gallery__main--empty">
				<span class="fahrzeugsync-card__placeholder" aria-hidden="true"><?php Fahrzeugsync_Templates::the_icon( 'images' ); ?></span>
			</div>
		</div>
		<?php
	endif;

	return;
endif;
?>
<div class="fahrzeugsync-gallery" data-fahrzeugsync-gallery
	data-label-prev="<?php esc_attr_e( 'Previous image', 'fahrzeugsync' ); ?>"
	data-label-next="<?php esc_attr_e( 'Next image', 'fahrzeugsync' ); ?>"
	data-label-close="<?php esc_attr_e( 'Close', 'fahrzeugsync' ); ?>"
	data-label-dialog="<?php esc_attr_e( 'Pictures of the vehicle', 'fahrzeugsync' ); ?>"
	data-label-zoom="<?php esc_attr_e( 'Show the picture in full size', 'fahrzeugsync' ); ?>">
	<a class="fahrzeugsync-gallery__main" href="<?php echo esc_url( $fahrzeugsync_images[0]['full'] ); ?>" data-fahrzeugsync-gallery-link
		data-zoom="<?php echo esc_url( $fahrzeugsync_images[0]['full'] ); ?>">
		<img src="<?php echo esc_url( $fahrzeugsync_images[0]['url'] ); ?>"
			alt="<?php echo esc_attr( $fahrzeugsync_images[0]['alt'] ); ?>" data-fahrzeugsync-gallery-main>
	</a>

	<?php if ( count( $fahrzeugsync_images ) > 1 ) : ?>
		<ul class="fahrzeugsync-gallery__thumbs">
			<?php foreach ( $fahrzeugsync_images as $fahrzeugsync_index => $fahrzeugsync_image ) : ?>
				<li>
					<a href="<?php echo esc_url( $fahrzeugsync_image['full'] ); ?>"
						class="<?php echo ( 0 === $fahrzeugsync_index ) ? 'is-current' : ''; ?>"
						data-fahrzeugsync-gallery-thumb data-full="<?php echo esc_url( $fahrzeugsync_image['url'] ); ?>"
						data-zoom="<?php echo esc_url( $fahrzeugsync_image['full'] ); ?>"
						aria-current="<?php echo ( 0 === $fahrzeugsync_index ) ? 'true' : 'false'; ?>">
						<img src="<?php echo esc_url( $fahrzeugsync_image['thumb'] ); ?>"
							alt="<?php echo esc_attr( $fahrzeugsync_image['alt'] ); ?>" loading="lazy">
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
