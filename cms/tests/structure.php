<?php
declare(strict_types=1);

require __DIR__ . '/Fixture.php';

$site = new Fixture();
$root = "$site->root/site";
$request = $site->request(...);
$start = $request(200);
$token = inputValue($start, 'csrf');
foreach (['settings/page/unknown', 'settings/site', 'settings/type/missing', 'defaults/type/missing', 'blueprint/content/work/missing'] as $target) {
	$request(404, "/panel?target=$target");
}
foreach (['site', 'page/projects/flowers', 'content/work/sample', 'type/work'] as $owner) {
	$type = $owner === 'type/work';
	$tabs = [
		'Fields' => $type ? "defaults/$owner" : $owner,
		'Blueprint' => $type ? "template/$owner" : "blueprint/$owner",
		'Settings' => $owner === 'site' ? 'settings' : "settings/$owner",
	];
	foreach ($tabs as $target) {
		$html = $request(200, "/panel?target=$target&lang=de");
		check(preg_match('~<nav class="modes"[^>]*>(.*?)</nav>~s', $html, $match) === 1, "Missing tabs for $target");
		foreach ($tabs as $label => $key) {
			$link = 'href="/panel?target=' . rawurlencode($key) . '&amp;lang=de" ';
			$link .= ($key === $target ? 'aria-current="page"' : '') . ">$label</a>";
			check(str_contains($match[1], $link), "Lost $label for $target");
		}
	}
}

$page = '/panel?target=settings/page/projects/flowers';
$path = "$root/pages/projects/flowers/config.php";
$original = require $path;
$values = [
	'csrf' => $token, 'action' => 'config', 'revision' => inputValue($request(200, $page), 'revision'),
	'en_slug' => 'flowers', 'de_slug' => 'blumen', 'data_format' => 'inherit', 'render_assets' => 'inline',
	'show_header' => '1', 'show_footer' => '0', 'caching' => '1', 'indexable' => '1',
];
$request(422, $page, ['de_slug' => '../bad'] + $values);
$request(422, $page, ['render_assets' => 'bad'] + $values);
check((require $path) === $original, 'Invalid page settings changed config');
$request(303, $page, $values);
$request(409, $page, $values);
$saved = require $path;
check(!$saved['show_footer'] && $saved['de_slug'] === 'blumen' && $saved['en_slug'] === 'flowers'
	&& $saved['template'] === $original['template'], 'Page settings did not preserve other keys');
check(count(glob("$site->root/storage/cms/revisions/*/pages/projects/flowers/config.php.bak")) === 1, 'Missing config backup');

$defaults = '/panel?target=defaults/type/work';
$work = "$root/content/work";
$entry = file_get_contents("$work/sample/en.txt");
$change = [
	'csrf' => $token, 'action' => 'values', 'revision' => inputValue($request(200, $defaults), 'revision'),
	'values' => ['Default title'],
];
$request(303, $defaults, $change);
$request(409, $defaults, $change);
check(str_contains(file_get_contents("$work/fields.txt"), 'Default title')
	&& file_get_contents("$work/sample/en.txt") === $entry, 'Shared fields overwrote entry content');
$settings = '/panel?target=settings/content/work/sample';
$data = ['csrf' => $token, 'action' => 'config', 'revision' => inputValue($request(200, $settings), 'revision')];
$request(422, $settings, $data + ['data_format' => 'inherit']);
$request(303, $settings, $data + ['data_format' => 'json']);
check((require "$work/config.php")['data_format'] === 'json' && !file_exists("$work/sample/config.php"), 'Incorrect content scope');
$request(200, '/panel?target=content/work/sample');
check(is_file("$work/sample/en.json") && is_file("$work/fields.json"), 'Content format did not sync');

$fonts = '/panel?target=fonts';
$dir = "$root/assets/fonts";
$post = ['csrf' => $token, 'action' => 'font'];
// Minimal SFNT directory for upload header checks.
$font = pack('Nnnnn', 65536, 1, 16, 0, 0) . 'head' . pack('NNN', 0, 28, 54) . str_repeat("\0", 54);
$request(422, $fonts, $post, uploads: ['Demo.php' => $font]);
$request(422, $fonts, $post, uploads: ['Demo.ttf' => 'not a font']);
$request(303, $fonts, $post, uploads: ['Demo.ttf' => $font]);
$request(422, $fonts, $post, uploads: ['Demo.ttf' => $font]);
$listing = $request(200, $fonts);
check(str_contains($listing, 'Demo.ttf') && file_get_contents("$dir/Demo.ttf") === $font, 'Font upload failed');
$url = '/panel/font?file=Demo.ttf';
check(str_ends_with($request(200, $url), $font), 'Font preview failed');
$request(404, $url, remote: '192.0.2.1');
$request(404, '/panel/font?file=../../settings.php');
symlink("$root/settings.php", "$dir/link.ttf");
$request(404, '/panel/font?file=link.ttf');
$edit = $post + ['file' => 'Demo.ttf', 'revision' => inputValue($listing, 'revision')];
$request(422, $fonts, $edit + ['name' => '../bad.ttf']);
$request(422, $fonts, $edit + ['name' => 'Demo.woff']);
$request(303, $fonts, $edit + ['name' => 'Sample.ttf']);
$edit['file'] = 'Sample.ttf';
$request(409, $fonts, $edit + ['archive' => '1']);
$edit['revision'] = inputValue($request(200, $fonts), 'revision');
$request(303, $fonts, $edit + ['archive' => '1']);
check(!is_file("$dir/Sample.ttf") && count(glob("$site->root/storage/cms/revisions/*/assets/fonts/Sample.ttf")) === 1, 'Missing archived font');
echo "Panel structure, settings, shared defaults and font checks passed.\n";
