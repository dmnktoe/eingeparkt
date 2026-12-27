<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahrzeugsync_atts = isset( $atts ) && is_array( $atts ) ? $atts : array();

$fahrzeugsync_controls = array(
	'posts_per_page' => 6,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'meta_key'       => '', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- an attribute name, not a query.
	'columns'        => '',
	'layout'         => 'grid',
	'filters'        => 'no',
	'pagination'     => 'no',
	'heading'        => 'h3',
);

$fahrzeugsync_settings = $fahrzeugsync_controls;
$fahrzeugsync_filters  = array();

foreach ( $fahrzeugsync_atts as $fahrzeugsync_key => $fahrzeugsync_value ) {
	if ( array_key_exists( $fahrzeugsync_key, $fahrzeugsync_controls ) ) {
		$fahrzeugsync_settings[ $fahrzeugsync_key ] = $fahrzeugsync_value;
		continue;
	}

	$fahrzeugsync_value = is_array( $fahrzeugsync_value ) ? array_filter( $fahrzeugsync_value ) : trim( (string) $fahrzeugsync_value );
	if ( $fahrzeugsync_value ) {
		$fahrzeugsync_filters[ $fahrzeugsync_key ] = $fahrzeugsync_value;
	}
}

$fahrzeugsync_pinned = array();
foreach ( Fahrzeugsync_Facets::definitions() as $fahrzeugsync_key => $fahrzeugsync_facet ) {
	$fahrzeugsync_type = isset( $fahrzeugsync_facet['type'] ) ? $fahrzeugsync_facet['type'] : 'select';
	if ( 'range' === $fahrzeugsync_type || 'search' === $fahrzeugsync_type ) {
		continue;
	}

	foreach ( array_unique( array( $fahrzeugsync_key, isset( $fahrzeugsync_facet['meta'] ) ? $fahrzeugsync_facet['meta'] : $fahrzeugsync_key ) ) as $fahrzeugsync_name ) {
		if ( isset( $fahrzeugsync_filters[ $fahrzeugsync_name ] ) ) {
			$fahrzeugsync_pinned[ Fahrzeugsync_Facets::PREFIX . $fahrzeugsync_key ] = is_array( $fahrzeugsync_filters[ $fahrzeugsync_name ] )
				? $fahrzeugsync_filters[ $fahrzeugsync_name ]
				: array_filter( array_map( 'trim', explode( ',', $fahrzeugsync_filters[ $fahrzeugsync_name ] ) ) );

			unset( $fahrzeugsync_filters[ $fahrzeugsync_name ] );
		}
	}
}

$fahrzeugsync_selection = Fahrzeugsync_Facets::selection() + Fahrzeugsync_Facets::parse( $fahrzeugsync_pinned );
$fahrzeugsync_paginated = ( 'no' !== $fahrzeugsync_settings['pagination'] );
$fahrzeugsync_layout    = ( 'list' === $fahrzeugsync_settings['layout'] ) ? 'list' : 'grid';
$fahrzeugsync_heading   = in_array( $fahrzeugsync_settings['heading'], array( 'h2', 'h3', 'h4' ), true ) ? $fahrzeugsync_settings['heading'] : 'h3';

$fahrzeugsync_paged = 1;
if ( $fahrzeugsync_paginated ) {
	$fahrzeugsync_paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
}

$fahrzeugsync_query_args = Fahrzeugsync_Facets::query_args(
	$fahrzeugsync_selection,
	array(
		'posts_per_page' => (int) $fahrzeugsync_settings['posts_per_page'],
		'paged'          => $fahrzeugsync_paged,
		'no_found_rows'  => ! $fahrzeugsync_paginated,
	)
);

