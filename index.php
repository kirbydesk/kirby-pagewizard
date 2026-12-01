<?php

/* -------------- Helpers --------------*/
require_once __DIR__ . '/src/helpers/blocks/config.php';
require_once __DIR__ . '/src/helpers/blocks/grid.php';
require_once __DIR__ . '/src/helpers/blocks/layout.php';
require_once __DIR__ . '/src/helpers/blocks/style.php';
require_once __DIR__ . '/src/helpers/blocks/settings.php';
require_once __DIR__ . '/src/helpers/blocks/editor.php';
require_once __DIR__ . '/src/helpers/blocks/snippet.php';
require_once __DIR__ . '/src/helpers/blocks/blueprint.php';
require_once __DIR__ . '/src/helpers/breadcrumb.php';
require_once __DIR__ . '/src/helpers/scripts.php';
require_once __DIR__ . '/src/helpers/secrets.php';
require_once __DIR__ . '/src/helpers/favicon.php';
require_once __DIR__ . '/src/helpers/meta.php';
require_once __DIR__ . '/src/helpers/fields/pwblocks.php';

Kirby::plugin('kirbydesk/kirby-pagewizard', [
	/* -------------- Options --------------*/
	'options' => [
		'reloadOnSave' => false,
	],
	/* -------------- Extensions --------------*/
	'api'						=> require_once 'src/extensions/api.php',
	'routes'				=> require_once 'src/extensions/routes.php',
  'areas' 				=> require_once 'src/extensions/areas.php',
	'blueprints'		=> require_once 'src/extensions/blueprints.php',
	'fields'				=> require_once 'src/extensions/fields.php',
	'hooks'					=> require_once 'src/extensions/hooks.php',
	'snippets'			=> require_once 'src/extensions/snippets.php',
	'templates'			=> require_once 'src/extensions/templates.php',
  'translations' 	=> require_once 'src/extensions/translations.php',
	/* -------------- Page methods --------------*/
	// the automatic title and description (placeholders of the page's fields
	// under "Properties")
	'pageMethods'		=> [
		'pwMetaTitle'       => function () { return pwMeta::autoTitle($this); },
		'pwMetaDescription' => function () { return pwMeta::autoDescription($this); },
	],
]);