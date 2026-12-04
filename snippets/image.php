<?php

$file = $file?->toFile();

if ($file):
	// Thumb options
	$thumbOptions = ['width' => 1280, 'quality' => 90, 'format' => 'webp'];
	// (the caller may demand cropping, e.g. the cards' fixed ratio: then the
	// focus point picks the section)
	$crop = ($cover ?? false) || $file->imageCrop()->toBool();
	$ratio = $file->imageRatio()->value();
	// (the caller may demand a format, e.g. the gallery's: then cropped)
	if (!empty($format)):
		$ratio = $format;
		$crop  = true;
	endif;

	// Srcset (Feature 2: responsive file sizes)
	$srcset = $file->srcset([480, 720, 960, 1280]);
	$sizes = $sizes ?? match($size) {
		'xsmall' => '25vw',
		'small'  => '33vw',
		'medium' => '50vw',
		'large'  => '75vw',
		default  => '100vw',
	};

	// Image type: decorative (false) vs informative (true)
	$isInformative = $file->imageType()->toBool();

	// Title (for both decorative and informative)
	$title = $file->imageTitle()->isNotEmpty() ? esc($file->imageTitle()->value()) : '';

	// Accessibility attributes (only for informative images)
	$alt = '';
	$describedby = '';
	$describedbyId = '';

	if ($isInformative) {
		$alt = $file->imageDescription()->isNotEmpty() ? esc($file->imageDescription()->value()) : '';
		$describedby = $file->ariaDescribedby()->isNotEmpty() ? esc($file->ariaDescribedby()->value()) : '';
		$describedbyId = $describedby ? 'desc-' . $file->id() : '';
	}

	// Focus point
	$focus = $file->focus()->isNotEmpty() ? $file->focus()->value() : '50% 50%';

	// Zoom (the caller may forbid it – e.g. an image inside a link: no
	// link in a link)
	$zoom = empty($noZoom) && (!empty($forceZoom) || $file->imageZoom()->toBool());
	// the magnifier: in the corner or, on hover, large in the middle (the
	// picture dimmed or not), or hidden everywhere – Project Wizard ›
	// Elements › Media › Zoom icon
	static $zoomLook = null;
	if ($zoomLook === null):
		$zoomVars  = pwConfig::readJson(pwConfig::pluginDir() . '/config/elements.json')['media']['vars'] ?? [];
		$zoomOwn   = pwConfig::projectOverride('elements')['global'] ?? [];
		$zoomPick  = fn (string $name, array $allowed) => in_array($v = $zoomOwn[$name] ?? $zoomVars[$name]['value'] ?? $allowed[0], $allowed, true) ? $v : $allowed[0];
		$zoomLook  = ['display' => $zoomPick('image-zoom-display', ['corner', 'hover', 'hidden']), 'dim' => $zoomPick('image-zoom-dim', ['on', 'off']) === 'on'];
	endif;

	// Radius
	// clip-path and isolation: browsers sometimes lose the overflow clip of a video or image layer while
	// scrolling (e.g. under a fixed header) – the square inside then shows. The inner div takes the radius too.
	$radiusStyle = '';
	$radiusValue = $radius ?? '';
	if ($radiusValue === 'round') {
		$ratio = '1/1';
		$crop  = true;
		$radiusStyle = 'border-radius:9999px;overflow:hidden;clip-path:inset(0 round 9999px);isolation:isolate;';
	} elseif ($radiusValue === 'custom') {
		$isTrue = fn($v) => $v === true || $v === 'true' || $v === 1;
		$tl = $isTrue($radiusTopLeft     ?? false) ? 'var(--media-radius-top-left)'     : '0';
		$tr = $isTrue($radiusTopRight    ?? false) ? 'var(--media-radius-top-right)'    : '0';
		$br = $isTrue($radiusBottomRight ?? false) ? 'var(--media-radius-bottom-right)' : '0';
		$bl = $isTrue($radiusBottomLeft  ?? false) ? 'var(--media-radius-bottom-left)'  : '0';
		$radiusStyle = "border-radius:{$tl} {$tr} {$br} {$bl};overflow:hidden;clip-path:inset(0 round {$tl} {$tr} {$br} {$bl});isolation:isolate;";
	}

	// Effects (the caller's: appear, hover, caption on hover, motion – see
	// media-effects.css and 06_effects.js); none, off: no attribute
	$fx = is_array($effects ?? null) ? $effects : [];
	$fxAttrs = '';
	foreach (['appear', 'hover', 'caption', 'motion', 'lightbox'] as $fxKey):
		$fxValue = (string) ($fx[$fxKey] ?? '');
		if ($fxValue !== '' && $fxValue !== 'none' && $fxValue !== 'off') $fxAttrs .= ' data-fx-' . $fxKey . '="' . esc($fxValue, 'attr') . '"';
	endforeach;

	// Output
	echo '<div data-field="image" data-size="'.$size.'" data-align="'.$alignment.'"'.$fxAttrs.'>';
	echo '<figure';
	e($crop, ' data-crop="cover"');
	e(!empty($ratio) && $ratio !== 'auto', ' data-ratio="'.$ratio.'"');
	e($zoom, ' data-zoom="' . $zoomLook['display'] . '"');
	e($zoom && $zoomLook['display'] === 'hover' && $zoomLook['dim'], ' data-zoom-dim');
	e(!empty($radiusStyle), ' style="'.$radiusStyle.'"');
	echo '>';
	echo '<div'.(empty($radiusStyle) ? '' : ' style="border-radius:inherit"').'>';
	if ($zoom):
		$captionText = $file->imageCaption()->isNotEmpty() ? esc($file->imageCaption()->value()) : '';
		// (the caller may group the images, e.g. a gallery's: one lightbox
		// to page through)
		$lightboxId = !empty($lightboxGroup) ? $lightboxGroup : 'img-' . uniqid();
		echo '<a href="'.$file->url().'" class="glightbox" data-gallery="'.$lightboxId.'" aria-label="'.t('pw.lightbox.open').'"';
		e(!empty($captionText), ' data-description="'.$captionText.'"');
		echo '>';
	endif;
	echo '<img';
	echo ' src="'.$file->thumb($thumbOptions)->url().'"';
	echo ' srcset="'.$srcset.'"';
	echo ' sizes="'.$sizes.'"';
	echo ' alt="'.$alt.'"';
	e(!empty($title), ' title="'.$title.'"');
	e(!empty($describedbyId), ' aria-describedby="'.$describedbyId.'"');
	e(!$isInformative, ' role="presentation"');
	e($crop, ' style="object-position:'.$focus.'"');
	echo ' loading="lazy">';
	e($zoom && $zoomLook['display'] !== 'hidden', '<span class="zoom-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>');
	if ($zoom):
		echo '</a>';
	endif;
	echo '</div>';
	e(!empty($describedby), '<p id="'.$describedbyId.'" hidden>'.$describedby.'</p>');
	// (the caller may leave it to the lightbox, e.g. the gallery)
	// (only built when there is one: an image without a caption has none)
	if (empty($noCaption) && $file->imageCaption()->isNotEmpty()):
		echo '<figcaption data-field="caption">' . esc((string) $file->imageCaption()->value()) . '</figcaption>';
	endif;
	echo '</figure>';
	echo '</div>';

	// Load GLightbox once per page (only when zoom is used)
	if ($zoom):
		static $lightboxLoaded = false;
		if (!$lightboxLoaded):
			// (the own large view of site.min.js – 07_lightbox.js; a site
			// built before it: GLightbox as before)
			echo '<script defer>document.addEventListener("DOMContentLoaded",function(){if(!window.pwLightbox&&window.GLightbox)GLightbox({selector:".glightbox",touchNavigation:false,loop:false,draggable:false,closeOnOutsideClick:true,zoomable:false,openEffect:"fade",closeEffect:"fade"})});</script>';
			$lightboxLoaded = true;
		endif;
	endif;
endif;
