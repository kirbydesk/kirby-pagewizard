<?php snippet('header'); ?>
	<main>
			<?php
			// a page without blocks: the breadcrumb at the top of the content
			// (with blocks it sits in the first one, see pwBreadcrumb)
			if ($breadcrumb = pwBreadcrumb::forPage($page)) :
				echo '<section data-block="breadcrumb" data-style="default"><div data-layout="grid"><div data-layout="grid-item">' . "\n" . $breadcrumb . '</div></div></section>' . "\n";
			endif; ?>
			<?=$page->blocks()->toBlocks() ?>
	</main>
<?php snippet('footer');
