<?php

$fahrzeugsync_prev = null;
$fahrzeugsync_next = null;

foreach ( $docs as $fahrzeugsync_index => $fahrzeugsync_entry ) {
	if ( $fahrzeugsync_entry['slug'] === $doc['slug'] ) {
		$fahrzeugsync_prev = $fahrzeugsync_index > 0 ? $docs[ $fahrzeugsync_index - 1 ] : null;
		$fahrzeugsync_next = isset( $docs[ $fahrzeugsync_index + 1 ] ) ? $docs[ $fahrzeugsync_index + 1 ] : null;
	}
}

$fahrzeugsync_active = $doc['slug'];
require __DIR__ . '/parts/docs-nav.php';
?>
<div class="docs">
	<?php echo $fahrzeugsync_docs_nav; ?>

	<article class="doc">
		<header class="doc__head">
			<h1><?php echo $site->e( $doc['title'] ); ?></h1>
			<?php if ( '' !== $summary ) : ?>
				<p class="doc__lede"><?php echo $site->e( $summary ); ?></p>
			<?php endif; ?>
		</header>

		<div class="prose">
			<?php echo $html; ?>
		</div>

		<footer class="doc__foot">
			<nav class="pager" aria-label="More documentation">
				<?php if ( $fahrzeugsync_prev ) : ?>
					<a class="pager__link" href="<?php echo $site->e( $fahrzeugsync_prev['slug'] ); ?>.html" rel="prev">
						<span>Previous</span>
						<strong>← <?php echo $site->e( $fahrzeugsync_prev['title'] ); ?></strong>
					</a>
				<?php endif; ?>
				<?php if ( $fahrzeugsync_next ) : ?>
					<a class="pager__link pager__link--next" href="<?php echo $site->e( $fahrzeugsync_next['slug'] ); ?>.html" rel="next">
						<span>Next</span>
						<strong><?php echo $site->e( $fahrzeugsync_next['title'] ); ?> →</strong>
					</a>
				<?php endif; ?>
			</nav>
			<a class="edit" href="<?php echo $site->e( $edit ); ?>">Edit this page on GitHub</a>
		</footer>
	</article>

	<?php if ( count( $toc ) > 1 ) : ?>
		<aside class="toc" aria-labelledby="toc-title">
			<p class="toc__title" id="toc-title">On this page</p>
			<ul>
				<?php foreach ( $toc as $fahrzeugsync_item ) : ?>
					<li class="toc__l<?php echo (int) $fahrzeugsync_item['level']; ?>"><a href="#<?php echo $site->e( $fahrzeugsync_item['id'] ); ?>"><?php echo $site->e( $fahrzeugsync_item['text'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</aside>
	<?php endif; ?>
</div>
