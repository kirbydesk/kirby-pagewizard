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

	// Image
	if ($content->mediatype()->value() === 'image'):
		snippet('image', array_merge([
			'file'      => $content->image(),
			'size'      => $content->mediasize()->value(),
			'alignment' => $content->mediaalignment()->value(),
			'effects'   => $effects,
		], $radiusParams, isset($sizes) ? ['sizes' => $sizes] : []));

	// Images
	elseif ($content->mediatype()->value() === 'slideshow'):
		snippet('images', array_merge([
			'files'     => $content->slideshow(),
			'size'      => $content->mediasize()->value(),
			'alignment' => $content->mediaalignment()->value(),
			'effects'   => $effects,
		], $radiusParams, isset($sizes) ? ['sizes' => $sizes] : []));

	// Video
	elseif ($content->mediatype()->value() === 'video'):
		snippet('video', array_merge([
			'file'      => $content->video(),
			'url'       => $content->videourl()->value(),
			'size'      => $content->mediasize()->value(),
			'alignment' => $content->mediaalignment()->value(),
			'source'    => $content->videosource()->value(),
			'effects'   => $effects,
		], $radiusParams));
	endif;
