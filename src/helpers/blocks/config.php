<?php

class pwConfig
{
	private static array $configPaths = [];

	/** page types of other plugins (pageType()), by template */
	private static array $pageTypes = [];

	/** blocks of other plugins in the group "Dynamic" (dynamicBlock()) */
	private static array $dynamicBlocks = [];

	/**
	 * A block of another plugin that shows content of its own (e.g.
	 * kirby-newsroom's posts): offered in the group "Dynamic", not with the
	 * Pagewizard's blocks
	 */
	public static function dynamicBlock(string $type): void
	{
		self::$dynamicBlocks[$type] = true;
	}

	public static function dynamicBlocks(): array
	{
		return array_keys(self::$dynamicBlocks);
	}

	/**
	 * A page type of another plugin (e.g. kirby-newsroom's blog): where it
	 * may be created – "site" (Website), "category" (in a category) – and
	 * whether its children show in the menu and whether it may be created
	 * now ("available": a function, false e.g. when there may be only one).
	 * ['parents' => ['site', 'category'], 'menuChildren' => false, 'available' => fn () => true]
	 */
	public static function pageType(string $template, array $options = []): void
	{
		self::$pageTypes[$template] = $options + ['parents' => ['site', 'category'], 'menuChildren' => true, 'available' => null];
	}

	/**
	 * the page types under a parent ("site", "category", "subcategory"): all
	 * of them (to list the pages), or only those that may be created now
	 */
	public static function pageTypesFor(string $parent, bool $creatable = false): array
	{
		return array_keys(array_filter(self::$pageTypes, fn ($type) => in_array($parent, $type['parents'], true)
			&& (!$creatable || !is_callable($type['available']) || ($type['available'])() !== false)));
	}

	/** a page's children in the menu: its listed ones, unless its type keeps them out */
	public static function menuChildren(\Kirby\Cms\Page $page): \Kirby\Cms\Pages
	{
		$type = self::$pageTypes[$page->intendedTemplate()->name()] ?? null;
		return $type && $type['menuChildren'] === false ? new \Kirby\Cms\Pages([]) : $page->children()->listed();
	}
	private static ?array $projectConfig = null;
	/** @deprecated — font generation now checks $imports directly */
	private static bool $fontsGenerated = false;

	/* ============================================================
	   I/O helpers — the single place other classes (e.g. ProjectConfig)
	   should go through when reading pagewizard-owned config files.
	   ============================================================ */

	/**
	 * Read + json_decode a file, returning the decoded array or a
	 * caller-provided default when the file is missing or invalid JSON.
	 */
	public static function readJson(string $path, array $default = []): array
	{
		if (!file_exists($path)) return $default;
		$decoded = json_decode(file_get_contents($path), true);
		return is_array($decoded) ? $decoded : $default;
	}

	/**
	 * Read a JSON file from the kirby-pagewizard plugin's /config directory.
	 * Example: pluginConfig('navigation') → <plugin>/config/navigation.json
	 */
	public static function pluginConfig(string $name, array $default = []): array
	{
		return self::readJson(self::pluginDir() . '/config/' . $name . '.json', $default);
	}

	/**
	 * Read a JSON file from the project's projectwizard override directory.
	 * Example: projectOverride('navigation') → content/.projectwizard/navigation.json
	 */
	/**
	 * Theme variants switched on in the Project Wizard (settings), "default"
	 * always included. Without a setting: variant and variant2 (variant3 off).
	 */
	public static function activeVariants(): array
	{
		$variants = self::projectOverride('blocks')['variants'] ?? ['variant', 'variant2'];
		return ['default', ...array_values(array_intersect(['variant', 'variant2', 'variant3'], $variants))];
	}

	/**
	 * Blocks are square: all four global corner radii ("global-", Project
	 * Wizard › Blocks › Shape) are 0. Their corner toggles then have no effect.
	 */
	public static function blocksSquare(): bool
	{
		static $cached = null;
		if ($cached !== null) return $cached;

		$radii = self::projectOverride('global')['global']['global-'] ?? null;
		if (!is_array($radii)) {
			foreach (self::pluginConfig('global') as $group) {
				if (isset($group['vars']['global-']['value'])) {
					$radii = $group['vars']['global-']['value'];
					break;
				}
			}
		}
		if (!is_array($radii) || $radii === []) return $cached = false;
		foreach ($radii as $radius) {
			if ((float)$radius !== 0.0) return $cached = false;
		}
		return $cached = true;
	}

	/**
	 * Exceptions (Project Wizard → Project › Exceptions): a JSON by block
	 * type in the shape of the block's settings.json (and under "editor" its
	 * editor.json), laid over the plugin's files as the last layer. Objects
	 * merge key by key, lists (options, nodes …) replace. Lives in
	 * content/.projectwizard/patches.json.
	 */
	public static function patches(): array
	{
		static $cached = null;
		if ($cached !== null) return $cached;
		return $cached = self::readJson(self::projectDir() . '/patches.json');
	}

	public static function mergePatch(array $base, array $patch): array
	{
		foreach ($patch as $key => $value) {
			$both = is_array($value) && !array_is_list($value) && isset($base[$key]) && is_array($base[$key]) && !array_is_list($base[$key]);
			$base[$key] = $both ? self::mergePatch($base[$key], $value) : $value;
		}
		return $base;
	}

	/**
	 * The project's wizard settings without what the block's exceptions set:
	 * the exceptions come last, so a value they set is never replaced.
	 * Objects are compared key by key; where the exception sets a value or a
	 * list, the setting's entry is dropped.
	 */
	public static function withoutPatched(array $own, array $patch): array
	{
		foreach ($patch as $key => $value) {
			if (!array_key_exists($key, $own)) continue;
			$both = is_array($value) && !array_is_list($value) && is_array($own[$key]) && !array_is_list($own[$key]);
			if ($both) {
				$own[$key] = self::withoutPatched($own[$key], $value);
				// (nothing left: gone, so no empty object replaces the value)
				if ($own[$key] === []) unset($own[$key]);
			} else {
				unset($own[$key]);
			}
		}
		return $own;
	}

	/**
	 * The same for a block's values (pw<block>.json): a var whose value an
	 * exception sets (values › group › vars › name › value), a colour per
	 * variant (values › group › colors › name › variant).
	 */
	private static function withoutPatchedValues(array $own, $patch): array
	{
		if (!is_array($patch)) return $own;
		foreach ($patch as $group) {
			if (!is_array($group)) continue;
			foreach ((array)($group['vars'] ?? []) as $name => $var) {
				if (is_array($var) && array_key_exists('value', $var)) unset($own[$name]);
			}
			foreach ((array)($group['colors'] ?? []) as $name => $variants) {
				if (!is_array($variants)) continue;
				foreach (array_keys($variants) as $variant) {
					if (is_array($own[$variant] ?? null)) unset($own[$variant][$name]);
				}
			}
		}
		return $own;
	}

	/**
	 * A start value among the field's options – else (options narrowed by an
	 * exception, an older start value) the first option. Options are values
	 * or objects with a "value"; true/false and empty values stay as they are.
	 */
	public static function validStart($value, $options, $empty = null)
	{
		if (!is_array($options) || $options === [] || !array_is_list($options)) return $value;
		if ($value === null || is_bool($value) || is_array($value)) return $value;
		// (the value a field allows for "nothing chosen", e.g. an icon: none)
		if ($empty !== null && (string) $value === (string) $empty) return $value;
		$values = array_map(fn($o) => is_array($o) ? ($o['value'] ?? null) : $o, $options);
		foreach ($values as $v) {
			if ((string) $v === (string) $value) return $value;
		}
		return $values[0] ?? $value;
	}

	/**
	 * A block's settings.json or editor.json ($file 'settings' / 'editor')
	 * with the project's exceptions laid over it.
	 */
	public static function blockJson(string $configDir, string $file, ?string $blockType = null): array
	{
		$data = self::readJson($configDir . '/' . $file . '.json');
		// (the block type from the caller, where the block is not registered
		// yet – e.g. the projectwizard's panel area, loaded before the blocks)
		$blockType ??= array_search($configDir, self::$configPaths, true);
		$patch = $blockType !== false ? (self::patches()[$blockType] ?? []) : [];
		if (!is_array($patch)) return $data;
		if ($file === 'editor') {
			$patch = is_array($patch['editor'] ?? null) ? $patch['editor'] : [];
		} else {
			unset($patch['editor']);
		}
		return $patch ? self::mergePatch($data, $patch) : $data;
	}

	public static function projectOverride(string $name, array $default = []): array
	{
		return self::readJson(self::projectDir() . '/' . $name . '.json', $default);
	}

	/**
	 * Path to the kirby-pagewizard plugin directory. Cached to avoid
	 * repeated Kirby::plugin() lookups within a request.
	 */
	public static function pluginDir(): string
	{
		static $cached = null;
		if ($cached !== null) return $cached;
		return $cached = kirby()->plugin('kirbydesk/kirby-pagewizard')->root();
	}

	/**
	 * Path to the project's projectwizard override directory. Panel-edited
	 * JSON configs (blocks, overrides, global, navigation, footer,
	 * elements, fontsizes, fonts, per-block values) live here.
	 *
	 * Location: content/.projectwizard/ — deliberately inside the content
	 * folder so panel edits (design, colors, block visibility etc. that
	 * the editor makes) travel with the content deploy, not the code deploy.
	 */
	public static function projectDir(): string
	{
		return kirby()->root('content') . '/.projectwizard';
	}

	/**
	 * Read projectwizard config directly from JSON files.
	 * Replaces the old option('kirbydesk.pagewizard') approach.
	 */
	public static function projectConfig(?string $key = null)
	{
		if (self::$projectConfig === null) {
			self::$projectConfig = [
				'blocks'       => self::projectOverride('blocks')['blocks'] ?? [],
				'kirbyblocks'  => self::projectOverride('overrides'),
			];
		}

		if ($key === null) return self::$projectConfig;

		// Support dot notation: 'kirbyblocks.pwhero'
		$parts = explode('.', $key);
		$val = self::$projectConfig;
		foreach ($parts as $part) {
			if (!is_array($val) || !array_key_exists($part, $val)) return [];
			$val = $val[$part];
		}
		return $val;
	}

