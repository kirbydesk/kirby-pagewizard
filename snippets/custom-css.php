<?php // Custom CSS block styles

?><style>
	section[data-block-id="<?=$blockid?>"] {
		background-color:<?=$backgroundcolor?>;
	}
	section[data-block-id="<?=$blockid?>"] [data-field="heading"],
	section[data-block-id="<?=$blockid?>"] [data-field="tagline"],
	section[data-block-id="<?=$blockid?>"] [data-field="textarea"],
	section[data-block-id="<?=$blockid?>"] [data-field="writer"],
	section[data-block-id="<?=$blockid?>"] [data-field="markdown"],
	section[data-block-id="<?=$blockid?>"] [data-field="icon"],
	section[data-block-id="<?=$blockid?>"] [data-field="quote"],
	section[data-block-id="<?=$blockid?>"] [data-field="cite"],
	section[data-block-id="<?=$blockid?>"] [data-entry] > [data-field="heading"],
	section[data-block-id="<?=$blockid?>"] [data-entry] > [data-field="text"]{
		color: <?=$textcolor?>;
	}
<?php if (!empty($textcolor)): ?>
	section[data-block-id="<?=$blockid?>"] [data-field="tagline"] {
		--pw-leadline-color: <?=$textcolor?>;
		--pw-leadline-wave: <?=pwConfig::leadlineWave((string) $textcolor)?>;
	}
<?php endif ?>
	section[data-block-id="<?=$blockid?>"] {
		--pw-list-marker: <?=$textcolor?>;
		--pw-list-number: <?=$textcolor?>;
	}
	section[data-block-id="<?=$blockid?>"] [data-field="icon"] svg {
		fill: <?=$textcolor?>;
	}
	section[data-block-id="<?=$blockid?>"] [data-field="breadcrumb"] {
		color: color-mix(in srgb, <?=$textcolor?> 75%, transparent);
	}
	section[data-block-id="<?=$blockid?>"] [data-field="breadcrumb"] :is(a:hover, [aria-current]) {
		color: <?=$textcolor?>;
	}
	section[data-block-id="<?=$blockid?>"] [data-opacity="dimmed"]{
		color: color-mix(in srgb, <?=$textcolor?> 80%, transparent);
	}
	section[data-block-id="<?=$blockid?>"] [data-field="slideshow"] .swiper-pagination-bullet,
	section[data-block-id="<?=$blockid?>"] [data-field="slideshow"] .swiper-pagination-bullet-active {
			background: <?=$textcolor?>;
	}
</style>