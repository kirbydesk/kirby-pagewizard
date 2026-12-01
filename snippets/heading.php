<?php

	// Heading
	$headingRaw = $content->heading()->value();
	$heading = ($headingRaw === null || $headingRaw === '') ? [] : (json_decode($headingRaw, true) ?? []);

	if (!empty($heading['text'])):
		$tb        = ($heading['textbackground'] ?? null) === 'enabled';
		// the marking's effect with the picture below (hero): normal = as before
		$blend     = $tb && in_array($heading['blend'] ?? null, pwConfig::BLENDS, true) && $heading['blend'] !== 'normal' ? $heading['blend'] : null;
		$multiline = ($heading['multiline'] ?? null) === 'enabled';
		$flourish  = ($heading['flourish'] ?? null) === 'enabled';
		echo '<'.$heading['level'].' data-field="heading" data-heading-size="'.($heading['size'] ?? null).'" data-align="'.($heading['align'] ?? null).'">';
		ob_start();
		if ($multiline) {
			// Split on newlines, render each line in its own <span> so that
			// textbackground (if enabled) produces one clean box per line
			// without box-decoration-break inconsistencies across renderers.
			$lines = preg_split('/\r\n|\r|\n/', $heading['text']);
			$out = [];
			foreach ($lines as $line) {
				if ($line === '') continue;
				$out[] = $tb
					? '<span data-textbackground>' . $line . '</span>'
					: '<span>' . $line . '</span>';
			}
			echo implode('<br>', $out);
		} else {
			if ($tb) echo '<span data-textbackground>';
			echo $heading['text'];
			if ($tb) echo '</span>';
		}
		$inner = ob_get_clean();
		// with an effect: the marking twice, stacked – below the bars alone,
		// blended with the picture (their text invisible and not read out),
		// above the text alone, so the text keeps its own colour
		echo $blend
			? '<span data-marked-stack data-blend="' . $blend . '"><span data-marked-bars aria-hidden="true">' . $inner . '</span><span data-marked-text>' . $inner . '</span></span>'
			: $inner;
		echo '</'.$heading['level'].'>'."\n";
		if ($flourish) {
			echo '<div data-flourish data-align="'.($heading['align'] ?? null).'"></div>'."\n";
		}
		// the breadcrumb after the heading (Project Wizard › Elements › Breadcrumbs)
		echo pwBreadcrumb::forHeading($content, $heading['align'] ?? null);
	endif;