	/**
	 * Flatten navigation.json into a simple key→value array, merged with projectwizard overrides.
	 * Used by snippets (header.php, logo.php) to read nav config values.
	 */
	public static function navConfig(): array
	{
		static $cache = null;
		if ($cache !== null) return $cache;

		$nav       = self::pluginConfig('navigation');
		$overrides = self::projectOverride('navigation')['global'] ?? [];

		$flat = [];
		foreach ($nav as $group) {
			if (!is_array($group) || !isset($group['vars'])) continue;
			foreach ($group['vars'] as $varName => $def) {
				if (($def['type'] ?? null) === 'label') continue;
				// Color-group: extract sub-fields
				if (in_array($def['type'] ?? null, ['color-pair', 'color-group']) && isset($def['fields'])) {
					foreach ($def['fields'] as $fieldName => $fieldDef) {
						$flat[$fieldName] = $overrides[$fieldName] ?? $fieldDef['value'] ?? '';
					}
					continue;
				}
				// Responsive (default/lg/xl): use default breakpoint
				if (is_array($def) && isset($def['default']) && isset($def['lg']) && !isset($def['variant'])) {
					$flat[$varName] = $overrides['default'][$varName] ?? $def['default'];
					continue;
				}
				$defaultVal = is_array($def) ? ($def['value'] ?? '') : $def;
				$flat[$varName] = $overrides[$varName] ?? $defaultVal;
			}
		}

		$cache = $flat;
		return $flat;
	}

	/**
	 * Flatten footer.json into a simple key→value array, merged with projectwizard overrides.
	 * Mirrors navConfig() for the footer config so snippets can read footer-* values directly.
	 */
	public static function footerConfig(): array
	{
		static $cache = null;
		if ($cache !== null) return $cache;

		$footer    = self::pluginConfig('footer');
		$overrides = self::projectOverride('footer')['global'] ?? [];

		$flat = [];
		foreach ($footer as $group) {
			if (!is_array($group) || !isset($group['vars'])) continue;
			foreach ($group['vars'] as $varName => $def) {
				$defaultVal = is_array($def) ? ($def['value'] ?? '') : $def;
				$flat[$varName] = $overrides[$varName] ?? $defaultVal;
			}
		}

		$cache = $flat;
		return $flat;
	}

	/**
	 * Register a block type's config directory (call from plugin index.php).
	 */
	public static function register(string $blockType, string $configDir): void
	{
		self::$configPaths[$blockType] = $configDir;
	}

	/**
	 * Return all registered block types as [blockType => configDir].
	 * Lets the projectwizard discover blocks regardless of their plugin
	 * folder name (kirbyblock-*, site-*, custom-*, …).
	 */
	public static function registered(): array
	{
		return self::$configPaths;
	}

	/**
	 * Load per-block CSS-variable definitions ('values' section in settings.json)
	 * plus any user-edited overrides from content/.projectwizard/<blockType>.json.
	 *
	 * Returns ['defaults' => [...], 'overrides' => [...]] where defaults follows
	 * the same shape as global.json (groups → vars), and overrides is a flat
	 * map { varName: value, … }.
	 */
	public static function loadValues(string $blockType): array
	{
		$configDir = self::$configPaths[$blockType] ?? null;
		if ($configDir === null) return ['defaults' => [], 'overrides' => []];

		$defaults = [];
		$defaults  = self::blockJson($configDir, 'settings')['values'] ?? [];
		$overrides = self::withoutPatchedValues(
			self::projectOverride($blockType),
			self::patches()[$blockType]['values'] ?? null
		);

		return ['defaults' => $defaults, 'overrides' => $overrides];
	}

	/**
	 * Load settings and defaults from settings.json, merged with config.php overrides.
	 * Defaults are extracted from the object format in settings.json (no separate defaults.json).
	 */
	public static function load(string $blockType): array
	{
		$configDir = self::$configPaths[$blockType] ?? null;

		if ($configDir === null) {
			return ['content' => [], 'tabs' => [], 'defaults' => [], 'fields' => [], 'editor' => [], 'layout' => [], 'style' => [], 'effects' => [], 'settings' => [], 'field-options' => []];
		}

		/* -------------- Block Settings (merged source for toggles + defaults) --------------*/
		$settingsRaw = self::blockJson($configDir, 'settings');

		$tabSettings = $settingsRaw['tabs'] ?? [];

		$fieldsRaw   = $settingsRaw['fields'] ?? [];
		$rawContent  = $fieldsRaw['content']  ?? [];
		$layoutVis   = $fieldsRaw['layout']   ?? [];
		$styleVis    = $fieldsRaw['style']    ?? [];
		$gridVis     = $fieldsRaw['grid']     ?? [];
		$effectsVis  = $fieldsRaw['effects']  ?? [];
		$settingsVis = $fieldsRaw['settings'] ?? [];

		[$settings, $fieldOptions] = self::parseContentSettings($rawContent);
		$fields = self::extractContentDefaults($rawContent);

		$defaults = array_merge(
			self::extractCategoryDefaults($layoutVis),
			self::extractCategoryDefaults($styleVis),
			self::extractCategoryDefaults($gridVis),
			self::extractCategoryDefaults($settingsVis),
			self::extractCategoryDefaults($effectsVis)
		);

		/* -------------- Optional defaults block (pre-projectwizard style) ---------*/
		// Plugins that use the older content/layout/style/grid/settings/effects
		// defaults shape can carry it under settings.json's top-level "defaults" key.
		$legacyDefaults = $settingsRaw['defaults'] ?? null;
		if (is_array($legacyDefaults)) {
			// Content section: { heading: { align: "left", level: "h2" } } → fields[align-heading], fields[level-heading]
			foreach ($legacyDefaults['content'] ?? [] as $fieldKey => $props) {
				if (!is_array($props)) {
					$fields[$fieldKey] = $fields[$fieldKey] ?? $props;
					continue;
				}
				foreach ($props as $prop => $val) {
					$flatProp = ($prop === 'sizes') ? 'size' : $prop;
					$key = $flatProp . '-' . $fieldKey;
					if (!array_key_exists($key, $fields)) {
						$fields[$key] = $val;
					}
				}
			}

			// Categories: { layout: { padding-top: true } } → defaults[padding-top]
			foreach (['layout', 'style', 'grid', 'settings', 'effects'] as $cat) {
				foreach ($legacyDefaults[$cat] ?? [] as $key => $val) {
					if (!array_key_exists($key, $defaults)) {
						$defaults[$key] = $val;
					}
				}
			}
		}

		/* -------------- Editor config --------------*/
		$editor = self::blockJson($configDir, 'editor');

		/* -------------- Config overrides from config.php --------------*/
		$raw = self::projectConfig("kirbyblocks.{$blockType}");
		$cfg = is_array($raw) ? $raw : [];

		// Overrides live under $cfg['settings'] — one wrapped format only.
		$cfgVis = (!empty($cfg['settings']) && is_array($cfg['settings'])) ? $cfg['settings'] : [];
		// (without what the block's exceptions set: they come last)
		$patch = self::patches()[$blockType] ?? null;
		if (is_array($patch)) {
			unset($patch['editor']);
			$cfgVis = self::withoutPatched($cfgVis, $patch);
		}

		// fields: nested { content: {}, layout: {}, style: {}, settings: {} }
		// The project (Project Wizard) sets start values ("default"); the
		// options offered to the editors always stay the plugin's.
		if (!empty($cfgVis['fields']) && is_array($cfgVis['fields'])) {
			if (!empty($cfgVis['fields']['content'])) {
				$fields = array_merge($fields, self::extractContentDefaults($cfgVis['fields']['content']));
			}
			// Per-field shallow merge: overrides carry the changed start value
			// ({ default: 'foo' }); the plugin's options/type/labels/SVGs survive
			// (restricted options of older projects are ignored).
			$mergeFields = function (array $base, array $overrides): array {
				foreach ($overrides as $fieldKey => $override) {
					if (is_array($override)) unset($override['options']);
					if (isset($base[$fieldKey]) && is_array($base[$fieldKey]) && is_array($override)) {
						$base[$fieldKey] = array_merge($base[$fieldKey], $override);
					} else {
						$base[$fieldKey] = $override;
					}
				}
				return $base;
			};
			if (!empty($cfgVis['fields']['layout']))   $layoutVis   = $mergeFields($layoutVis,   $cfgVis['fields']['layout']);
			if (!empty($cfgVis['fields']['style']))    $styleVis    = $mergeFields($styleVis,    $cfgVis['fields']['style']);
			if (!empty($cfgVis['fields']['grid']))     $gridVis     = $mergeFields($gridVis,     $cfgVis['fields']['grid']);
			if (!empty($cfgVis['fields']['effects']))  $effectsVis  = $mergeFields($effectsVis,  $cfgVis['fields']['effects']);
			if (!empty($cfgVis['fields']['settings'])) $settingsVis = $mergeFields($settingsVis, $cfgVis['fields']['settings']);

			// Re-extract category defaults so per-field default overrides
			// (e.g. settings.fields.layout.padding-top.default = 'small')
			// actually replace the plugin defaults populated earlier.
			$defaults = array_merge(
				$defaults,
				self::extractCategoryDefaults($layoutVis),
				self::extractCategoryDefaults($styleVis),
				self::extractCategoryDefaults($gridVis),
				self::extractCategoryDefaults($settingsVis),
				self::extractCategoryDefaults($effectsVis)
			);
		}
		// defaults overrides — nested by category (content/layout/style/grid/settings/effects)
		if (!empty($cfgVis['defaults']) && is_array($cfgVis['defaults'])) {
			$flatOverrides = array_merge(
				$cfgVis['defaults']['layout']   ?? [],
				$cfgVis['defaults']['style']    ?? [],
				$cfgVis['defaults']['grid']     ?? [],
				$cfgVis['defaults']['settings'] ?? [],
				$cfgVis['defaults']['effects']  ?? []
			);
			$defaults = array_merge($defaults, $flatOverrides);
			if (!empty($cfgVis['defaults']['content'])) {
				$fields = array_merge($fields, self::flattenContentDefaults($cfgVis['defaults']['content']));
			}
		}
		// (the editor's formatting and lists are always the plugin's editor.json)

		// start values always among the options (see validStart)
		foreach ($rawContent as $fieldKey => $fieldValue) {
			if (!is_array($fieldValue) || array_is_list($fieldValue)) continue;
			foreach ($fieldValue as $prop => $propValue) {
				if (!is_array($propValue) || !isset($propValue['options'])) continue;
				$key = (($prop === 'sizes') ? 'size' : $prop) . '-' . $fieldKey;
				if (array_key_exists($key, $fields)) $fields[$key] = self::validStart($fields[$key], $propValue['options']);
			}
		}
		foreach ([$layoutVis, $styleVis, $gridVis, $settingsVis, $effectsVis] as $category) {
			foreach ($category as $key => $field) {
				if (is_array($field) && isset($field['options']) && array_key_exists($key, $defaults)) {
					$defaults[$key] = self::validStart($defaults[$key], $field['options'], $field['empty'] ?? null);
				}
			}
		}

		return [
			'content'      => $settings,
			'tabs'         => $tabSettings,
			'defaults'     => $defaults,
			'fields'       => $fields,
			'editor'       => $editor,
			'layout'       => $layoutVis,
			'style'        => $styleVis,
			'effects'      => $effectsVis,
			'settings'     => $settingsVis,
			'field-options' => $fieldOptions,
			// fields hidden from the editors (setting keys: tagline, padding-top,
			// grid-size-sm …); they keep their start values
			// (never the fields a block needs: "locked" in its settings.json,
			// also a field's setting such as media-type → media.type)
			'hidden'       => array_values(array_filter(
				(array)($cfgVis['hidden'] ?? []),
				function ($key) use ($rawContent) {
					if (!is_string($key) || !empty($rawContent[$key]['locked'])) return false;
					foreach ($rawContent as $field => $props) {
						if (!is_array($props) || !str_starts_with($key, $field . '-')) continue;
						$prop = substr($key, strlen($field) + 1);
						if (!empty($props[$prop]['locked'])) return false;
					}
					return true;
				}
			)),
		];
	}

