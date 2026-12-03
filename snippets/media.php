<?php

	$radiusParams = [
		'radius'            => $content->mediaradius()->value(),
		'radiusTopLeft'     => $content->radiustopleft()->toBool(),
		'radiusTopRight'    => $content->radiustopright()->toBool(),
		'radiusBottomLeft'  => $content->radiusbottomleft()->toBool(),
		'radiusBottomRight' => $content->radiusbottomright()->toBool(),
	];

	// Effects (the block's tab "Effects"; fields missing: none)
	$fxValue = fn (string $field) => (string) $content->content()->get($field)->value();
	$effects = [
		'appear'  => $fxValue('effectappear'),
		'hover'   => $fxValue('effecthover'),
		'caption' => $fxValue('effectcaption'),
		'lightbox' => $fxValue('effectlightbox'),
		'motion'  => $content->mediatype()->value() === 'slideshow' ? $fxValue('effectmotionslideshow') : $fxValue('effectmotion'),
	];

	// to the block's edges (the caller's): as wide as it goes
	$mediaSize      = !empty($edge) ? 'fullscreen' : $content->mediasize()->value();
	$mediaAlignment = !empty($edge) ? 'center' : $content->mediaalignment()->value();

	// Image
	if ($content->mediatype()->value() === 'image'):
		snippet('image', array_merge([
			'file'      => $content->image(),
			'size'      => $mediaSize,
			'alignment' => $mediaAlignment,
			'effects'   => $effects,
		], $radiusParams, isset($sizes) ? ['sizes' => $sizes] : []));

	// Images
	elseif ($content->mediatype()->value() === 'slideshow'):
		snippet('images', array_merge([
			'files'     => $content->slideshow(),
			'size'      => $mediaSize,
			'alignment' => $mediaAlignment,
			'effects'   => $effects,
		], $radiusParams, isset($sizes) ? ['sizes' => $sizes] : []));

	// Video
	elseif ($content->mediatype()->value() === 'video'):
		snippet('video', array_merge([
			'file'      => $content->video(),
			'url'       => $content->videourl()->value(),
			'size'      => $mediaSize,
			'alignment' => $mediaAlignment,
			'source'    => $content->videosource()->value(),
			'effects'   => $effects,
		], $radiusParams));
	endif;
