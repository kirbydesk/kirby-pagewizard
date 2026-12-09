<?php

// the blocks of the "add block" dialog: alphabetical by their name in the
// panel's language (the order of activation in the Project Wizard is no
// order)
$pwSortBlocks = function (array $types): array {
	$name = function (string $type): string {
		$bp  = \Kirby\Cms\Blueprint::find('blocks/' . $type);
		$key = is_array($bp) ? ($bp['name'] ?? $type) : $type;
		return \Kirby\Toolkit\I18n::translate($key, $key) ?? $type;
	};
	$names = array_combine($types, array_map($name, $types));
	$collator = class_exists('Collator') ? new \Collator(\Kirby\Toolkit\I18n::locale() ?? 'de') : null;
	usort($types, fn($a, $b) => $collator ? $collator->compare($names[$a], $names[$b]) : strnatcasecmp($names[$a], $names[$b]));
	return $types;
};

// the blocks switched on in the Project Wizard whose blueprint exists: a block
// whose plugin was removed (e.g. kirbyblock-contactform) is left out – one
// missing blueprint would take the whole content tab with it
$pwKnownBlocks = function (array $types): array {
	return array_values(array_filter($types, function (string $type): bool {
		try {
			return \Kirby\Cms\Blueprint::find('blocks/' . $type) !== null;
		} catch (\Throwable) {
			return false;
		}
	}));
};

/**
 * A structure tab with the page types of other plugins (pwConfig::pageType()):
 * their pages listed, new ones offered only while they may be created
 */
$pwPageTypes = function (string $file, string $parent): array {
	$data = \Kirby\Data\Data::read($file);
	$all  = pwConfig::pageTypesFor($parent);
	if ($all === []) return $data;
	$creatable = pwConfig::pageTypesFor($parent, true);
	foreach ($data['columns'] as &$column) {
		foreach ($column['sections'] as &$section) {
			if (($section['type'] ?? null) !== 'pages') continue;
			$own = $section['templates'] ?? [];
			$section['templates'] = array_values(array_unique([...$own, ...$all]));
			if ($creatable !== $all) $section['create'] = array_values(array_unique([...$own, ...$creatable]));
		}
	}
	return $data;
};