	/**
	 * Extract default values from content field objects in settings.json.
	 * Nested: { "heading": { "align": { "options": [...], "default": "left" } } } → { "align-heading": "left" }
	 * Simple: { "item-radius-top-left": { "default": false } } → { "item-radius-top-left": false }
	 * Maps "sizes" → "size" for backward compatibility.
	 */
	private static function extractContentDefaults(array $rawContent): array
	{
		$fields = [];
		foreach ($rawContent as $fieldKey => $fieldValue) {
			if (!is_array($fieldValue) || array_is_list($fieldValue)) continue;

			// Check if field has nested property objects
			$hasNestedProps = false;
			foreach ($fieldValue as $propValue) {
				if (is_array($propValue) && (isset($propValue['default']) || isset($propValue['options']))) {
					$hasNestedProps = true;
					break;
				}
			}

			if ($hasNestedProps) {
				// Nested: extract default from each property
				foreach ($fieldValue as $prop => $propValue) {
					if (is_array($propValue) && isset($propValue['default'])) {
						$flatProp = ($prop === 'sizes') ? 'size' : $prop;
						$fields["{$flatProp}-{$fieldKey}"] = $propValue['default'];
					}
				}
			} elseif (isset($fieldValue['default'])) {
				// Simple field with just a default value
				$fields[$fieldKey] = $fieldValue['default'];
			}
		}
		return $fields;
	}

	/**
	 * Extract default values from category field definitions (layout, style, grid, settings, effects).
	 * { "padding-top": { "default": "large" }, "theme": { "options": [...], "default": "default" } }
	 * → { "padding-top": "large", "theme": "default" }
	 * Skips "enabled" strings and plain booleans (visibility toggles, no defaults).
	 */
	private static function extractCategoryDefaults(array $categoryFields): array
	{
		$defaults = [];
		foreach ($categoryFields as $key => $value) {
			if (is_array($value) && isset($value['default'])) {
				$defaults[$key] = $value['default'];
			}
		}
		return $defaults;
	}

	/**
	 * Parse settings.json fields.content into $settings (content toggles) and $fieldOptions (available options).
	 * "enabled" → settings[field]=true
	 * { "align": { "options": [...] }, "mode": { "options": [...] } } → settings[field]=mode_options, fieldOptions[field]={...}
	 * { "default": ... } → skipped (default-only field, handled by extractContentDefaults)
	 * Plain array → settings[field]=array (special cases like column-blocks)
	 */
	private static function parseContentSettings(array $raw): array
	{
		$settings     = [];
		$fieldOptions = [];
		foreach ($raw as $fieldKey => $fieldValue) {
			if ($fieldValue === 'enabled') {
				$settings[$fieldKey] = true;
			} elseif (is_array($fieldValue) && !array_is_list($fieldValue)) {
				// Check if this is a default-only field (no configurable properties)
				$hasNestedProps = false;
				foreach ($fieldValue as $propValue) {
					if (is_array($propValue) && (isset($propValue['options']) || isset($propValue['default']))) {
						$hasNestedProps = true;
						break;
					}
				}

				if (!$hasNestedProps && isset($fieldValue['default'])) {
					// Default-only field — don't add to settings
					continue;
				}

				// Field with configurable properties
				$opts = [];
				$mode = true;

				foreach ($fieldValue as $prop => $propValue) {
					if (is_array($propValue) && isset($propValue['options'])) {
						$opts[$prop] = $propValue['options'];
						if ($prop === 'mode') {
							$mode = $propValue['options'];
						}
					} elseif (is_array($propValue) && array_is_list($propValue)) {
						$opts[$prop] = $propValue;
						if ($prop === 'mode') {
							$mode = $propValue;
						}
					}
				}

				$settings[$fieldKey] = $mode;
				if (!empty($opts)) {
					$fieldOptions[$fieldKey] = $opts;
				}
			} else {
				// Plain array (e.g., column-blocks) or true; fields are not switched off
				if ($fieldValue === false) continue;
				$settings[$fieldKey] = $fieldValue;
				if (is_array($fieldValue)) {
					$fieldOptions[$fieldKey] = ['mode' => $fieldValue];
				}
			}
		}
		return [$settings, $fieldOptions];
	}

	/**
	 * Flatten nested content defaults (legacy format for config.php overrides).
	 * { "heading": {"align":"left","size":"2xl"} } → { "align-heading":"left", "size-heading":"2xl" }
	 */
	private static function flattenContentDefaults(array $raw): array
	{
		$fields = [];
		foreach ($raw as $fieldKey => $fieldValue) {
			if (is_array($fieldValue)) {
				foreach ($fieldValue as $prop => $val) {
					$fields["{$prop}-{$fieldKey}"] = $val;
				}
			} else {
				$fields[$fieldKey] = $fieldValue;
			}
		}
		return $fields;
	}

	/**
	 * Get settings for a block type.
	 */
	public static function settings(string $blockType): array
	{
		return self::load($blockType)['content'];
	}

	/**
	 * Add a tab or, if disabled, inject its fields as hidden fields into the content tab.
	 */
	public static function addTab(array &$tabs, string $tabKey, bool $enabled, array $tabOptions): void
	{
		if ($enabled) {
			$tabs[$tabKey] = $tabOptions;
		} else {
			foreach ($tabOptions['fields'] as $key => $field) {
				if (array_key_exists('default', $field)) {
					$tabs['content']['fields'] += [$key => ['type' => 'hidden', 'default' => $field['default']]];
				}
			}
		}
	}


	/**
	 * The tagline's wavy line: a tile of the wave in the line's colour (an
	 * image – a mask would cut off the glow). Drawn beyond its tile, so the
	 * tiles join without gaps. "#rrggbbaa" as rgba() (inside the image the
	 * later replacement can't see it).
	 */
	public static function leadlineWave(string $color): string
	{
		if (preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', trim($color), $m)) {
			$color = 'rgba(' . hexdec($m[1]) . ',' . hexdec($m[2]) . ',' . hexdec($m[3]) . ',' . round(hexdec($m[4]) / 255, 3) . ')';
		}
		$svg = "<svg xmlns='http://www.w3.org/2000/svg' width='16' height='8' viewBox='0 0 16 8'><path d='M-8 4 Q-4 0 0 4 T8 4 T16 4 T24 4' fill='none' stroke='" . str_replace("'", '', $color) . "' stroke-width='2'/></svg>";
		return 'url("data:image/svg+xml,' . rawurlencode($svg) . '")';
	}

	public const LEADLINE_FORMS  = ['off', 'straight', 'bent'];
	public const LEADLINE_STYLES = ['solid', 'dashed', 'dotted', 'wavy'];
	/** the effects of a heading's marking with the picture below it (mix-blend-mode) */
	public const BLENDS = ['normal', 'multiply', 'screen', 'overlay', 'color', 'darken'];

	/**
	 * Form and style of the tagline's line from the time they were set for all
	 * taglines (Project Wizard › Elements › Tagline): a tagline saved without
	 * its own keeps them – in the panel's toolbar, too
	 */
	public static function taglineLeadlineBefore(): array
	{
		static $before = null;
		if ($before !== null) return $before;
		$overrides = self::projectOverride('elements')['global'] ?? [];
		$form  = $overrides['tagline-leadline'] ?? null;
		$style = $overrides['tagline-leadline-style'] ?? null;
		return $before = [
			'form'  => in_array($form, self::LEADLINE_FORMS, true) ? $form : 'off',
			'style' => in_array($style, self::LEADLINE_STYLES, true) ? $style : 'solid',
		];
	}

