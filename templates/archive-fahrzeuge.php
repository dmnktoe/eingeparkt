<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

Fahrzeugsync_Templates::header();

$fahrzeugsync_selection = Fahrzeugsync_Facets::selection();
$fahrzeugsync_found     = (int) $GLOBALS['wp_query']->found_posts;
?>

<div class="fahrzeugsync-scope fahrzeugsync-archive<?php echo esc_attr( Fahrzeugsync_Templates::wrapper_class() ); ?>">

	<header class="fahrzeugsync-archive__header">
		<h1 class="fahrzeugsync-archive__title"><?php post_type_archive_title(); ?></h1>
		<p class="fahrzeugsync-archive__lead" data-fahrzeugsync-swap="lead" aria-live="polite">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %d: number of vehicles the current filters leave. */
					_n( '%d vehicle in stock', '%d vehicles in stock', $fahrzeugsync_found, 'fahrzeugsync' ),
					$fahrzeugsync_found
				)
			);
			?>
		</p>
	</header>

	<?php if ( Fahrzeugsync_Removed::arrived() ) : ?>
		<p class="fahrzeugsync-notice" role="status">
			<?php esc_html_e( 'The vehicle you were looking for is no longer available. Here is our current inventory.', 'fahrzeugsync' ); ?>
		</p>
	<?php endif; ?>

	<?php
	Fahrzeugsync_Facets::enqueue();
	Fahrzeugsync_Templates::render(
		'parts/filter-bar.php',
		array(
			'selection' => $fahrzeugsync_selection,
			'layout'    => 'bar',
			'counts'    => true,
		)
	);
	?>

	<div class="fahrzeugsync-results" data-fahrzeugsync-swap="results">
	<?php if ( have_posts() ) : ?>

		<ul class="fahrzeugsync-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				Fahrzeugsync_Templates::render(
					'parts/vehicle-card.php',
					array(
						'heading'  => 'h2',
						'warnings' => true,
					)
				);
			endwhile;
			?>
		</ul>

		<?php
		$fahrzeugsync_pages = (string) paginate_links(
			array(
				'prev_text' => Fahrzeugsync_Templates::icon( 'chevron-left' ) . '<span class="screen-reader-text">' . esc_html__( 'Previous', 'fahrzeugsync' ) . '</span>',
				'next_text' => '<span class="screen-reader-text">' . esc_html__( 'Next', 'fahrzeugsync' ) . '</span>' . Fahrzeugsync_Templates::icon( 'chevron-right' ),
				'add_args'  => Fahrzeugsync_Facets::to_query( $fahrzeugsync_selection ),
			)
		);
		?>
		<?php if ( '' !== $fahrzeugsync_pages ) : ?>
			<nav class="fahrzeugsync-pagination" aria-label="<?php esc_attr_e( 'Vehicle pages', 'fahrzeugsync' ); ?>">
				<?php echo $fahrzeugsync_pages; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by paginate_links() from escaped parts and the fixed icons. ?>
			</nav>
		<?php endif; ?>

	<?php elseif ( Fahrzeugsync_Facets::is_filtered( $fahrzeugsync_selection ) ) : ?>
		<div class="fahrzeugsync-empty">
			<p><?php esc_html_e( 'No vehicle matches these filters.', 'fahrzeugsync' ); ?></p>
			<a class="fahrzeugsync-button" href="<?php echo esc_url( Fahrzeugsync_Facets::base_url() ); ?>"><?php esc_html_e( 'Reset the filters', 'fahrzeugsync' ); ?></a>
		</div>
	<?php else : ?>
		<div class="fahrzeugsync-empty">
			<p><?php esc_html_e( 'No vehicles are available at the moment.', 'fahrzeugsync' ); ?></p>
		</div>
	<?php endif; ?>
	</div>

</div>

<?php
Fahrzeugsync_Templates::footer();
