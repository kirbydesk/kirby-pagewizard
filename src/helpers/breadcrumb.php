<?php

/**
 * The breadcrumb (Project Wizard › Elements › Breadcrumbs): the path from the
 * home page to the current page, switched on for the whole site.
 *
 * Its place: at the top of the page's first block – the second when the page
 * starts with a hero – before or after that block's heading. Never on the
 * home page, nor on a page that hides it (Properties › "Hide breadcrumb").
 */
class pwBreadcrumb
{
	/** blocks it never goes into: it moves on to the next one */
	private const SKIP = ['pwhero', 'pwdivider'];

	/** the block settings seen by sectionOpen(), by block id */
	private static array $blockSettings = [];

	/** whether it was output on this page already */
	private static array $done = [];

	/**
	 * The settings of Project Wizard › Elements › Breadcrumbs (the project's
	 * own values over the plugin's defaults).
	 */
	public static function settings(): array
	{
		static $cached = null;
		if ($cached !== null) return $cached;

		$defaults  = pwConfig::readJson(pwConfig::pluginDir() . '/config/elements.json')['breadcrumb']['vars'] ?? [];
		$overrides = pwConfig::projectOverride('elements')['global'] ?? [];
		$choice = function (string $name, array $allowed) use ($defaults, $overrides) {
			$value = $overrides[$name] ?? $defaults[$name]['value'] ?? $allowed[0];
			return in_array($value, $allowed, true) ? $value : $allowed[0];
		};

		return $cached = [
			'show'      => $choice('breadcrumb-show', ['off', 'on']) === 'on',
			'position'  => $choice('breadcrumb-position', ['before', 'after']),
			'separator' => $choice('breadcrumb-separator', ['slash', 'chevron', 'arrow']),
			'home'      => $choice('breadcrumb-home', ['text', 'icon']),
			'current'   => $choice('breadcrumb-current', ['on', 'off']) === 'on',
		];
	}

	/**
	 * Whether the page shows a breadcrumb at all.
	 */
	public static function shown($page): bool
	{
		if (!$page || !self::settings()['show']) return false;
		if ($page->isHomePage() || $page->isErrorPage()) return false;
		return !$page->content()->get('breadcrumbhidden')->toBool();
	}

	/**
	 * The id of the block it goes into (null: none – then, if the page has no
	 * blocks at all, the template puts it at the top of the content).
	 */
	public static function targetId($page): ?string
	{
		static $cache = [];
		$key = $page->id();
		if (array_key_exists($key, $cache)) return $cache[$key];

		$target = null;
		if ($page->content()->has('blocks')) {
			foreach ($page->blocks()->toBlocks() as $block) {
				if (in_array($block->type(), self::SKIP, true)) continue;
				$target = $block->id();
				break;
			}
		}
		return $cache[$key] = $target;
	}

	/**
	 * Remember a block's settings (sectionOpen): whether it shows a heading.
	 */
	public static function remember($block, array $settings): void
	{
		self::$blockSettings[$block->id()] = $settings;
	}

	/**
	 * The breadcrumb at the top of a block's grid (gridOpen) – when the block
	 * is its place and it does not wait for the heading.
	 */
	public static function forGridOpen($block): string
	{
		if (!self::isTarget($block)) return '';
		if (self::settings()['position'] === 'after' && self::hasHeading($block)) return '';
		return self::render($block->parent(), 'before');
	}

	/**
	 * The breadcrumb after the heading (heading snippet) – when it goes there.
	 */
	public static function forHeading($content, ?string $align): string
	{
		if (!($content instanceof \Kirby\Cms\Block) || !self::isTarget($content)) return '';
		if (self::settings()['position'] !== 'after') return '';
		return self::render($content->parent(), 'after', $align);
	}

	/**
	 * The breadcrumb of a page without blocks (template).
	 */
	public static function forPage($page): string
	{
		if (!self::shown($page) || self::targetId($page) !== null) return '';
		return self::render($page, 'before');
	}

	private static function isTarget($block): bool
	{
		$page = $block->parent();
		if (!($page instanceof \Kirby\Cms\Page) || !self::shown($page)) return false;
		if (isset(self::$done[$page->id()])) return false;
		return self::targetId($page) === $block->id();
	}

	private static function hasHeading($block): bool
	{
		$settings = self::$blockSettings[$block->id()] ?? [];
		if (empty($settings['heading'])) return false;
		$raw = $block->content()->get('heading')->value();
		$heading = ($raw === null || $raw === '') ? [] : (json_decode($raw, true) ?? []);
		return !empty($heading['text']);
	}

	/**
	 * The markup: an ordered list in a nav, the current page (when shown) as
	 * text with aria-current, and the path as structured data for search
	 * engines (BreadcrumbList).
	 */
	public static function render($page, string $position, ?string $align = null): string
	{
		self::$done[$page->id()] = true;
		$settings = self::settings();
		$site     = $page->site();
		$home     = $site->homePage();

		// the path: home page, the parents (outermost first), the page
		$trail = [];
		if ($home) $trail[] = $home;
		foreach ($page->parents()->flip() as $parent) {
			if ($home && $parent->is($home)) continue;
			$trail[] = $parent;
		}
		$trail[] = $page;

		$items = [];
		$last  = count($trail) - 1;
		foreach ($trail as $i => $p) {
			$isCurrent = $i === $last;
			if ($isCurrent && !$settings['current']) continue;
			$items[] = ['page' => $p, 'current' => $isCurrent, 'home' => $i === 0 && $home && $p->is($home)];
		}

		// "before": always on the left of the grid; "after": as the heading
		$align = $position === 'after' && in_array($align, ['center', 'right'], true) ? $align : 'left';

		$out  = '<nav data-field="breadcrumb" aria-label="' . esc(t('pw.breadcrumb.label', 'Breadcrumb'), 'attr') . '"';
		$out .= ' data-position="' . $position . '" data-separator="' . $settings['separator'] . '" data-align="' . $align . '">';
		$out .= '<ol>';
		$count = count($items);
		foreach ($items as $n => $item) {
			$p = $item['page'];
			// on phones only the first and the last two stay (the rest: "…")
			$middle = $count > 3 && $n > 0 && $n < $count - 2;
			if ($middle && $n === 1) {
				$out .= '<li data-ellipsis aria-hidden="true"><span>…</span></li>';
			}
			$out .= '<li' . ($middle ? ' data-middle' : '') . '>';
			$title = esc((string) $p->title()->value());
			if ($item['current']) {
				$out .= '<span aria-current="page">' . $title . '</span>';
			} elseif ($item['home'] && $settings['home'] === 'icon') {
				$out .= '<a href="' . $p->url() . '" aria-label="' . esc($p->title()->value(), 'attr') . '" data-home-icon>' . self::homeIcon() . '</a>';
			} else {
				$out .= '<a href="' . $p->url() . '">' . $title . '</a>';
			}
			$out .= '</li>';
		}
		$out .= '</ol></nav>' . "\n";

		// structured data: the whole path, the current page included
		$list = [];
		foreach ($trail as $i => $p) {
			$list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $p->title()->value(), 'item' => $p->url()];
		}
		$out .= '<script type="application/ld+json">' . json_encode([
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $list,
		], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";

		return $out;
	}

	private static function homeIcon(): string
	{
		return '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>';
	}
}