	/**
	 * The tagline field's line settings (form, style, their options; what a
	 * tagline saved before had) – for every block with a tagline
	 */
	public static function taglineLeadlineFields(array $fields, array $fieldOptions): array
	{
		return [
			'leadline'             => $fields['leadline-tagline'] ?? 'off',
			'leadlineOptions'      => $fieldOptions['tagline']['leadline'] ?? self::LEADLINE_FORMS,
			'leadlinestyle'        => $fields['leadlinestyle-tagline'] ?? 'solid',
			'leadlinestyleOptions' => $fieldOptions['tagline']['leadlinestyle'] ?? self::LEADLINE_STYLES,
			'leadlineBefore'       => self::taglineLeadlineBefore(),
		];
	}

	/**
	 * The tagline's line: its attributes for the tagline's element – form and
	 * style chosen per tagline (the block's start value in the Project Wizard),
	 * length, motion and glow as set in Elements › Tagline. Only left-aligned
	 * taglines; wavy only straight, flowing only a straight patterned line.
	 */
	public static function taglineLeadline(array $tagline): string
	{
		static $global = null;
		if ($global === null) {
			$defaults  = self::readJson(dirname(__DIR__, 3) . '/config/elements.json')['tagline']['vars'] ?? [];
			$overrides = self::projectOverride('elements')['global'] ?? [];
			$global = [];
			foreach (['tagline-leadline-reach', 'tagline-leadline-motion', 'tagline-leadline-glow'] as $name) {
				$allowed = $defaults[$name]['options'] ?? [];
				$value   = $overrides[$name] ?? $defaults[$name]['value'] ?? null;
				$global[$name] = in_array($value, $allowed, true) ? $value : ($defaults[$name]['value'] ?? null);
			}
		}
		if (!in_array($tagline['align'] ?? 'left', ['left', '', null], true)) return '';
		$before = self::taglineLeadlineBefore();
		$form   = in_array($tagline['leadline'] ?? null, self::LEADLINE_FORMS, true) ? $tagline['leadline'] : $before['form'];
		if (!in_array($form, ['straight', 'bent'], true)) return '';
		$style  = in_array($tagline['leadlinestyle'] ?? null, self::LEADLINE_STYLES, true) ? $tagline['leadlinestyle'] : $before['style'];
		if ($style === 'wavy' && $form !== 'straight') $style = 'solid';
		$motion = $global['tagline-leadline-motion'] ?? 'none';
		if ($motion === 'flow' && ($form !== 'straight' || $style === 'solid')) $motion = 'none';
		return ' data-leadline="' . $form . '" data-leadline-style="' . $style . '" data-leadline-reach="' . ($global['tagline-leadline-reach'] ?? 'screen') . '"'
			. ' data-leadline-motion="' . $motion . '"' . (($global['tagline-leadline-glow'] ?? 'on') === 'on' ? ' data-leadline-glow' : '');
	}

