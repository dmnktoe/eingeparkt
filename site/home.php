<?php

$wmds_latest = $releases ? $releases[0] : null;
?>
<div class="wrap">

<header class="hero">
	<h1><?php echo file_get_contents( __DIR__ . '/wordmark.svg' ); ?></h1>
	<p class="statement"><?php echo $site->md( $tagline ); ?></p>

	<div class="grid">
		<h2 class="label">About</h2>
		<div class="col hero__lead">
			<?php echo $lead; ?>
			<p class="hero__actions">
				<a class="button" href="<?php echo $site->e( $site->download_url() ); ?>">Download <?php echo $site->e( $meta['version'] ); ?></a>
				<?php if ( $docs ) : ?>
					<a href="<?php echo $site->e( $docs[0]['slug'] ); ?>.html">Read the docs</a>
				<?php endif; ?>
			</p>
			<p class="hero__facts">
				WordPress <?php echo $site->e( $meta['requires_wp'] ); ?>+, PHP <?php echo $site->e( $meta['requires_php'] ); ?>+, classic and block themes, <?php echo $site->e( $meta['license'] ); ?>.
				<?php if ( $wmds_latest && '' !== $wmds_latest['date'] ) : ?>
					Released <?php echo $site->e( $site->date( $wmds_latest['date'] ) ); ?>.
				<?php endif; ?>
			</p>
		</div>
	</div>
</header>

<figure class="shot">
	<img src="screenshots/overview.jpg" alt="The vehicle overview with filters and vehicle cards (illustration)" width="1600" height="1067">
</figure>

<?php if ( $highlights ) : ?>
	<div id="highlights">
		<?php foreach ( $highlights as $wmds_index => $wmds_group ) : ?>
			<section class="chapter" id="<?php echo $site->e( 'highlight-' . ( $wmds_index + 1 ) ); ?>">
				<h2><?php echo $site->md( $wmds_group['title'] ); ?></h2>

				<div class="grid">
					<?php if ( '' !== $wmds_group['href'] ) : ?>
						<p class="label"><a href="<?php echo $site->e( $wmds_group['href'] ); ?>">Read more</a></p>
					<?php endif; ?>
					<dl class="col features">
						<?php foreach ( $wmds_group['items'] as $wmds_item ) : ?>
							<div>
								<dt><?php echo $wmds_item['title']; ?></dt>
								<dd><?php echo $wmds_item['html']; ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
				</div>

				<?php foreach ( $wmds_group['images'] as $wmds_image ) : ?>
					<figure class="shot">
						<img src="<?php echo $site->e( $wmds_image['src'] ); ?>" alt="<?php echo $site->e( $wmds_image['alt'] ); ?>" width="<?php echo (int) $wmds_image['width']; ?>" height="<?php echo (int) $wmds_image['height']; ?>" loading="lazy" decoding="async">
					</figure>
				<?php endforeach; ?>
			</section>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<?php foreach ( $sections as $wmds_section ) : ?>
	<section class="block grid" id="<?php echo $site->e( $wmds_section['id'] ); ?>">
		<h2 class="label"><?php echo $site->e( $wmds_section['title'] ); ?></h2>
		<?php if ( 'docs' === $wmds_section['kind'] ) : ?>
			<dl class="col features">
				<?php foreach ( $docs as $wmds_doc ) : ?>
					<div>
						<dt><a href="<?php echo $site->e( $wmds_doc['slug'] ); ?>.html"><?php echo $site->e( $wmds_doc['title'] ); ?></a></dt>
						<dd><?php echo $site->e( ucfirst( $wmds_doc['summary'] ) ); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
		<?php else : ?>
			<div class="col prose">
				<?php echo $wmds_section['html']; ?>
			</div>
		<?php endif; ?>
	</section>
<?php endforeach; ?>

<?php if ( $releases ) : ?>
	<section class="block grid" id="releases">
		<h2 class="label">Recent releases</h2>
		<div class="col">
			<dl class="features">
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
