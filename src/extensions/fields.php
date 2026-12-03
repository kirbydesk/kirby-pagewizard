<?php

// Kirby 6: the field types as classes (helpers/fields/v6.php), "toggles"
// with "unless"
if (version_compare(Kirby::version(), '6', '>=')) {
	require_once __DIR__ . '/../helpers/fields/v6.php';
	return [
		'pwblocks'      => PwblocksField::class,
		'toggles'       => PwTogglesField::class,
		'pwoverlay'     => PwoverlayField::class,
		'pwchoice'      => PwchoiceField::class,
		'pwheadtoggles' => PwheadtogglesField::class,
		'pwbreakpoints' => PwbreakpointsField::class,
		'headline'      => PwheadlineField::class,
		'htmlheadline'  => PwhtmlheadlineField::class,
		'line'          => PwlineField::class,
		'pwtext'        => PwtextField::class,
		'pweditor'      => PweditorField::class,
		'pwalign'       => PwalignField::class,
		'pwicon'        => PwiconField::class,
		'pwsharedname'  => PwsharednameField::class,
	];
}

return [
	// the pages' blocks field: Kirby's own, as a type of its own
	'pwblocks' => PwblocksField::class,
	// the overlay's strength on an image: a range with a square in the
	// block's overlay colour (shown by the Project Wizard)
	'pwoverlay' => [
		'extends' => 'range',
		'props'   => [
			'block'  => fn (?string $block = null) => $block,
			// the colour's name in the block's values (cards: item-overlay)
			'swatch' => fn (string $swatch = 'item-overlay') => $swatch,
			// the block's own colour field for the custom variant (cards: cardoverlaycolor)
			'color'  => fn (?string $color = null) => $color === null ? null : strtolower($color),
		],
	],
	// a choice that is never empty: without a value (blocks from before the
	// field existed) its start value – shown, valid when required, saved
	// with the next save
	'pwchoice' => [
		'extends'  => 'toggles',
		'computed' => [
			'value' => function () {
				return $this->sanitizeOption($this->value) ?? $this->sanitizeOption($this->default) ?? '';
			},
		],
	],
	// a heading with its toggles on the right (a column's vertical position)
	'pwheadtoggles' => [
		'extends' => 'toggles',
		'props'   => [
			'class' => fn (?string $class = null) => $class,
		],
	],
	// a heading over values per screen size, with the sizes as pills
	'pwbreakpoints' => [
		'extends' => 'headline',
		'props'   => [
			'group' => fn (string $group = 'columns') => $group,
			// the heading and its rows gone while a field has this value
			'unless' => fn (?array $unless = null) => $unless,
		],
		// the help of each size (shown for the chosen pill instead of the
		// heading's own)
		'computed' => [
			'sizeHelps' => function () {
				$helps = [];
				foreach (['sm', 'md', 'lg', 'xl'] as $bp) {
					$helps[$bp] = $this->kirby()->kirbytext(\Kirby\Toolkit\I18n::translate('pw.headline.screen.' . $bp . '.help'));
				}
				return $helps;
			},
		],
	],
	'headline' => [
		'extends' => 'headline',
		'props' => [
			'class' => function (?string $class = null) {
				return $class;
			}
		]
	],
	'htmlheadline' => [
		'props' => [
			'label' => function ($label = null) {
				return $label;
			}
		]
	],
	'line' => [
		'extends' => 'line',
		'props' => [
			'class' => function (?string $class = null) {
				return $class;
			}
		]
	],
	'pwtext' => [
		'extends' => 'text',
		'props' => [
			'align' => function (?string $align = null) {
				return $align;
			},
			'level' => function (?string $level = null) {
				return $level;
			},
			'size' => function (?string $size = null) {
				return $size;
			},
			'textbackground' => function (?string $textbackground = null) {
				return $textbackground;
			},
			'blend' => function (?string $blend = null) {
				return $blend;
			},
			'multiline' => function (?string $multiline = null) {
				return $multiline;
			},
			'leadline' => function (?string $leadline = null) {
				return $leadline;
			},
			'leadlinestyle' => function (?string $leadlinestyle = null) {
				return $leadlinestyle;
			},
			// (form and style a tagline saved before had – set for all taglines then)
			'leadlineBefore' => function ($leadlineBefore = null) {
				return $leadlineBefore;
			},
			'flourish' => function (?string $flourish = null) {
				return $flourish;
			},
			'alignOptions' => function ($alignOptions = null) {
				return $alignOptions;
			},
			'levelOptions' => function ($levelOptions = null) {
				return $levelOptions;
			},
			'sizeOptions' => function ($sizeOptions = null) {
				return $sizeOptions;
			},
			'textbackgroundOptions' => function ($textbackgroundOptions = null) {
				return $textbackgroundOptions;
			},
			'blendOptions' => function ($blendOptions = null) {
				return $blendOptions;
			},
			'multilineOptions' => function ($multilineOptions = null) {
				return $multilineOptions;
			},
			'leadlineOptions' => function ($leadlineOptions = null) {
				return $leadlineOptions;
			},
			'leadlinestyleOptions' => function ($leadlinestyleOptions = null) {
				return $leadlinestyleOptions;
			},
			'flourishOptions' => function ($flourishOptions = null) {
				return $flourishOptions;
			}
		]
	],
	'pweditor' => [
		'extends' => 'text',
		'props' => [
			'value' => function (?string $value = null) {
				return $value;
			},
			'align' => function (?string $align = null) {
				return $align;
			},
			'size' => function (?string $size = null) {
				return $size;
			},
			'alignOptions' => function ($alignOptions = null) {
				return $alignOptions;
			},
			'sizeOptions' => function ($sizeOptions = null) {
				return $sizeOptions;
			},
			'defaultMode' => function (?string $defaultMode = null) {
				return $defaultMode;
			},
			'fieldHelp' => function (?string $fieldHelp = null) {
				return $fieldHelp;
			}
		]
	],
	'pwalign' => [
		'extends' => 'text',
		'props' => [
			'value' => function (string $value = 'left') {
				return $value;
			}
		]
	],
	'pwicon' => [
		'extends' => 'text',
		'props' => [
			'value' => function (?string $value = null) {
				return $value;
			}
		]
	],
	'pwsharedname' => [
		'extends' => 'text',
		'props' => [
			'value' => function (?string $value = null) {
				return $value;
			}
		]
	]
];