	/**
	 * A button's glow (Project Wizard › Elements › Buttons): a fine line at the
	 * rim and a soft light around it – at rest (always: a little; on hover
	 * only: none) and on hover/focus. Three layers in both, so the change
	 * fades. Half the cards' size (kirbyblock-cardlets); the Panel preview
	 * has the same formula (kirby-projectwizard src/helpers/glow.js).
	 */
	private static function buttonGlow(string $mode, string $color, float $k): array
	{
		$mix  = fn (float $pct) => 'color-mix(in srgb, ' . $color . ' ' . min(100, round($pct * $k)) . '%, transparent)';
		$px   = fn (float $v) => round($v * $k, 1) . 'px';
		$on   = '0 0 0 1px ' . $color . ', 0 0 ' . $px(4) . ' 0 ' . $mix(65) . ', 0 0 ' . $px(18) . ' 0 ' . $mix(40);
		$rest = $mode === 'always'
			? '0 0 0 1px color-mix(in srgb, ' . $color . ' 60%, transparent), 0 0 ' . $px(3) . ' 0 ' . $mix(45) . ', 0 0 ' . $px(12) . ' 0 ' . $mix(28)
			: '0 0 0 1px transparent, 0 0 0 0 transparent, 0 0 0 0 transparent';
		return ['rest' => $rest, 'on' => $on];
	}
	/**
	 * Called by projectbuilder-hook for plugin-specific CSS var injection and stub creation.
	 * Reads navigation.json, navigation-colors.json, colors.json, merges with project overrides,
	 * appends :root { ... } to $imports, and creates config/sprites stubs.
	 */
	public static function tailwindSetup(string $pluginDir, array &$imports, bool $sideEffects = true): void
	{
		// $sideEffects = false: only generate CSS (runtime vars.css) – never write into the project
		if ($sideEffects) {
			$patchConfigDir = kirby()->root('site') . '/patches/config';
			if (!is_dir($patchConfigDir)) mkdir($patchConfigDir, 0777, true);
		}

		// Fonts: load early so all sections can reference them for font-family lookups.
		// Reads the plugin's own config/fonts.json (only pagewizard actually has one —
		// for other plugins in the loop, this is intentionally empty).
		$builtinFonts = self::readJson($pluginDir . '/config/fonts.json');
		$projectFonts = self::projectOverride('fonts');
		unset($projectFonts['_default']);
		$allFonts = array_merge($builtinFonts, $projectFonts);

		// Resolve body default font (always reads pagewizard's global.json).
		$globalData = self::pluginConfig('global');
		$globalOv   = self::projectOverride('global');
		$bodyDefaultFont = $globalOv['global']['font-family-default']
			?? $globalData['body']['vars']['font-family-default']['value']
			?? 'Inter';

		// Navigation: read the plugin's own config/navigation.json (plugin-local).
		$nav          = self::readJson($pluginDir . '/config/navigation.json');
		$navOverrides = self::projectOverride('navigation');

		$rootLines = [];
		$navLinesLg = [];
		$navLinesXl = [];
		foreach ($nav as $groupKey => $group) {
			if (!is_array($group) || !isset($group['vars'])) continue;
			foreach ($group['vars'] as $varName => $def) {
				// Skip non-CSS types (rendered in PHP snippets, not via CSS variables)
				$type = $def['type'] ?? null;
				if (in_array($type, ['label', 'svg', 'visibility', 'icon-select', 'config'])) continue;
				// Skip SVG dimension fields
				if (str_ends_with($varName, '-src-width') || str_ends_with($varName, '-src-height')) continue;

				// Responsive font-size (default/lg/xl) — legacy format
				if (is_array($def) && isset($def['default']) && isset($def['lg']) && !isset($def['variant']) && !isset($def['breakpoint'])) {
					foreach (['default' => &$rootLines, 'lg' => &$navLinesLg, 'xl' => &$navLinesXl] as $bp => &$lines) {
						$override = ($navOverrides['global'][$bp][$varName] ?? null);
						$lines[] = "\t--nav-" . $varName . ': ' . ($override ?? $def[$bp]) . ';';
					}
					unset($lines);
					continue;
				}
				// Breakpoint-specific field (e.g. desktop-font-size → --nav-font-size at xl)
				if (isset($def['breakpoint'])) {
					$bp = $def['breakpoint'];
					$cssName = preg_replace('/^(desktop|tablet|mobile)-/', '', $varName);
					$override = ($navOverrides['global'][$varName] ?? null);
					$val = $override ?? ($def['value'] ?? '');
					$target = $bp === 'lg' ? $navLinesLg : ($bp === 'xl' ? $navLinesXl : $rootLines);
					if ($bp === 'lg') { $navLinesLg[] = "\t--nav-" . $cssName . ': ' . $val . ';'; }
					elseif ($bp === 'xl') { $navLinesXl[] = "\t--nav-" . $cssName . ': ' . $val . ';'; }
					else { $rootLines[] = "\t--nav-" . $cssName . ': ' . $val . ';'; }
					continue;
				}
				$defaultVal = is_array($def) ? ($def['value'] ?? '') : $def;
				$override = ($navOverrides['global'][$varName] ?? null);
				if (($def['type'] ?? null) === 'font-family') {
					$fontVal = $override ?? $defaultVal;
					if ($fontVal === 'default') $fontVal = $bodyDefaultFont;
					$fontCategory = 'sans-serif';
					foreach ($allFonts as $f) {
						if ($f['family'] === $fontVal) {
							$fontCategory = $f['category'] ?? 'sans-serif';
							break;
						}
					}
					$rootLines[] = "\t--nav-" . $varName . ": '" . $fontVal . "', " . $fontCategory . ';';
				} elseif (in_array($def['type'] ?? null, ['color-pair', 'color-group']) && isset($def['fields'])) {
					foreach ($def['fields'] as $fieldName => $fieldDef) {
						$fieldDefault = $fieldDef['value'] ?? '';
						$fieldOverride = ($navOverrides['global'][$fieldName] ?? null);
						$rootLines[] = "\t--nav-" . $fieldName . ': ' . ($fieldOverride ?? $fieldDefault) . ';';
					}
				} elseif (is_array($defaultVal)) {
					$vals = is_array($override) ? $override : $defaultVal;
					$rootLines[] = "\t--nav-" . $varName . ': ' . implode(' ', $vals) . ';';
				} else {
					$rootLines[] = "\t--nav-" . $varName . ': ' . ($override ?? $defaultVal) . ';';
				}
			}
		}
		if (!empty($rootLines)) {
			$imports[] = ":root {\n" . implode("\n", $rootLines) . "\n}";
		}
		if (!empty($navLinesLg)) {
			$imports[] = "@media (min-width: 1024px) {\n:root {\n" . implode("\n", $navLinesLg) . "\n}\n}";
		}
		if (!empty($navLinesXl)) {
			$imports[] = "@media (min-width: 1280px) {\n:root {\n" . implode("\n", $navLinesXl) . "\n}\n}";
		}

		// Global: reuse already-loaded global.json data
		$global = $globalData;
		$globalOverrides = $globalOv;

		$globalLines = [];
		foreach ($global as $groupKey => $group) {
			if (!is_array($group)) continue;
			// Style vars (single values)
			if (isset($group['vars'])) {
				foreach ($group['vars'] as $varName => $def) {
					$defaultVal = is_array($def) ? ($def['value'] ?? '') : $def;
					// Array with suffixes: generate separate variables per value
					if (is_array($defaultVal) && isset($def['suffixes'])) {
						$override = ($globalOverrides['global'][$varName] ?? null);
						$vals = is_array($override) ? $override : $defaultVal;
						foreach ($def['suffixes'] as $i => $suffix) {
							$globalLines[] = "\t--" . $varName . $suffix . ': ' . ($vals[$i] ?? '') . ';';
						}
					} elseif (is_array($defaultVal)) {
						$override = ($globalOverrides['global'][$varName] ?? null);
						$vals = is_array($override) ? $override : $defaultVal;
						$globalLines[] = "\t--" . $varName . ': ' . implode(' ', $vals) . ';';
					} elseif (isset($def['generates'])) {
						// A choice that generates CSS variables (e.g. link underline)
						$state = $globalOverrides['global'][$varName] ?? $defaultVal;
						foreach ($def['generates'] as $genVar => $mapping) {
							$globalLines[] = "\t--" . $genVar . ': ' . ($mapping[$state] ?? '') . ';';
						}
					} elseif (($def['type'] ?? null) === 'font-family') {
						$override = ($globalOverrides['global'][$varName] ?? null);
						$fontVal = $override ?? $defaultVal;
						if ($fontVal === 'default') $fontVal = $bodyDefaultFont;
						$fontCategory = 'sans-serif';
						foreach ($allFonts as $f) {
							if ($f['family'] === $fontVal) {
								$fontCategory = $f['category'] ?? 'sans-serif';
								break;
							}
						}
						$globalLines[] = "\t--" . $varName . ": '" . $fontVal . "', " . $fontCategory . ';';
					} else {
						$override = ($globalOverrides['global'][$varName] ?? null);
						$globalLines[] = "\t--" . $varName . ': ' . ($override ?? $defaultVal) . ';';
					}
				}
			}
			// Color vars (multi-theme)
			if (isset($group['colors'])) {
				foreach ($group['colors'] as $varName => $value) {
					// (the tagline's line: below, following the tagline's colour)
					if ($varName === 'element-tagline-leadline') continue;
					foreach ($value as $theme => $themeValue) {
						$override = ($globalOverrides['global'][$theme][$varName] ?? null);
						$suffix = $theme === 'default' ? '' : '-' . $theme;
						$globalLines[] = "\t--" . $varName . $suffix . ': ' . ($override ?? $themeValue) . ';';
					}
				}
			}
		}
		if (!empty($globalLines)) {
			$imports[] = ":root {\n" . implode("\n", $globalLines) . "\n}";
		}

		// Font sizes: read the plugin's own config/fontsizes.json (plugin-local).
		$fonts         = self::readJson($pluginDir . '/config/fontsizes.json');
		$fontOverrides = self::projectOverride('fontsizes');

		$breakpoints = [
			'default' => null,
			'lg' => '(min-width: 1024px)',
			'xl' => '(min-width: 1280px)',
		];

		foreach ($breakpoints as $bp => $mediaQuery) {
			$bpLines = [];
			foreach ($fonts as $groupKey => $group) {
				if (!is_array($group) || !isset($group['vars'])) continue;
				foreach ($group['vars'] as $varName => $value) {
					$defaultVal = $value[$bp] ?? null;
					if ($defaultVal === null) continue;
					$override = ($fontOverrides['global'][$bp][$varName] ?? null);
					$bpLines[] = "\t--" . $varName . ': ' . ($override ?? $defaultVal) . ';';
				}
			}
			if (!empty($bpLines)) {
				$rootBlock = ":root {\n" . implode("\n", $bpLines) . "\n}";
				if ($mediaQuery) {
					$imports[] = "@media " . $mediaQuery . " {\n" . $rootBlock . "\n}";
				} else {
					$imports[] = $rootBlock;
				}
			}
		}

		// Elements: read the plugin's own config/elements.json (plugin-local).
		$elements         = self::readJson($pluginDir . '/config/elements.json');
		$elementOverrides = self::projectOverride('elements');

		$elementLines = [];
		$elementLinesLg = [];
		$elementLinesXl = [];
		foreach ($elements as $groupKey => $group) {
			if (!is_array($group)) continue;
			// Style vars (single values)
			if (isset($group['vars'])) {
				foreach ($group['vars'] as $varName => $def) {
					// (the buttons' glow: turned into shadows per variant below)
					if (is_array($def) && in_array($def['type'] ?? null, ['glow', 'leadline'], true)) continue;
					// Responsive font-size (default/lg/xl)
					if (is_array($def) && isset($def['default']) && isset($def['lg']) && !isset($def['variant'])) {
						foreach (['default' => &$elementLines, 'lg' => &$elementLinesLg, 'xl' => &$elementLinesXl] as $bp => &$lines) {
							$override = ($elementOverrides['global'][$bp][$varName] ?? null);
							$lines[] = "\t--" . $varName . ': ' . ($override ?? $def[$bp]) . ';';
						}
						unset($lines);
						continue;
					}
					$defaultVal = is_array($def) ? ($def['value'] ?? '') : $def;
					// Array with suffixes: generate separate variables per value
					if (is_array($defaultVal) && isset($def['suffixes'])) {
						$override = ($elementOverrides['global'][$varName] ?? null);
						$vals = is_array($override) ? $override : $defaultVal;
						foreach ($def['suffixes'] as $i => $suffix) {
							$elementLines[] = "\t--" . $varName . $suffix . ': ' . ($vals[$i] ?? '') . ';';
						}
					// Quad values: array of 4 values → join as shorthand
					} elseif (is_array($defaultVal)) {
						$override = ($elementOverrides['global'][$varName] ?? null);
						$vals = is_array($override) ? $override : $defaultVal;
						$elementLines[] = "\t--" . $varName . ': ' . implode(' ', $vals) . ';';
					} elseif (($def['type'] ?? null) === 'font-family') {
						$override = ($elementOverrides['global'][$varName] ?? null);
						$fontVal = $override ?? $defaultVal;
						if ($fontVal === 'default') $fontVal = $bodyDefaultFont;
						$fontCategory = 'sans-serif';
						foreach ($allFonts as $f) {
							if ($f['family'] === $fontVal) {
								$fontCategory = $f['category'] ?? 'sans-serif';
								break;
							}
						}
						$elementLines[] = "\t--" . $varName . ": '" . $fontVal . "', " . $fontCategory . ';';
					} elseif (isset($def['generates'])) {
						// A toggle or choice that generates CSS variables (e.g. the
						// lists' marker)
						$override = ($elementOverrides['global'][$varName] ?? null);
						$state = $override ?? $defaultVal;
						foreach ($def['generates'] as $genVar => $mapping) {
							$elementLines[] = "\t--" . $genVar . ': ' . ($mapping[$state] ?? '') . ';';
						}
					} else {
						$override = ($elementOverrides['global'][$varName] ?? null);
						$elementLines[] = "\t--" . $varName . ': ' . ($override ?? $defaultVal) . ';';
					}
				}
			}
			// Color vars (multi-theme: default, variant, variant2)
			if (isset($group['colors'])) {
				foreach ($group['colors'] as $varName => $value) {
					// (the tagline's line: below, following the tagline's colour)
					if ($varName === 'element-tagline-leadline') continue;
					foreach ($value as $theme => $themeValue) {
						$override = ($elementOverrides['global'][$theme][$varName] ?? null);
						$suffix = $theme === 'default' ? '' : '-' . $theme;
						$elementLines[] = "\t--" . $varName . $suffix . ': ' . ($override ?? $themeValue) . ';';
					}
				}
			}
			// The tagline's line per variant: its colour (unset: the tagline's) and
			// the wave drawn in it (an image needs the colour itself)
			if ($groupKey === 'tagline') {
				foreach (['default' => '', 'variant' => '-variant', 'variant2' => '-variant2', 'variant3' => '-variant3'] as $theme => $suffix) {
					$own  = $elementOverrides['global'][$theme]['element-tagline-leadline'] ?? null;
					$text = $elementOverrides['global'][$theme]['element-tagline-text'] ?? $group['colors']['element-tagline-text'][$theme] ?? '#000000';
					$elementLines[] = "\t--element-tagline-leadline" . $suffix . ': ' . ($own ?: 'var(--element-tagline-text' . $suffix . ')') . ';';
					$elementLines[] = "\t--element-tagline-leadline-wave" . $suffix . ': ' . self::leadlineWave($own ?: $text) . ';';
				}
			}
			// The buttons' glow per variant: the shadows at rest and on hover (none when off)
			if ($groupKey === 'button') {
				foreach (['default' => '', 'variant' => '-variant', 'variant2' => '-variant2', 'variant3' => '-variant3'] as $suffix) {
					$choice = function (string $name, array $allowed) use ($group, $elementOverrides, $suffix) {
						$value = $elementOverrides['global'][$name . $suffix] ?? $group['vars'][$name . $suffix]['value'] ?? $allowed[0];
						return in_array($value, $allowed, true) ? $value : $allowed[0];
					};
					$mode = $choice('button-glow', ['off', 'always', 'hover']);
					if ($mode === 'off') continue;
					$preset = $choice('button-glow-color', ['cyan', 'pink', 'violet', 'amber', 'custom']);
					$color  = ['cyan' => '#22d3ee', 'pink' => '#ec4899', 'violet' => '#a78bfa', 'amber' => '#f59e0b'][$preset] ?? 'var(--element-button-glow' . $suffix . ', #22d3ee)';
					$shadows = self::buttonGlow($mode, $color, $choice('button-glow-strength', ['subtle', 'strong']) === 'strong' ? 1.6 : 1);
					$elementLines[] = "\t--element-button-glow-rest" . $suffix . ': ' . $shadows['rest'] . ';';
					$elementLines[] = "\t--element-button-glow-on" . $suffix . ': ' . $shadows['on'] . ';';
				}
			}
		}
		if (!empty($elementLines)) {
			$imports[] = ":root {\n" . implode("\n", $elementLines) . "\n}";
		}
		if (!empty($elementLinesLg)) {
			$imports[] = "@media (min-width: 1024px) {\n:root {\n" . implode("\n", $elementLinesLg) . "\n}\n}";
		}
		if (!empty($elementLinesXl)) {
			$imports[] = "@media (min-width: 1280px) {\n:root {\n" . implode("\n", $elementLinesXl) . "\n}\n}";
		}

		// Footer: read the plugin's own config/footer.json (plugin-local).
		$footer          = self::readJson($pluginDir . '/config/footer.json');
		$footerOverrides = self::projectOverride('footer');

		$footerLines = [];
		foreach ($footer as $groupKey => $group) {
			if (!is_array($group) || !isset($group['vars'])) continue;
			foreach ($group['vars'] as $varName => $def) {
				// Skip non-CSS types (rendered in PHP snippets, not via CSS variables)
				if (in_array($def['type'] ?? null, ['label', 'svg', 'visibility', 'icon-select', 'config'])) continue;
				$defaultVal = is_array($def) ? ($def['value'] ?? '') : $def;
				$override = ($footerOverrides['global'][$varName] ?? null);
				if (is_array($defaultVal) && isset($def['suffixes'])) {
					$vals = is_array($override) ? $override : $defaultVal;
					foreach ($def['suffixes'] as $i => $suffix) {
						$footerLines[] = "\t--" . $varName . $suffix . ': ' . ($vals[$i] ?? '') . ';';
					}
				} elseif (is_array($defaultVal)) {
					$vals = is_array($override) ? $override : $defaultVal;
					$footerLines[] = "\t--" . $varName . ': ' . implode(' ', $vals) . ';';
				} elseif (($def['type'] ?? null) === 'font-family') {
					$fontVal = $override ?? $defaultVal;
					if ($fontVal === 'default') $fontVal = $bodyDefaultFont;
					$fontCategory = 'sans-serif';
					foreach ($allFonts as $f) {
						if ($f['family'] === $fontVal) {
							$fontCategory = $f['category'] ?? 'sans-serif';
							break;
						}
					}
					$footerLines[] = "\t--" . $varName . ": '" . $fontVal . "', " . $fontCategory . ';';
				} else {
					$footerLines[] = "\t--" . $varName . ': ' . ($override ?? $defaultVal) . ';';
				}
			}
		}
		if (!empty($footerLines)) {
			$imports[] = ":root {\n" . implode("\n", $footerLines) . "\n}";
		}

		// Fonts: builtin fonts are served as plugin assets (media/plugins/…),
		// uploaded fonts from content/.projectwizard/fonts via the media route –
		// nothing is copied into public/assets anymore (see fontUrl())

		// Generate @font-face rules (only once, not per plugin call)
		$hasExistingFontFace = false;
		foreach ($imports as $entry) {
			if (str_contains($entry, '@font-face')) { $hasExistingFontFace = true; break; }
		}
		if (!$hasExistingFontFace) {
			foreach ($allFonts as $font) {
				$autoItalic = !empty($font['italic']) && count($font['files'] ?? []) === 1;
				foreach ($font['files'] ?? [] as $file) {
					$styles = $autoItalic ? ['normal', 'italic'] : [$file['style'] ?? 'normal'];
					foreach ($styles as $style) {
						$fontFace = "@font-face {\n";
						$fontFace .= "\tfont-display: swap;\n";
						$fontFace .= "\tfont-family: '" . $font['family'] . "';\n";
						$fontFace .= "\tfont-style: " . $style . ";\n";
						$fontFace .= "\tfont-weight: " . ($file['weight'] ?? '400') . ";\n";
						$fontFace .= "\tsrc: url('" . self::fontUrl($font, $file['src']) . "') format('woff2');\n";
						// fonts from Google come in parts per character set (Latin, Latin
						// Extended): the browser loads a part only when the page needs it
						if (!empty($file['unicodeRange']) && preg_match('/^[U+0-9A-F?, -]+$/i', $file['unicodeRange'])) {
							$fontFace .= "\tunicode-range: " . $file['unicodeRange'] . ";\n";
						}
						$fontFace .= "}";
						$imports[] = $fontFace;
					}
				}
			}
		}

		// Per-block CSS variables (each plugin's settings.json 'values' section,
		// merged with content/.projectwizard/<blockType>.json overrides).
		// Each variable becomes --<blockType>-<varName>[suffix]: value;
		// Rendered for every tailwindSetup() call. Duplicate :root {} blocks
		// across multiple hook invocations in the same request (e.g. language
		// redirect fires route:after twice) are harmless — Tailwind's build
		// consolidates identical declarations. A previous static guard broke
		// multi-request scenarios: the second hook invocation had a fresh
		// $imports array but the static was still true → block-vars missing.
		$blockValueLines   = [];
		$blockValueLinesLg = [];
		$blockValueLinesXl = [];
		$ownSpacingRules   = [];
		foreach (self::registered() as $blockType => $blockConfigDir) {
			$blockValues   = self::loadValues($blockType);
			$blockDefaults = $blockValues['defaults'];
			$blockOverrides = $blockValues['overrides'];

			// Own "space after" for the block's tagline, heading and text: a block
			// that brings tagline-/heading-/editor-spacing among its values and
			// has them switched on (item-spacing "own", Project Wizard → Design)
			// points the elements' --pw-space-after at its own values
			$spacingVars = [];
			foreach ($blockDefaults as $group) {
				foreach (['tagline', 'heading', 'editor', 'quote', 'media', 'button'] as $el) {
					if (isset($group['vars'][$el . '-spacing'])) $spacingVars[$el] = true;
				}
			}
			// Own values for the entries (Elements › Items): a block that brings
			// item-title-font-size … among its values and has them switched on –
			// the title and the description each on its own (item-entry-title /
			// -text "own"; an older project's item-entry for both) – points the
			// element's variables at its own
			$entryVars = [];
			foreach ($blockDefaults as $group) {
				foreach (['item-title-font-size', 'item-title-line-height', 'item-text-font-size', 'item-title-spacing'] as $var) {
					if (isset($group['vars'][$var])) $entryVars[] = $var;
				}
			}
			$entryDefaults = self::load($blockType)['defaults'];
			$entryOwn = fn(string $part) => ($entryDefaults['item-entry-' . $part] ?? $entryDefaults['item-entry'] ?? 'global') === 'own';
			$entryVars = array_values(array_filter(array_unique($entryVars), fn($var) => $entryOwn(str_starts_with($var, 'item-text-') ? 'text' : 'title')));
			if ($entryVars) {
				$name  = preg_replace('/^pw/', '', $blockType);
				$decls = array_map(fn($var) => '--' . $var . ': var(--' . $blockType . '-' . $var . ');', $entryVars);
				$ownSpacingRules[] = 'section[data-block="' . $name . '"] [data-entry] { ' . implode(' ', $decls) . ' }';
			}

			if ($spacingVars && ((self::load($blockType)['defaults']['item-spacing'] ?? 'global') === 'own')) {
				$name   = preg_replace('/^pw/', '', $blockType);
				$fields = [
					'tagline' => '[data-field="tagline"]',
					'heading' => '[data-field="heading"]',
					'editor'  => ':is([data-field="textarea"], [data-field="writer"], [data-field="markdown"])',
					'quote'   => 'figure:has(> [data-field="quote"])',
					'media'   => ':is([data-field="image"], [data-field="slideshow"], [data-field="video"])',
					'button'  => ':is([data-field="buttons"], [data-field="button"])',
				];
				foreach ($spacingVars as $el => $_) {
					$ownSpacingRules[] = 'section[data-block="' . $name . '"][data-block] ' . $fields[$el]
						. ' { --pw-space-after: var(--' . $blockType . '-' . $el . '-spacing); }';
				}
				// (the lists' space below: their own value, Elements › Lists)
				$hasListSpacing = false;
				foreach ($blockDefaults as $group) {
					if (isset($group['vars']['list-spacing'])) $hasListSpacing = true;
				}
				if ($hasListSpacing) {
					$ownSpacingRules[] = 'section[data-block="' . $name . '"][data-block] { --list-spacing: var(--' . $blockType . '-list-spacing); }';
				}
			}

			foreach ($blockDefaults as $groupKey => $group) {
				if (!is_array($group)) continue;

				// vars: flat single/multi-value variables (padding, radius, …)
				if (isset($group['vars'])) {
					foreach ($group['vars'] as $varName => $def) {
						$defaultVal = is_array($def) ? ($def['value'] ?? '') : $def;
						$override = $blockOverrides[$varName] ?? null;
						$prefix = '--' . $blockType . '-' . $varName;

						// Responsive (default/lg/xl, like the element sizes):
						// lg and xl go into min-width 1024px / 1280px media queries.
						if (is_array($def) && !isset($def['value']) && isset($def['default'], $def['lg'])) {
							$ov = is_array($override) ? $override : [];
							$blockValueLines[] = "\t" . $prefix . ': ' . ($ov['default'] ?? $def['default']) . ';';
							$blockValueLinesLg[] = "\t" . $prefix . ': ' . ($ov['lg'] ?? $def['lg']) . ';';
							if (isset($def['xl'])) $blockValueLinesXl[] = "\t" . $prefix . ': ' . ($ov['xl'] ?? $def['xl']) . ';';
							continue;
						}

						// Multi-value with suffixes (small/large, top-left/-right/…)
						if (is_array($defaultVal) && isset($def['suffixes'])) {
							$vals = is_array($override) ? $override : $defaultVal;
							foreach ($def['suffixes'] as $i => $suffix) {
								$blockValueLines[] = "\t" . $prefix . $suffix . ': ' . ($vals[$i] ?? '') . ';';
							}
							continue;
						}

						// Plain array (no suffixes) → join with spaces
						if (is_array($defaultVal)) {
							$vals = is_array($override) ? $override : $defaultVal;
							$blockValueLines[] = "\t" . $prefix . ': ' . implode(' ', $vals) . ';';
							continue;
						}

						// Scalar (single value or color)
						$val = $override ?? $defaultVal;
						$blockValueLines[] = "\t" . $prefix . ': ' . $val . ';';
					}
				}

				// colors: multi-theme colors ({ default, variant, variant2 })
				// Override format: nested by theme — { default: {…}, variant: {…}, variant2: {…} }
				if (isset($group['colors'])) {
					foreach ($group['colors'] as $varName => $themes) {
						if (!is_array($themes)) continue;
						foreach ($themes as $theme => $themeValue) {
							// (the variants only, not the colour's label)
							if (!in_array($theme, ['default', 'variant', 'variant2', 'variant3'], true)) continue;
							$override = $blockOverrides[$theme][$varName] ?? null;
							$value = $override !== null && $override !== '' ? $override : $themeValue;
							// (an empty colour: no var – the block's CSS has its fallback, e.g. the text's colour)
							if (!is_string($value) || $value === '') continue;
							$suffix = $theme === 'default' ? '' : '-' . $theme;
							$blockValueLines[] = "\t--" . $blockType . '-' . $varName . $suffix . ': ' . $value . ';';
						}
					}
				}
			}
		}
		if (!empty($blockValueLines)) {
			$imports[] = ":root {\n" . implode("\n", $blockValueLines) . "\n}";
		}
		if (!empty($ownSpacingRules)) {
			$imports[] = implode("\n", $ownSpacingRules);
		}
		if (!empty($blockValueLinesLg)) {
			$imports[] = "@media (min-width: 1024px) {\n:root {\n" . implode("\n", $blockValueLinesLg) . "\n}\n}";
		}
		if (!empty($blockValueLinesXl)) {
			$imports[] = "@media (min-width: 1280px) {\n:root {\n" . implode("\n", $blockValueLinesXl) . "\n}\n}";
		}

		// Sprites stub
		if (!$sideEffects) return;
		$spritesDir     = kirby()->root('site') . '/patches/sprites';
		$spriteOverride = $spritesDir . '/symbols.txt';
		$spriteStub     = $spritesDir . '/_symbols.txt';
		$spriteDefault  = $pluginDir  . '/assets/sprites/symbols.txt';
		if (!is_dir($spritesDir)) mkdir($spritesDir, 0777, true);
		if (!file_exists($spriteOverride) && !file_exists($spriteStub) && file_exists($spriteDefault)) {
			file_put_contents($spriteStub, file_get_contents($spriteDefault));
		}
	}


