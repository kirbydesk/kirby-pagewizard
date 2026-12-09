<?php return [

	/* -------------- Soft hyphens, Permalinks, Reload on Save --------------*/
	'page.render:after' => function (string $contentType, string $html): string {
		if ($contentType !== 'html') return $html;

		// vars.css: a project's own header.php (from the _header.php stub) may
		// not include it yet – then before the first stylesheet in the head
		if (!str_contains($html, 'data-pagewizard-vars') && str_contains($html, '</head>')) {
			$link = '<link rel="stylesheet" href="' . pwConfig::varsUrl() . '" data-pagewizard-vars />';
			$html = preg_match('~<link\b[^>]*rel=["\']stylesheet["\'][^>]*>~i', $html, $match, PREG_OFFSET_CAPTURE)
				&& $match[0][1] < strpos($html, '</head>')
				? substr_replace($html, $link, $match[0][1], 0)
				: str_replace('</head>', $link . '</head>', $html);
		}

		// soft hyphens: "[-]" in any text (and an "&shy;" a text field masked)
		// becomes a place to break a long word – invisible unless the word is
		// broken there; in the head, scripts (e.g. the FAQ's structured data)
		// and styles it is only removed
		if (str_contains($html, '[-]') || str_contains($html, '&amp;shy;')) {
			$parts = preg_split('~(<head\b.*?</head>|<script\b.*?</script>|<style\b.*?</style>|<textarea\b.*?</textarea>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
			foreach ($parts as $i => $part) {
				$parts[$i] = $i % 2 === 1
					? str_replace('[-]', '', $part)
					: str_replace(['[-]', '&amp;shy;'], '&shy;', $part);
			}
			$html = implode('', $parts);
		}

		// permalinks (writer links to files and pages: "/@/file/…"): the real
		// address – Kirby resolves "/@/…" only from its UUID cache, which is
		// empty on a new server (e.g. Production after going live), so the
		// link would end in an error page. Looked up in the content, like
		// Kirby's permalinksToUrls(); unknown ones stay as they are
		if (str_contains($html, '/@/')) {
			$urls = [];
			$html = preg_replace_callback('~\b(href|src)=(["\'])/@/(page|file)/([a-z0-9]+)\2~i', function (array $m) use (&$urls): string {
				$uuid = $m[3] . '://' . $m[4];
				$urls[$uuid] ??= (function () use ($uuid) {
					try {
						// Kirby 6: Uuid::from() for a string – Kirby 5: Uuid::for()
						$found = method_exists(\Kirby\Uuid\Uuid::class, 'from') ? \Kirby\Uuid\Uuid::from($uuid) : \Kirby\Uuid\Uuid::for($uuid);
						return $found?->model()?->url();
					} catch (\Throwable) {
						return null;
					}
				})();
				return $urls[$uuid] !== null ? $m[1] . '=' . $m[2] . htmlspecialchars($urls[$uuid], ENT_QUOTES) . $m[2] : $m[0];
			}, $html);
		}

		if (option('kirbydesk.pagewizard.reloadOnSave') !== true) return $html;

		$siteUrl = kirby()->url();
		$script = <<<SCRIPT
<script data-reload-on-save>
(function(){if(!("BroadcastChannel" in window))return;var bc=new BroadcastChannel("{$siteUrl}");bc.onmessage=function(e){if(e.data==="content/saved")window.location.reload()};})();
</script>
SCRIPT;

		return str_replace('</head>', $script . '</head>', $html);
	},

	/* -------------- Hooks --------------*/
	'site.update:after' => function ($newSite, $oldSite) {
		static $running = false;
		if ($running) return;

		$raw = $newSite->content()->sharedblocks()->value();
		if (empty($raw)) return;

		$blocks   = json_decode($raw, true);
		$modified = false;

		foreach ($blocks as &$block) {
			$name = trim($block['content']['sharedname'] ?? '');
			if (empty($name)) {
				$type  = $block['type'] ?? 'block';
				$block['content']['sharedname'] = date('Y-m-d H:i:s');
				$modified = true;
			}
		}

		if ($modified) {
			$running = true;
			$newSite->update(['sharedblocks' => json_encode($blocks)]);
			$running = false;
		}
	},

	'file.create:after' => function ($file) {
		if ($file->type() === 'image' && !$file->content()->get('imageRatio')->isNotEmpty()) {
			$width  = $file->width();
			$height = $file->height();

			if (!$width || !$height) return;

			$actual = $width / $height;

			$ratios = [
				'1/1'  => 1 / 1,
				'16/9' => 16 / 9,
				'10/8' => 10 / 8,
				'21/9' => 21 / 9,
				'7/5'  => 7 / 5,
				'4/3'  => 4 / 3,
				'5/3'  => 5 / 3,
				'3/2'  => 3 / 2,
				'3/1'  => 3 / 1,
			];

			$closest = null;
			$minDiff = PHP_FLOAT_MAX;

			foreach ($ratios as $key => $value) {
				$diff = abs($actual - $value);
				if ($diff < $minDiff) {
					$minDiff = $diff;
					$closest = $key;
				}
			}

			$tolerance = $actual * 0.02;
			$result = ($minDiff <= $tolerance) ? $closest : 'auto';

			$file->update(['imageRatio' => $result]);
		}
	}
];