<?php return [

	/* -------------- Password Protection --------------*/
	'protected' => __DIR__ . '/../templates/protected.php',

	/* -------------- Project Templates --------------*/
	// (also every page whose template is unknown, e.g. "subarticle" of old)
	'default' => __DIR__ . '/../../templates/default.php',
	'article' => __DIR__ . '/../../templates/article.php',
	'category' => __DIR__ . '/../../templates/category.php',
	'subcategory' => __DIR__ . '/../../templates/subcategory.php',
	'error' => __DIR__ . '/../../templates/error.php',
	'home' => __DIR__ . '/../../templates/home.php'
];