	/**
	 * Build common tabs (grid, spacing, theme) and add them to $tabs.
	 */
	public static function buildTabs(string $blockType, array $defaults, array $tabSettings, array &$tabs): void
	{
		/* -------------- Grid Tab --------------*/
		$enabled = !empty($tabSettings['grid']) || !empty($tabSettings['tab-grid']);
		self::addTab($tabs, 'grid', $enabled, pwGrid::layout($blockType, $defaults));
	}

	/* -------------- Runtime vars.css --------------*/

	/**
	 * URL of a font file for @font-face. Builtin fonts are plugin assets
	 * (served by Kirby under media/plugins/…), uploaded fonts live in
	 * content/.projectwizard/fonts and are served via the media route.
	 * Fonts uploaded before 1.2 still sit in public/assets/fonts.
	 */
	public static function fontUrl(array $font, string $src): string
	{
		if ($font['builtin'] ?? false) {
			$asset = kirby()->plugin('kirbydesk/kirby-pagewizard')?->asset('fonts/' . $src);
			if ($asset) return $asset->url();
		}
		$uploaded = self::projectDir() . '/fonts/' . $src;
		if (is_file($uploaded)) {
			return kirby()->url('media') . '/pagewizard/fonts/' . self::fileHash($uploaded) . '/' . rawurlencode($src);
		}
		return kirby()->url('assets') . '/fonts/' . rawurlencode($src);
	}