return [

	/* -------------- Pages --------------*/
	'site' => __DIR__ . '/../../blueprints/site.yml',
	'pages/article' => __DIR__ . '/../../blueprints/pages/article.yml',
	'pages/category' => __DIR__ . '/../../blueprints/pages/category.yml',
	'pages/subcategory' => __DIR__ . '/../../blueprints/pages/subcategory.yml',
	'pages/error' => __DIR__ . '/../../blueprints/pages/error.yml',
	'pages/home' => __DIR__ . '/../../blueprints/pages/home.yml',

	/* -------------- Tabs --------------*/
	'tabs/content' => function() use ($pwSortBlocks, $pwKnownBlocks) {
		$data          = \Kirby\Data\Data::read(__DIR__ . '/../../blueprints/tabs/content.yml');
		$allBlocks     = $pwKnownBlocks(pwConfig::projectConfig('blocks'));
		// (blocks of other plugins with content of their own: "Dynamic")
		$dynamic       = array_values(array_intersect(pwConfig::dynamicBlocks(), $allBlocks));
		$staticBlocks  = $pwSortBlocks(array_values(array_filter($allBlocks, fn($b) => str_starts_with($b, 'pw') && !in_array($b, $dynamic, true))));
		$projectBlocks = array_values(array_filter($allBlocks, fn($b) => !str_starts_with($b, 'pw')));

		$fieldsets = [];
		if (!empty($staticBlocks)) {
			$fieldsets['static-blocks'] = [
				'label'     => 'pw.fieldsets.static-blocks',
				'type'      => 'group',
				'fieldsets' => $staticBlocks,
			];
		}
		if (!empty($projectBlocks)) {
			$fieldsets['project-blocks'] = [
				'label'     => 'pw.fieldsets.project-blocks',
				'type'      => 'group',
				'fieldsets' => $projectBlocks,
			];
		}
		if (!empty($allBlocks)) {
			$hasShared = site()->sharedblocks()->isNotEmpty();
			$dynamicBlocks = [...($hasShared ? ['pwshared'] : []), ...$pwSortBlocks($dynamic)];
			if ($dynamicBlocks) {
				$fieldsets['dynamic-blocks'] = [
					'label'     => 'pw.fieldsets.dynamic-blocks',
					'type'      => 'group',
					'fieldsets' => $dynamicBlocks,
				];
			}
		}

		$data['columns'][0]['sections']['content']['fields']['blocks']['fieldsets'] = $fieldsets;
		return $data;
	},

	'tabs/files/image' => __DIR__ . '/../../blueprints/tabs/files/image.yml',
	'tabs/files/legal' => __DIR__ . '/../../blueprints/tabs/files/legal.yml',
	'tabs/files/video' => __DIR__ . '/../../blueprints/tabs/files/video.yml',
	'tabs/files/video-accessibility' => __DIR__ . '/../../blueprints/tabs/files/video-accessibility.yml',
	'tabs/files/video-player' => __DIR__ . '/../../blueprints/tabs/files/video-player.yml',
	'tabs/home' => __DIR__ . '/../../blueprints/tabs/home.yml',
	'tabs/media' => __DIR__ . '/../../blueprints/tabs/media.yml',
	'tabs/project' => __DIR__ . '/../../blueprints/tabs/project.yml',
	'tabs/shared' => function() use ($pwSortBlocks, $pwKnownBlocks) {
		$data          = \Kirby\Data\Data::read(__DIR__ . '/../../blueprints/tabs/shared.yml');
		$allBlocks     = $pwKnownBlocks(pwConfig::projectConfig('blocks'));
		$staticBlocks  = $pwSortBlocks(array_values(array_filter($allBlocks, fn($b) => str_starts_with($b, 'pw'))));
		$projectBlocks = array_values(array_filter($allBlocks, fn($b) => !str_starts_with($b, 'pw')));

		$fieldsets = [];
		if (!empty($staticBlocks)) {
			$fieldsets['static-blocks'] = [
				'label'     => 'pw.fieldsets.static-blocks',
				'type'      => 'group',
				'fieldsets' => $staticBlocks,
			];
		}
		if (!empty($projectBlocks)) {
			$fieldsets['project-blocks'] = [
				'label'     => 'pw.fieldsets.project-blocks',
				'type'      => 'group',
				'fieldsets' => $projectBlocks,
			];
		}

		$data['columns'][0]['sections']['shared']['fields']['sharedblocks']['fieldsets'] = $fieldsets;
		return $data;
	},
	'tabs/properties' => __DIR__ . '/../../blueprints/tabs/properties.yml',
	'tabs/scripts' => __DIR__ . '/../../blueprints/tabs/scripts.yml',
	'tabs/settings' => __DIR__ . '/../../blueprints/tabs/settings.yml',
	'tabs/site' => fn () => $pwPageTypes(__DIR__ . '/../../blueprints/tabs/site.yml', 'site'),
	'tabs/structure' => fn () => $pwPageTypes(__DIR__ . '/../../blueprints/tabs/structure.yml', 'category'),
	'tabs/substructure' => fn () => $pwPageTypes(__DIR__ . '/../../blueprints/tabs/substructure.yml', 'subcategory'),

	/* -------------- Blocks --------------*/
	'blocks/pwButtons' => __DIR__ . '/../../blueprints/blocks/buttons/index.yml',
	'blocks/pwButton' => __DIR__ . '/../../blueprints/blocks/buttons/item.yml',
	'blocks/pwFooter' => __DIR__ . '/../../blueprints/blocks/footer/index.yml',
	'blocks/pwFooterItem' => __DIR__ . '/../../blueprints/blocks/footer/item.yml',
	'blocks/pwshared'  => function() {
		$data = \Kirby\Data\Data::read(__DIR__ . '/../../blueprints/blocks/shared/index.yml');
		$sharedBlocks = site()->sharedblocks()->toBlocks();
		if ($sharedBlocks->count() === 1) {
			$data['fields']['sharedId'] = [
				'type'     => 'hidden',
				'default'  => $sharedBlocks->first()->id(),
			];
		}
		return $data;
	},

	/* -------------- Fields --------------*/
	'pagewizard/fields/address' => __DIR__ . '/../../blueprints/fields/address.yml',
	'pagewizard/fields/address-country' => __DIR__ . '/../../blueprints/fields/address-country.yml',
	'pagewizard/fields/address-email' => __DIR__ . '/../../blueprints/fields/address-email.yml',
	'pagewizard/fields/address-fax' => __DIR__ . '/../../blueprints/fields/address-fax.yml',
	'pagewizard/fields/address-name' => __DIR__ . '/../../blueprints/fields/address-name.yml',
	'pagewizard/fields/address-phone' => __DIR__ . '/../../blueprints/fields/address-phone.yml',
	'pagewizard/fields/address-whatsapp' => __DIR__ . '/../../blueprints/fields/address-whatsapp.yml',
	'pagewizard/fields/author' => __DIR__ . '/../../blueprints/fields/author.yml',
	'pagewizard/fields/background-color' => __DIR__ . '/../../blueprints/fields/background-color.yml',
	'pagewizard/fields/background-type' => __DIR__ . '/../../blueprints/fields/background-type.yml',
	'pagewizard/fields/block-size' => __DIR__ . '/../../blueprints/fields/block-size.yml',
	'pagewizard/fields/blocks' => __DIR__ . '/../../blueprints/fields/blocks.yml',
	'pagewizard/fields/blur' => __DIR__ . '/../../blueprints/fields/blur.yml',
	'pagewizard/fields/button-style' => __DIR__ . '/../../blueprints/fields/button-style.yml',
	'pagewizard/fields/buttons-alignment' => __DIR__ . '/../../blueprints/fields/buttons-alignment.yml',
	'pagewizard/fields/columns' => __DIR__ . '/../../blueprints/fields/columns.yml',
	'pagewizard/fields/copyright' => __DIR__ . '/../../blueprints/fields/copyright.yml',
	'pagewizard/fields/customtheme' => __DIR__ . '/../../blueprints/fields/customtheme.yml',
	'pagewizard/fields/distribution' => __DIR__ . '/../../blueprints/fields/distribution.yml',
	'pagewizard/fields/fragment' => __DIR__ . '/../../blueprints/fields/fragment.yml',
	'pagewizard/fields/grid-offset' => __DIR__ . '/../../blueprints/fields/grid-offset.yml',
	'pagewizard/fields/grid-size' => __DIR__ . '/../../blueprints/fields/grid-size.yml',
	'pagewizard/fields/icon' => __DIR__ . '/../../blueprints/fields/icon.yml',
	'pagewizard/fields/heading' => __DIR__ . '/../../blueprints/fields/heading.yml',
	'pagewizard/fields/height' => __DIR__ . '/../../blueprints/fields/height.yml',
	'pagewizard/fields/icon' => __DIR__ . '/../../blueprints/fields/icon.yml',
	'pagewizard/fields/image' => __DIR__ . '/../../blueprints/fields/image.yml',
	'pagewizard/fields/image-aria-describedby' => __DIR__ . '/../../blueprints/fields/image-aria-describedby.yml',
	'pagewizard/fields/image-aria-label' => __DIR__ . '/../../blueprints/fields/image-aria-label.yml',
	'pagewizard/fields/image-caption' => __DIR__ . '/../../blueprints/fields/image-caption.yml',
	'pagewizard/fields/image-crop' => __DIR__ . '/../../blueprints/fields/image-crop.yml',
	'pagewizard/fields/image-description' => __DIR__ . '/../../blueprints/fields/image-description.yml',
	'pagewizard/fields/image-ratio' => __DIR__ . '/../../blueprints/fields/image-ratio.yml',
	'pagewizard/fields/image-title' => __DIR__ . '/../../blueprints/fields/image-title.yml',
	'pagewizard/fields/image-type' => __DIR__ . '/../../blueprints/fields/image-type.yml',
	'pagewizard/fields/image-zoom' => __DIR__ . '/../../blueprints/fields/image-zoom.yml',
	'pagewizard/fields/images' => __DIR__ . '/../../blueprints/fields/images.yml',
	'pagewizard/fields/link-align' => __DIR__ . '/../../blueprints/fields/link-align.yml',
	'pagewizard/fields/link-aria-describedby' => __DIR__ . '/../../blueprints/fields/link-aria-describedby.yml',
	'pagewizard/fields/link-aria-label' => __DIR__ . '/../../blueprints/fields/link-aria-label.yml',
	'pagewizard/fields/link-external' => __DIR__ . '/../../blueprints/fields/link-external.yml',
	'pagewizard/fields/link-internal' => __DIR__ . '/../../blueprints/fields/link-internal.yml',
	'pagewizard/fields/link-rel' => __DIR__ . '/../../blueprints/fields/link-rel.yml',
	'pagewizard/fields/link-target' => __DIR__ . '/../../blueprints/fields/link-target.yml',
	'pagewizard/fields/link-text' => __DIR__ . '/../../blueprints/fields/link-text.yml',
	'pagewizard/fields/link-type' => __DIR__ . '/../../blueprints/fields/link-type.yml',
	'pagewizard/fields/media-alignment' => __DIR__ . '/../../blueprints/fields/media-alignment.yml',
	'pagewizard/fields/media-copyright' => __DIR__ . '/../../blueprints/fields/media-copyright.yml',
	'pagewizard/fields/media-creator' => __DIR__ . '/../../blueprints/fields/media-creator.yml',
	'pagewizard/fields/media-credit' => __DIR__ . '/../../blueprints/fields/media-credit.yml',
	'pagewizard/fields/media-license' => __DIR__ . '/../../blueprints/fields/media-license.yml',
	'pagewizard/fields/media-radius' => __DIR__ . '/../../blueprints/fields/media-radius.yml',
	'pagewizard/fields/media-size' => __DIR__ . '/../../blueprints/fields/media-size.yml',
	'pagewizard/fields/media-source' => __DIR__ . '/../../blueprints/fields/media-source.yml',
	'pagewizard/fields/media-type' => __DIR__ . '/../../blueprints/fields/media-type.yml',
	'pagewizard/fields/meta-author' => __DIR__ . '/../../blueprints/fields/meta-author.yml',
	'pagewizard/fields/meta-image' => __DIR__ . '/../../blueprints/fields/meta-image.yml',
	'pagewizard/fields/seo-index' => __DIR__ . '/../../blueprints/fields/seo-index.yml',
	// (only while the breadcrumb is switched on in Project Wizard › Elements)
	'pagewizard/fields/breadcrumb-hidden' => function () {
		return pwBreadcrumb::settings()['show']
			? \Kirby\Data\Data::read(__DIR__ . '/../../blueprints/fields/breadcrumb-hidden.yml')
			: ['type' => 'hidden'];
	},
	'pagewizard/fields/meta-description' => __DIR__ . '/../../blueprints/fields/meta-description.yml',
	'pagewizard/fields/meta-keywords' => __DIR__ . '/../../blueprints/fields/meta-keywords.yml',
	'pagewizard/fields/meta-navigationtitle' => __DIR__ . '/../../blueprints/fields/meta-navigationtitle.yml',
	'pagewizard/fields/meta-pagetitle' => __DIR__ . '/../../blueprints/fields/meta-pagetitle.yml',
	'pagewizard/fields/meta-teaser' => __DIR__ . '/../../blueprints/fields/meta-teaser.yml',
	'pagewizard/fields/overlay-intensity' => __DIR__ . '/../../blueprints/fields/overlay-intensity.yml',
	'pagewizard/fields/overlay-position' => __DIR__ . '/../../blueprints/fields/overlay-position.yml',
	'pagewizard/fields/overlay-width' => __DIR__ . '/../../blueprints/fields/overlay-width.yml',
	'pagewizard/fields/overlay-type' => __DIR__ . '/../../blueprints/fields/overlay-type.yml',
	'pagewizard/fields/position-horizontal' => __DIR__ . '/../../blueprints/fields/position-horizontal.yml',
	'pagewizard/fields/position-vertical' => __DIR__ . '/../../blueprints/fields/position-vertical.yml',
	'pagewizard/fields/quote' => __DIR__ . '/../../blueprints/fields/quote.yml',
	'pagewizard/fields/seo-canonical' => __DIR__ . '/../../blueprints/fields/seo-canonical.yml',
	'pagewizard/fields/seo-robots' => __DIR__ . '/../../blueprints/fields/seo-robots.yml',
	'pagewizard/fields/shared-name' => __DIR__ . '/../../blueprints/fields/shared-name.yml',
	'pagewizard/fields/spacing' => __DIR__ . '/../../blueprints/fields/spacing.yml',
	'pagewizard/fields/style' => __DIR__ . '/../../blueprints/fields/style.yml',
	'pagewizard/fields/tagline' => __DIR__ . '/../../blueprints/fields/tagline.yml',
	'pagewizard/fields/text-color' => __DIR__ . '/../../blueprints/fields/text-color.yml',
	'pagewizard/fields/text-mode' => __DIR__ . '/../../blueprints/fields/text-mode.yml',
	'pagewizard/fields/text-textarea' => __DIR__ . '/../../blueprints/fields/text-textarea.yml',
	'pagewizard/fields/text-writer' => __DIR__ . '/../../blueprints/fields/text-writer.yml',
	'pagewizard/fields/toggle' => __DIR__ . '/../../blueprints/fields/toggle.yml',
	'pagewizard/fields/video' => __DIR__ . '/../../blueprints/fields/video.yml',
	'pagewizard/fields/video-aria-describedby' => __DIR__ . '/../../blueprints/fields/video-aria-describedby.yml',
	'pagewizard/fields/video-aria-label' => __DIR__ . '/../../blueprints/fields/video-aria-label.yml',
	'pagewizard/fields/video-audiodescription' => __DIR__ . '/../../blueprints/fields/video-audiodescription.yml',
	'pagewizard/fields/video-autoplay' => __DIR__ . '/../../blueprints/fields/video-autoplay.yml',
	'pagewizard/fields/video-caption' => __DIR__ . '/../../blueprints/fields/video-caption.yml',
	'pagewizard/fields/video-chapters' => __DIR__ . '/../../blueprints/fields/video-chapters.yml',
	'pagewizard/fields/video-controls' => __DIR__ . '/../../blueprints/fields/video-controls.yml',
	'pagewizard/fields/video-description' => __DIR__ . '/../../blueprints/fields/video-description.yml',
	'pagewizard/fields/video-loop' => __DIR__ . '/../../blueprints/fields/video-loop.yml',
	'pagewizard/fields/video-muted' => __DIR__ . '/../../blueprints/fields/video-muted.yml',
	'pagewizard/fields/video-poster' => __DIR__ . '/../../blueprints/fields/video-poster.yml',
	'pagewizard/fields/video-preload' => __DIR__ . '/../../blueprints/fields/video-preload.yml',
	'pagewizard/fields/video-ratio' => __DIR__ . '/../../blueprints/fields/video-ratio.yml',
	'pagewizard/fields/video-source' => __DIR__ . '/../../blueprints/fields/video-source.yml',
	'pagewizard/fields/video-subtitle' => __DIR__ . '/../../blueprints/fields/video-subtitle.yml',
	'pagewizard/fields/video-title' => __DIR__ . '/../../blueprints/fields/video-title.yml',
	'pagewizard/fields/video-transcript' => __DIR__ . '/../../blueprints/fields/video-transcript.yml',
	'pagewizard/fields/video-url' => __DIR__ . '/../../blueprints/fields/video-url.yml',

	/* -------------- Headlines --------------*/
	'pagewizard/headlines/accessibility' => __DIR__ . '/../../blueprints/headlines/accessibility.yml',
	'pagewizard/headlines/background' => __DIR__ . '/../../blueprints/headlines/background.yml',
	'pagewizard/headlines/blockradius' => __DIR__ . '/../../blueprints/headlines/blockradius.yml',
	'pagewizard/headlines/blocksettings' => __DIR__ . '/../../blueprints/headlines/blocksettings.yml',
	'pagewizard/headlines/color' => __DIR__ . '/../../blueprints/headlines/color.yml',
	'pagewizard/headlines/columns' => __DIR__ . '/../../blueprints/headlines/columns.yml',
	'pagewizard/headlines/contact' => __DIR__ . '/../../blueprints/headlines/contact.yml',
	'pagewizard/headlines/content' => __DIR__ . '/../../blueprints/headlines/content.yml',
	'pagewizard/headlines/contentposition' => __DIR__ . '/../../blueprints/headlines/contentposition.yml',
	'pagewizard/headlines/contentspacing' => __DIR__ . '/../../blueprints/headlines/contentspacing.yml',
	'pagewizard/headlines/copyrights' => __DIR__ . '/../../blueprints/headlines/copyrights.yml',
	'pagewizard/headlines/distribution' => __DIR__ . '/../../blueprints/headlines/distribution.yml',
	'pagewizard/headlines/editorsettings' => __DIR__ . '/../../blueprints/headlines/editorsettings.yml',
	'pagewizard/headlines/effects' => __DIR__ . '/../../blueprints/headlines/effects.yml',
	'pagewizard/headlines/fieldsettings' => __DIR__ . '/../../blueprints/headlines/fieldsettings.yml',
	'pagewizard/headlines/footer' => __DIR__ . '/../../blueprints/headlines/footer.yml',
	'pagewizard/headlines/grid' => __DIR__ . '/../../blueprints/headlines/grid.yml',
	'pagewizard/headlines/image' => __DIR__ . '/../../blueprints/headlines/image.yml',
	'pagewizard/headlines/imagesettings' => __DIR__ . '/../../blueprints/headlines/imagesettings.yml',
	'pagewizard/headlines/item' => __DIR__ . '/../../blueprints/headlines/item.yml',
	'pagewizard/headlines/layout' => __DIR__ . '/../../blueprints/headlines/layout.yml',
	'pagewizard/headlines/license' => __DIR__ . '/../../blueprints/headlines/license.yml',
	'pagewizard/headlines/link' => __DIR__ . '/../../blueprints/headlines/link.yml',
	'pagewizard/headlines/meta' => __DIR__ . '/../../blueprints/headlines/meta.yml',
	'pagewizard/headlines/player' => __DIR__ . '/../../blueprints/headlines/player.yml',
	'pagewizard/headlines/preview' => __DIR__ . '/../../blueprints/headlines/preview.yml',
	'pagewizard/headlines/properties' => __DIR__ . '/../../blueprints/headlines/properties.yml',
	'pagewizard/headlines/seo' => __DIR__ . '/../../blueprints/headlines/seo.yml',
	'pagewizard/headlines/slideshow' => __DIR__ . '/../../blueprints/headlines/slideshow.yml',
	'pagewizard/headlines/spacing' => __DIR__ . '/../../blueprints/headlines/spacing.yml',
	'pagewizard/headlines/style' => __DIR__ . '/../../blueprints/headlines/style.yml',
	'pagewizard/headlines/subtitles' => __DIR__ . '/../../blueprints/headlines/subtitles.yml',
	'pagewizard/headlines/theme' => __DIR__ . '/../../blueprints/headlines/theme.yml',
	'pagewizard/headlines/video' => __DIR__ . '/../../blueprints/headlines/video.yml',

	/* -------------- Files --------------*/
	'files/pwBackgroundimage' => __DIR__ . '/../../blueprints/files/backgroundimage.yml',
	'files/pwDownload' => __DIR__ . '/../../blueprints/files/download.yml',
	'files/pwImage' => __DIR__ . '/../../blueprints/files/image.yml',
	'files/pwPoster' => __DIR__ . '/../../blueprints/files/poster.yml',
	'files/pwVideo' => __DIR__ . '/../../blueprints/files/video.yml',
];