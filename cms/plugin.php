<?php
declare(strict_types=1);

use Framework\Core\Config;
use Plugins\Cms\Content\Blueprint;
use Plugins\Cms\Content\Templates;
use Plugins\Cms\Http\Panel;

$plugin = [
	'helpers' => ['render' => [Templates::class, 'render']],
];
if (!Config::get()->isDevMode) {
	return $plugin;
}

return $plugin + [
	'hooks' => PHP_SAPI === 'cli' ? [] : [
		'pages.loaded' => [Blueprint::class, 'createSite'],
	],
	'commands' => [
		'blueprints' => [Blueprint::class, 'command'],
	],
	'routes' => [
		'GET /panel' => [Panel::class, 'handle'],
		'GET /panel/font' => [Panel::class, 'font'],
		'GET /panel/media' => [Panel::class, 'image'],
		'GET /panel/preview' => [Panel::class, 'preview'],
		'POST /panel' => [Panel::class, 'handle'],
	],
];
