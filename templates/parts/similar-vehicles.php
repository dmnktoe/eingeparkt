<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahrzeugsync_args    = isset( $args ) && is_array( $args ) ? $args : array();
$fahrzeugsync_vehicle = isset( $fahrzeugsync_args['vehicle_id'] ) ? (int) $fahrzeugsync_args['vehicle_id'] : 0;
$fahrzeugsync_similar = $fahrzeugsync_vehicle ? Fahrzeugsync_Similar::ids( $fahrzeugsync_vehicle ) : array();

if ( ! $fahrzeugsync_similar ) {
	return;
}

$fahrzeugsync_query = new WP_Query(
	array(
		'post_type'      => FAHRZEUGSYNC_CPT,
		'post__in'       => $fahrzeugsync_similar,
		'orderby'        => 'post__in',
		'posts_per_page' => count( $fahrzeugsync_similar ),
		'no_found_rows'  => true,
	)
);
?>
<section class="fahrzeugsync-section fahrzeugsync-similar">
	<h2 class="fahrzeugsync-section__title"><?php esc_html_e( 'Similar vehicles', 'fahrzeugsync' ); ?></h2>
	<ul class="fahrzeugsync-grid">
		<?php
		while ( $fahrzeugsync_query->have_posts() ) :
			$fahrzeugsync_query->the_post();
			Fahrzeugsync_Templates::render( 'parts/vehicle-card.php', array( 'heading' => 'h3' ) );
		endwhile;
		?>
	</ul>
</section>
<?php
wp_reset_postdata();
