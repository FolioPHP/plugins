<?php
declare(strict_types=1);

use Framework\Core\Config;
use Plugins\Cms\Content\Revisions;

require __DIR__ . '/Fixture.php';

$site = new Fixture();
$root = $site->root;
$home = "$root/site/pages/home";
file_put_contents("$home/blueprint.php", "<?php return ['title'=>['type'=>'text'], 'price'=>['type'=>'number']];");
file_put_contents("$home/en.txt", "title: Original\n-------\n_price: 10\n-------\nhidden: keep\n-------");
$homeUrl = '/panel?target=page/home';
$editor = $site->request(200, $homeUrl);
$token = inputValue($editor, 'csrf');
$save = [
	'csrf' => $token, 'version' => inputValue($editor, 'version'), 'values' => ['Updated', '20'],
];
$before = file_get_contents("$home/en.txt");
$cache = "$root/storage/cache/pages";
if (!is_dir($cache)) mkdir($cache, 0700, true);
file_put_contents("$cache/test.html", 'stale');
$site->request(422, $homeUrl, ['values' => ['Bad', 'oops']] + $save);
$site->request(422, $homeUrl, ['key' => 'bad', 'type' => 'textarea', 'initial' => "bad\n-------\ntext"] + $save);
check(file_get_contents("$home/en.txt") === $before && is_file("$cache/test.html"), 'Invalid input changed files');
$site->request(303, $homeUrl, $save);
check(!file_exists("$cache/test.html"), 'Saved content left stale HTML');
$after = file_get_contents("$home/en.txt");
foreach (['title: Updated', '_price: 20', 'hidden: keep'] as $field) {
	check(str_contains($after, $field), "Missing field $field");
}
$backups = glob("$root/storage/cms/revisions/*/pages/home/en.txt.bak");
check(count($backups) === 1 && file_get_contents($backups[0]) === $before, 'Lost original content');
$site->request(409, $homeUrl, ['values' => ['Stale', '30']] + $save);
check(file_get_contents("$home/en.txt") === $after, 'Stale write succeeded');

$uri = $homeUrl . '&lang=de';
$translated = $site->request(200, $uri);
check(str_contains($translated, 'Edit shared fields (price)') && !str_contains($translated, 'name="values[1]"'), 'Shared field editable in translation');
$add = [
	'csrf' => $token, 'version' => inputValue($translated, 'version'), 'values' => ['Neu'],
	'key' => 'caption', 'type' => 'text', 'initial' => 'Foto',
];
$site->request(422, $uri, ['key' => '_caption'] + $add);
check(!str_contains(file_get_contents("$home/blueprint.php"), 'caption'), 'Failed addition changed blueprint');
file_put_contents("$home/en.txt", str_replace('hidden: keep', 'hidden: manual', $after));
$site->request(409, $uri, $add);
$add['version'] = inputValue($site->request(200, $uri), 'version');
$site->request(303, $uri, $add);
check(str_contains($site->request(200, $uri), 'value="Foto"'), 'New translation lost during sync');
$english = file_get_contents("$home/en.txt");
$german = file_get_contents("$home/de.txt");
check(str_contains($english, 'caption: ') && !str_contains($english, 'Foto') && str_contains($english, 'hidden: manual'), 'Default language damaged');
check(str_contains($german, 'title: Neu') && str_contains($german, 'caption: Foto') && !str_contains($german, 'price:'), 'Translation saved incorrectly');
check(isset((require "$home/blueprint.php")['fields']['caption']), 'Missing field definition');
check(!glob("$root/storage/cms/*.sqlite"), 'Unexpected database');

$uri = '/panel?target=site&lang=de';
$form = $site->request(200, $uri);
$original = file_get_contents("$root/site/en.txt");
check(preg_match('~title="description">\s*Description\s*</span>\s*<textarea name="values\[2\]"~', $form) === 1, 'Expected a plain label and textarea for the site description');
$save = [
	'csrf' => $token, 'version' => inputValue($form, 'version'), 'values' => ['Atelier', 'Autor', 'Beschreibung'],
];
$site->request(303, $uri, $save);
check(str_contains(file_get_contents("$root/site/de.txt"), 'title: Atelier')
	&& file_get_contents("$root/site/en.txt") === $original, 'Incorrect site translation');
check(is_file("$root/site/blueprint.php") && !file_exists("$root/site/pages/de.txt")
	&& !file_exists("$root/site/pages/blueprint.php"), 'Site files in the wrong directory');
check(count(glob("$root/storage/cms/revisions/*/de.txt.bak")) === 1, 'Missing site backup');
$site->request(409, $uri, $save);
$save['version'] = inputValue($site->request(200, $uri), 'version');
$site->request(303, $uri, $save + ['key' => 'tagline', 'type' => 'text', 'initial' => 'Hallo']);
check(isset((require "$root/site/blueprint.php")['fields']['tagline'])
	&& str_contains($site->request(200, $uri), 'value="Hallo"'), 'Custom site field did not persist');

// A failure after the first write must restore the exact original bytes.
$framework = frameworkPath();
require "$framework/App/Core/Config.php";
require "$framework/App/Core/Store.php";
require dirname(__DIR__) . '/Content/Revisions.php';
Config::initialize([
	'website' => $root, 'storage' => "$root/storage", 'framework' => $framework,
	'site' => "$root/site", 'public' => "$root/public",
]);
$files = ["$home/en.txt" => ['title' => 'Temporary'], "$home/invalid.json" => ['value' => "\xff"]];
$revision = Revisions::revision(...array_keys($files));
try {
	Revisions::saveFiles($files, $revision);
	throw new RuntimeException('Invalid JSON was written');
} catch (JsonException) {
	check(file_get_contents("$home/en.txt") === $english && !file_exists("$home/invalid.json"), 'Partial save survived rollback');
}
echo "Direct file save, conflict and rollback checks passed.\n";
