<?php

ob_start();
?>
<nav class="docs-nav" aria-label="Documentation">
	<p class="docs-nav__title">Documentation</p>
	<ul>
		<?php foreach ( $docs as $fahrzeugsync_entry ) : ?>
			<li><a href="<?php echo $site->e( $fahrzeugsync_entry['slug'] ); ?>.html"<?php echo $fahrzeugsync_entry['slug'] === $fahrzeugsync_active ? ' aria-current="page"' : ''; ?>><?php echo $site->e( $fahrzeugsync_entry['title'] ); ?></a></li>
		<?php endforeach; ?>
		<li class="docs-nav__sep"><a href="changelog.html"<?php echo 'changelog' === $fahrzeugsync_active ? ' aria-current="page"' : ''; ?>>Changelog</a></li>
	</ul>
</nav>
<?php
$fahrzeugsync_docs_nav = ob_get_clean();