	/** Short hash of a file – part of its media URL, so a changed file gets a new URL */
	public static function fileHash(string $path): string
	{
		return substr(md5(filesize($path) . '-' . filemtime($path) . '-' . basename($path)), 0, 12);
	}

	/**
	 * Hash over everything vars.css is built from: the Panel-edited JSON in
	 * content/.projectwizard, the plugin defaults (pagewizard config, each
	 * block's config) and the installed plugin versions. It is part of the
	 * URL, so browsers may cache vars.css forever.
	 */
	public static function varsHash(): string
	{
		static $hash = null;
		if ($hash !== null) return $hash;

		$files = array_merge(
			glob(self::projectDir() . '/*.json') ?: [],
			glob(self::projectDir() . '/fonts/*') ?: [],
			glob(self::pluginDir() . '/config/*.json') ?: []
		);
		foreach (self::registered() as $configDir) {
			$files = array_merge($files, glob($configDir . '/*.json') ?: []);
		}
		$parts = [];
		foreach (array_unique($files) as $file) {
			$parts[] = $file . ':' . filemtime($file) . ':' . filesize($file);
		}
		foreach (kirby()->plugins() as $plugin) {
			$parts[] = $plugin->name() . '@' . $plugin->version();
		}
		$parts[] = kirby()->url('media');
		return $hash = substr(md5(implode('|', $parts)), 0, 12);
	}

	/** URL of the current vars.css – in the page head before site.min.css */
	public static function varsUrl(): string
	{
		return kirby()->url('media') . '/pagewizard/vars.' . self::varsHash() . '.css';
	}

	/**
	 * vars.css: CSS variables and @font-face rules from the plugin defaults
	 * and the Panel-edited project config – generated at runtime, without
	 * writing anything into the project.
	 */
	public static function varsCss(): string
	{
		$imports = [];
		self::tailwindSetup(self::pluginDir(), $imports, false);
		$vars = array_filter($imports, function ($entry) {
			$trimmed = trim($entry);
			return $trimmed !== '' && !str_starts_with($trimmed, '@import') && !str_starts_with($trimmed, '@source')
				&& !str_starts_with($trimmed, '/*');
		});
		return self::hex8ToRgba("/* Generated by kirby-pagewizard – do not edit */\n\n" . implode("\n", $vars) . "\n");
	}

	/**
	 * 8-digit hex (#rrggbbaa) as rgba() – minifiers that shorten colors may
	 * drop the alpha channel; rgba() is safe from that.
	 */
	public static function hex8ToRgba(string $css): string
	{
		return preg_replace_callback(
			'/#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})\b/i',
			fn ($m) => sprintf(
				'rgba(%d, %d, %d, %s)',
				hexdec($m[1]),
				hexdec($m[2]),
				hexdec($m[3]),
				rtrim(rtrim(number_format(hexdec($m[4]) / 255, 3), '0'), '.')
			),
			$css
		);
	}

	/**
	 * Route media/pagewizard/vars.<hash>.css: written into the media folder
	 * on first request, after that the web server delivers the file itself.
	 * An outdated hash (e.g. from a cached page) gets the current CSS without
	 * being stored.
	 */
	public static function varsResponse(string $hash): \Kirby\Http\Response
	{
		$css = self::varsCss();
		if ($hash === self::varsHash()) {
			$dir = kirby()->root('media') . '/pagewizard';
			if (!is_dir($dir)) mkdir($dir, 0777, true);
			// older versions are of no use anymore
			foreach (glob($dir . '/vars.*.css') ?: [] as $old) @unlink($old);
			file_put_contents($dir . '/vars.' . $hash . '.css', $css);
			return new \Kirby\Http\Response($css, 'text/css', 200, ['Cache-Control' => 'public, max-age=31536000, immutable']);
		}
		return new \Kirby\Http\Response($css, 'text/css', 200, ['Cache-Control' => 'no-cache']);
	}

	/** Route media/pagewizard/fonts/<hash>/<file>: an uploaded font, copied into the media folder */
	public static function fontResponse(string $hash, string $filename): \Kirby\Http\Response|false
	{
		$filename = basename(rawurldecode($filename));
		$source   = self::projectDir() . '/fonts/' . $filename;
		if (!str_ends_with(strtolower($filename), '.woff2') || !is_file($source) || self::fileHash($source) !== $hash) {
			return false;
		}
		$dir = kirby()->root('media') . '/pagewizard/fonts/' . $hash;
		if (!is_dir($dir)) mkdir($dir, 0777, true);
		copy($source, $dir . '/' . $filename);
		return new \Kirby\Http\Response(file_get_contents($source), 'font/woff2', 200,
			['Cache-Control' => 'public, max-age=31536000, immutable']);
	}