if ( ! isset( $fahrzeugsync_selection['sort'] ) ) {
	$fahrzeugsync_query_args['orderby'] = sanitize_key( $fahrzeugsync_settings['orderby'] );
	$fahrzeugsync_query_args['order']   = ( 'ASC' === strtoupper( $fahrzeugsync_settings['order'] ) ) ? 'ASC' : 'DESC';

	if ( '' !== $fahrzeugsync_settings['meta_key'] ) {
		$fahrzeugsync_query_args['meta_key'] = sanitize_key( $fahrzeugsync_settings['meta_key'] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- sorting by a meta field is what the attribute is for.
	}
}

$fahrzeugsync_meta_query = array();
foreach ( $fahrzeugsync_filters as $fahrzeugsync_key => $fahrzeugsync_value ) {
	$fahrzeugsync_meta_query[] = array(
		'key'     => $fahrzeugsync_key,
		'value'   => $fahrzeugsync_value,
		'compare' => is_array( $fahrzeugsync_value ) ? 'IN' : '=',
	);
}

if ( $fahrzeugsync_meta_query ) {
	$fahrzeugsync_meta_query['relation'] = 'AND';

	$fahrzeugsync_query_args['meta_query'] = isset( $fahrzeugsync_query_args['meta_query'] ) // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- filtering by meta is what the shortcode is for.
		? array(
			'relation' => 'AND',
			$fahrzeugsync_query_args['meta_query'],
			$fahrzeugsync_meta_query,
		)
		: $fahrzeugsync_meta_query;
}

$fahrzeugsync_vehicles = new WP_Query( $fahrzeugsync_query_args );

$fahrzeugsync_classes = array( 'fahrzeugsync-grid', 'fahrzeugsync-grid--shortcode' );
if ( 'list' === $fahrzeugsync_layout ) {
	$fahrzeugsync_classes[] = 'fahrzeugsync-grid--list';
} elseif ( in_array( (string) $fahrzeugsync_settings['columns'], array( '2', '3', '4' ), true ) ) {
	$fahrzeugsync_classes[] = 'fahrzeugsync-grid--columns-' . (int) $fahrzeugsync_settings['columns'];
}
?>
<div class="fahrzeugsync-scope fahrzeugsync-list">
	<?php
	if ( 'no' !== $fahrzeugsync_settings['filters'] ) {
		Fahrzeugsync_Facets::enqueue();
		Fahrzeugsync_Templates::render(
			'parts/filter-bar.php',
			array(
				'selection' => $fahrzeugsync_selection,
				'layout'    => ( 'sidebar' === $fahrzeugsync_settings['filters'] ) ? 'sidebar' : 'bar',
				'counts'    => true,
			)
		);
	}
	?>

	<div class="fahrzeugsync-results" data-fahrzeugsync-swap="results">
	<?php if ( $fahrzeugsync_vehicles->have_posts() ) : ?>
		<ul class="<?php echo esc_attr( implode( ' ', $fahrzeugsync_classes ) ); ?>">
			<?php
			while ( $fahrzeugsync_vehicles->have_posts() ) :
				$fahrzeugsync_vehicles->the_post();
				Fahrzeugsync_Templates::render(
					'parts/vehicle-card.php',
					array(
						'heading'  => $fahrzeugsync_heading,
						'warnings' => true,
					)
				);
			endwhile;
			?>
		</ul>

		<?php if ( $fahrzeugsync_paginated && $fahrzeugsync_vehicles->max_num_pages > 1 ) : ?>
			<nav class="fahrzeugsync-pagination" aria-label="<?php esc_attr_e( 'Vehicle pages', 'fahrzeugsync' ); ?>">
				<?php
				// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- built by paginate_links() from escaped parts and the fixed icons.
				echo (string) paginate_links(
					array(
						'total'     => (int) $fahrzeugsync_vehicles->max_num_pages,
						'current'   => $fahrzeugsync_paged,
						'prev_text' => Fahrzeugsync_Templates::icon( 'chevron-left' ) . '<span class="screen-reader-text">' . esc_html__( 'Previous', 'fahrzeugsync' ) . '</span>',
						'next_text' => '<span class="screen-reader-text">' . esc_html__( 'Next', 'fahrzeugsync' ) . '</span>' . Fahrzeugsync_Templates::icon( 'chevron-right' ),
						'add_args'  => Fahrzeugsync_Facets::to_query( $fahrzeugsync_selection ),
					)
				);
				// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			</nav>
		<?php endif; ?>

	<?php elseif ( Fahrzeugsync_Facets::is_filtered( $fahrzeugsync_selection ) ) : ?>
		<p class="fahrzeugsync-empty">
			<?php esc_html_e( 'No vehicle matches these filters.', 'fahrzeugsync' ); ?>
			<a href="<?php echo esc_url( Fahrzeugsync_Facets::base_url() ); ?>"><?php esc_html_e( 'Reset the filters', 'fahrzeugsync' ); ?></a>
		</p>
	<?php else : ?>
		<p class="fahrzeugsync-empty"><?php esc_html_e( 'No vehicles are available at the moment.', 'fahrzeugsync' ); ?></p>
	<?php endif; ?>
	</div>
</div>
<?php

wp_reset_postdata();
