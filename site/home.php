<?php

$wmds_latest  = $releases ? $releases[0] : null;
$wmds_install = null;

foreach ( $sections as $wmds_index => $wmds_section ) {
	if ( 'installation' === $wmds_section['id'] ) {
		$wmds_install = $wmds_section;
		unset( $sections[ $wmds_index ] );
	}
}
?>
<header class="hero">
	<div class="wrap">
		<h1><?php echo file_get_contents( __DIR__ . '/wordmark.svg' ); ?></h1>
		<p class="statement"><?php echo $site->md( $tagline ); ?></p>
		<p class="actions">
			<a class="button" href="<?php echo $site->e( $site->download_url() ); ?>">Download <?php echo $site->e( $meta['version'] ); ?></a>
			<?php if ( $docs ) : ?>
				<a class="button button--quiet" href="<?php echo $site->e( $docs[0]['slug'] ); ?>.html">Read the docs</a>
			<?php endif; ?>
		</p>
	</div>

	<div class="lot" aria-hidden="true">
		<?php foreach ( array( 'estate', 'coupe', 'suv' ) as $wmds_car ) : ?>
			<div class="lot__bay"><img src="assets/cars/<?php echo $site->e( $wmds_car ); ?>.webp" alt="" width="1000" height="501"></div>
		<?php endforeach; ?>
	</div>
</header>

<div class="wrap about">
	<?php echo $lead; ?>
	<p class="about__facts">
		WordPress <?php echo $site->e( $meta['requires_wp'] ); ?>+, PHP <?php echo $site->e( $meta['requires_php'] ); ?>+, <?php echo $site->e( $meta['license'] ); ?>.
		<?php if ( $wmds_latest && '' !== $wmds_latest['date'] ) : ?>
			Released <?php echo $site->e( $site->date( $wmds_latest['date'] ) ); ?>.
		<?php endif; ?>
	</p>
</div>

<?php if ( $wmds_install ) : ?>
	<section class="install" id="<?php echo $site->e( $wmds_install['id'] ); ?>">
		<div class="wrap">
			<h2><?php echo $site->e( $wmds_install['title'] ); ?></h2>
			<div class="prose">
				<?php echo $wmds_install['html']; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( $highlights ) : ?>
	<div class="wrap" id="features">
		<?php foreach ( $highlights as $wmds_index => $wmds_group ) : ?>
			<section class="chapter" id="<?php echo $site->e( 'feature-' . ( $wmds_index + 1 ) ); ?>">
				<div class="chapter__text">
					<h2><?php echo $site->md( $wmds_group['title'] ); ?></h2>
					<dl class="features">
						<?php foreach ( $wmds_group['items'] as $wmds_item ) : ?>
							<div>
								<dt><?php echo $site->e( rtrim( $wmds_item['title'], '.' ) ); ?></dt>
								<dd><?php echo $wmds_item['html']; ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
					<?php if ( '' !== $wmds_group['href'] ) : ?>
						<p><a href="<?php echo $site->e( $wmds_group['href'] ); ?>">Read more</a></p>
					<?php endif; ?>
				</div>

				<?php foreach ( $wmds_group['images'] as $wmds_image ) : ?>
					<figure class="chapter__bay">
						<?php echo $site->picture( str_replace( '.jpg', '-phone.jpg', $wmds_image['src'] ), html_entity_decode( $wmds_image['alt'], ENT_QUOTES ), 'loading="lazy" decoding="async"' ); ?>
					</figure>
				<?php endforeach; ?>
			</section>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<div class="wrap">
	<?php foreach ( $sections as $wmds_section ) : ?>
		<section class="block" id="<?php echo $site->e( $wmds_section['id'] ); ?>">
			<h2><?php echo $site->e( $wmds_section['title'] ); ?></h2>
			<?php if ( 'docs' === $wmds_section['kind'] ) : ?>
				<dl class="features features--grid">
					<?php foreach ( $docs as $wmds_doc ) : ?>
						<div>
							<dt><a href="<?php echo $site->e( $wmds_doc['slug'] ); ?>.html"><?php echo $site->e( $wmds_doc['title'] ); ?></a></dt>
							<dd><?php echo $site->e( ucfirst( $wmds_doc['summary'] ) ); ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
			<?php else : ?>
				<div class="prose">
					<?php echo $wmds_section['html']; ?>
				</div>
			<?php endif; ?>
		</section>
	<?php endforeach; ?>

	<?php if ( $releases ) : ?>
		<section class="block" id="releases">
			<h2>Recent releases</h2>
			<div>
				<dl class="features features--grid">
					<?php foreach ( $releases as $wmds_release ) : ?>
						<div>
							<dt>
								<a href="changelog.html#v<?php echo $site->e( $wmds_release['version'] ); ?>"><?php echo $site->e( $wmds_release['version'] ); ?></a>
								<time datetime="<?php echo $site->e( $wmds_release['date'] ); ?>"><?php echo $site->e( $site->date( $wmds_release['date'] ) ); ?></time>
							</dt>
							<?php foreach ( $wmds_release['items'] as $wmds_item ) : ?>
								<dd><?php echo $wmds_item; ?></dd>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				</dl>
				<p><a href="changelog.html">Full changelog</a></p>
			</div>
		</section>
	<?php endif; ?>
</div>
