<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahrzeugsync_args = isset( $args ) && is_array( $args ) ? $args : array();

$fahrzeugsync_post_id = isset( $fahrzeugsync_args['vehicle_id'] ) ? (int) $fahrzeugsync_args['vehicle_id'] : (int) get_the_ID();
$fahrzeugsync_url     = (string) get_permalink( $fahrzeugsync_post_id );
$fahrzeugsync_title   = (string) get_the_title( $fahrzeugsync_post_id );

if ( '' === $fahrzeugsync_url ) {
	return;
}

$fahrzeugsync_links = Fahrzeugsync_Share::links( $fahrzeugsync_url, $fahrzeugsync_title, $fahrzeugsync_post_id );
?>
<div class="fahrzeugsync-share" data-fahrzeugsync-share
	data-url="<?php echo esc_url( $fahrzeugsync_url ); ?>"
	data-title="<?php echo esc_attr( wp_specialchars_decode( $fahrzeugsync_title, ENT_QUOTES ) ); ?>">
	<p class="fahrzeugsync-share__title"><?php esc_html_e( 'Share this vehicle', 'fahrzeugsync' ); ?></p>
	<ul class="fahrzeugsync-share__list">
		<?php foreach ( $fahrzeugsync_links as $fahrzeugsync_key => $fahrzeugsync_link ) : ?>
			<li>
				<a class="fahrzeugsync-share__link fahrzeugsync-share__link--<?php echo esc_attr( $fahrzeugsync_key ); ?>"
					href="<?php echo esc_url( $fahrzeugsync_link['url'], array( 'http', 'https', 'mailto' ) ); ?>"
					<?php if ( Fahrzeugsync_Share::opens_window( $fahrzeugsync_link['url'] ) ) : ?>
						target="_blank" rel="noopener noreferrer nofollow"
					<?php endif; ?>>
					<?php Fahrzeugsync_Templates::the_icon( $fahrzeugsync_link['icon'] ); ?>
					<span><?php echo esc_html( $fahrzeugsync_link['label'] ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
		<li hidden>
			<button type="button" class="fahrzeugsync-share__link fahrzeugsync-share__link--copy" data-fahrzeugsync-share-copy
				data-copied="<?php esc_attr_e( 'Link copied.', 'fahrzeugsync' ); ?>"
				data-failed="<?php esc_attr_e( 'The link could not be copied.', 'fahrzeugsync' ); ?>">
				<?php Fahrzeugsync_Templates::the_icon( 'link' ); ?>
				<span><?php esc_html_e( 'Copy link', 'fahrzeugsync' ); ?></span>
			</button>
		</li>
		<li hidden>
			<button type="button" class="fahrzeugsync-share__link fahrzeugsync-share__link--more" data-fahrzeugsync-share-native>
				<?php Fahrzeugsync_Templates::the_icon( 'share' ); ?>
				<span><?php esc_html_e( 'More', 'fahrzeugsync' ); ?></span>
			</button>
		</li>
	</ul>
	<p class="fahrzeugsync-share__status" data-fahrzeugsync-share-status role="status" aria-live="polite"></p>
</div>