	/**
	 * The route:after hook body — invoked from every project's
	 * projectbuilder.php. Ensures required project directories exist,
	 * generates stub files for CSS/JS/snippets/templates, and rebuilds
	 * storage/temp/{tailwind,vars}.css from plugin sources + overrides.
	 *
	 * Kept as a single static entry point so projectbuilder.php in each
	 * project stays a minimal wrapper — no logic to maintain per project.
	 */
	public static function runProjectBuilder(): void
	{
		// Ensure required output/patches directories exist.
		// npm run ... writes final css/js into /public/assets/.
		$dirs = [
			kirby()->root('index') . '/assets/js',
			kirby()->root('index') . '/assets/css',
			kirby()->root('site')  . '/patches/css',
			kirby()->root('site')  . '/patches/js',
			kirby()->root('site')  . '/blueprints/blocks',
			kirby()->root('site')  . '/blueprints/pages',
			kirby()->root('site')  . '/snippets',
			kirby()->root('site')  . '/templates',
		];
		foreach ($dirs as $dir) {
			if (!is_dir($dir)) mkdir($dir, 0777, true);
		}

		// Temp directory for temporary css file.
		// Fallback for first-run setup when the current Kirby bootstrap
		// has no 'temp' root defined yet (new public/index.php not loaded).
		$tempDir = kirby()->root('temp') ?? kirby()->root('site') . '/../storage/temp';
		if (!is_dir($tempDir)) mkdir($tempDir, 0777, true);

		$patchesJsDir = kirby()->root('site') . '/patches/js';
		$outputFile   = $tempDir . '/tailwind.css';
		$imports      = [];

		// Iterate every plugin that has a src/css/.stub marker.
		foreach (kirby()->plugins() as $plugin) {
			$marker = $plugin->root() . '/src/css/.stub';
			if (!file_exists($marker)) continue;

			$pluginDir    = $plugin->root();
			$dirName      = basename($pluginDir);
			$pluginName   = $plugin->name();
			$packageName  = substr(strrchr($pluginName, '/'), 1);

			$imports[] = "\n/* Plugin: " . $packageName . " */";

			// Plugin-specific tailwind setup (CSS vars, stubs).
			self::tailwindSetup($pluginDir, $imports);

			$patchDir      = kirby()->root('site') . '/patches/css/' . $packageName;
			$pluginCssDir  = $plugin->root() . '/src/css';

			// Import active CSS patches or plugin defaults, sorted by name.
			if (is_dir($patchDir)) {
				$cssFiles = glob($pluginCssDir . '/*.css') ?: [];
				sort($cssFiles);
				foreach ($cssFiles as $cssFile) {
					$moduleName    = basename($cssFile);
					$modulePatch   = $patchDir . '/' . $moduleName;
					$moduleDefault = $cssFile;
					if (file_exists($modulePatch)) {
						$imports[] = "@import '../../site/patches/css/" . $packageName . "/" . $moduleName . "';";
					} elseif (file_exists($moduleDefault)) {
						$imports[] = "@import '../../site/plugins/" . $dirName . "/src/css/" . $moduleName . "';";
					}
				}
			} else {
				$cssFiles = glob($pluginCssDir . '/*.css') ?: [];
				sort($cssFiles);
				foreach ($cssFiles as $cssFile) {
					$moduleName = basename($cssFile);
					$imports[] = "@import '../../site/plugins/" . $dirName . "/src/css/" . $moduleName . "';";
				}
			}

			// Tailwind watcher entries for the plugin's snippets and templates.
			$imports[] = "@source '../../site/plugins/" . $dirName . "/snippets';";
			$imports[] = "@source '../../site/plugins/" . $dirName . "/templates';";

			// Generate CSS stubs for each plugin CSS module.
			if (is_dir($pluginCssDir)) {
				$cssFiles = glob($pluginCssDir . '/*.css') ?: [];
				if (!empty($cssFiles)) {
					if (!is_dir($patchDir)) mkdir($patchDir, 0777, true);
					foreach ($cssFiles as $cssFile) {
						$fileName   = basename($cssFile);
						$activeFile = $patchDir . '/' . $fileName;
						$stubFile   = $patchDir . '/_' . $fileName;
						if (!file_exists($activeFile) && !file_exists($stubFile)) {
							$comment    = "/* Remove the leading underscore from filename and start editing */\n\n";
							$cssContent = preg_replace('/^\/\* DO NOT MODIFY THIS FILE[^\*]*\*\/\n?/m', '', file_get_contents($cssFile));
							file_put_contents($stubFile, $comment . ltrim($cssContent));
						}
					}
				}
			}

			// Generate JS stubs (src/js/*.js).
			$pluginJsDir = $plugin->root() . '/src/js';
			if (is_dir($pluginJsDir)) {
				$jsFiles = glob($pluginJsDir . '/*.js') ?: [];
				foreach ($jsFiles as $jsFile) {
					$fileName   = basename($jsFile);
					$activeFile = $patchesJsDir . '/' . $fileName;
					$stubFile   = $patchesJsDir . '/_' . $fileName;
					if (!file_exists($activeFile) && !file_exists($stubFile)) {
						$comment = "/* Remove the leading underscore from filename and start editing */\n\n";
						file_put_contents($stubFile, $comment . file_get_contents($jsFile));
					}
				}
			}

			// Generate snippet stubs (only if snippets/.stub marker exists).
			$snippetMarker     = $plugin->root() . '/snippets/.stub';
			$pluginSnippetsDir = $plugin->root() . '/snippets';
			if (file_exists($snippetMarker) && is_dir($pluginSnippetsDir)) {
				if (strpos($packageName, 'kirbyblock-') === 0) {
					// kirbyblock-* → site/snippets/blocks/_pw<name>.php
					$snippetBlocksDir = kirby()->root('site') . '/snippets/blocks';
					if (!is_dir($snippetBlocksDir)) mkdir($snippetBlocksDir, 0777, true);
					$blockName   = str_replace('kirbyblock-', '', $packageName);
					$snippetName = 'pw' . strtolower($blockName);
					$snippetFile = $pluginSnippetsDir . '/index.php';
					if (file_exists($snippetFile)) {
						$stubSnippet   = $snippetBlocksDir . '/_' . $snippetName . '.php';
						$activeSnippet = $snippetBlocksDir . '/' . $snippetName . '.php';
						if (!file_exists($activeSnippet) && !file_exists($stubSnippet)) {
							$originalContent = file_get_contents($snippetFile);
							$originalContent = preg_replace('/^<\?php\s*\n?/', '', $originalContent, 1);
							$comment         = "<?php\n/* Remove the leading underscore from filename and start editing */\n\n";
							file_put_contents($stubSnippet, $comment . $originalContent);
						}
					}
				} elseif ($packageName === 'kirby-pagewizard') {
					// kirby-pagewizard → site/snippets/_*.php (flat)
					$projectSnippetsDir = kirby()->root('site') . '/snippets';
					if (!is_dir($projectSnippetsDir)) mkdir($projectSnippetsDir, 0777, true);
					$snippetFiles = glob($pluginSnippetsDir . '/*.php') ?: [];
					foreach ($snippetFiles as $snippetFile) {
						$snippetName   = basename($snippetFile);
						$stubSnippet   = $projectSnippetsDir . '/_' . $snippetName;
						$activeSnippet = $projectSnippetsDir . '/' . $snippetName;
						if (!file_exists($activeSnippet) && !file_exists($stubSnippet)) {
							$originalContent = file_get_contents($snippetFile);
							if (preg_match('/^<\?php/', $originalContent)) {
								$originalContent = preg_replace('/^<\?php\s*\n?/', '', $originalContent, 1);
								$comment         = "<?php\n/* Remove the leading underscore from filename and start editing */\n\n";
								file_put_contents($stubSnippet, $comment . $originalContent);
							} else {
								$comment = "<?php /* Remove the leading underscore from filename and start editing */ ?>\n";
								file_put_contents($stubSnippet, $comment . $originalContent);
							}
						}
					}
				}
			}

			// Generate template stubs (only if templates/.stub marker exists).
			$templateMarker     = $plugin->root() . '/templates/.stub';
			$pluginTemplatesDir = $plugin->root() . '/templates';
			if (file_exists($templateMarker) && is_dir($pluginTemplatesDir)) {
				$projectTemplatesDir = kirby()->root('site') . '/templates';
				if (!is_dir($projectTemplatesDir)) mkdir($projectTemplatesDir, 0777, true);
				$templateFiles = glob($pluginTemplatesDir . '/*.php') ?: [];
				foreach ($templateFiles as $templateFile) {
					$templateName   = basename($templateFile);
					$stubTemplate   = $projectTemplatesDir . '/_' . $templateName;
					$activeTemplate = $projectTemplatesDir . '/' . $templateName;
					if (!file_exists($activeTemplate) && !file_exists($stubTemplate)) {
						$originalContent = file_get_contents($templateFile);
						$originalContent = preg_replace('/^<\?php\s*\n?/', '', $originalContent, 1);
						$comment         = "<?php\n/* Remove the leading underscore from filename and start editing */\n\n";
						file_put_contents($stubTemplate, $comment . $originalContent);
					}
				}
			}
		}

		// Tailwind watcher — project-level snippets and templates.
		$watchers = [
			"@source '../../site/snippets';",
			"@source '../../site/templates';",
		];

		// Only code goes into tailwind.css. The CSS variables and @font-face
		// rules (everything else in $imports) are no longer part of the build:
		// pagewizard serves them at runtime as vars.css (varsUrl()), so Panel
		// edits need no rebuild – on a server without npm, too.
		$cssImports = array_values(array_filter($imports, function ($entry) {
			$trimmed = trim($entry);
			return str_starts_with($trimmed, '@import') || str_starts_with($trimmed, '@source')
				|| str_starts_with($trimmed, '/* Plugin:');
		}));

		// tailwind.css — static shell (code only)
		$tailwindNew =
			"/* This file is automatically generated by a hook, when \n" .
			"Kirby is in debug mode. Do not edit this file manually! */\n\n" .
			"/* TailwindCSS */\n@import 'tailwindcss';\n\n" .
			"@plugin 'tailwindcss-debug-screens' {\n\tclassName: \"debug-screens\";\n\tposition: \"bottom, left\";\n\tprefix: \"\";\n}\n\n" .
			"/* Tailwind Watcher */\n" . implode("\n", $watchers) . "\n" .
			implode("\n", $cssImports);
		if (!file_exists($outputFile) || file_get_contents($outputFile) !== $tailwindNew) {
			file_put_contents($outputFile, $tailwindNew);
		}
	}
}
