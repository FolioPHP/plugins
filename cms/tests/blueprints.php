<?php
declare(strict_types=1);

require __DIR__ . '/Fixture.php';

$site = new Fixture();
$root = $site->root;
$request = $site->request(...);
$siteFile = "$root/site/blueprint.php";
file_put_contents("$root/site/en.txt", "title: Studio\n-------\ntagline: Design\n-------");
file_put_contents("$root/site/de.txt", "tagline: Erste Zeile\nZweite Zeile\n-------");
$token = inputValue($request(200, '/panel?target=site&lang=de'), 'csrf');
$fields = (require $siteFile)['fields'];
check($fields['tagline']['type'] === 'text' && $fields['description']['type'] === 'textarea', 'Missing default-language site controls');
unlink($siteFile);
check(str_contains($site->cli('cms.blueprints'), 'Created '), 'Blueprint command failed');
check((require $siteFile)['fields'] === $fields, 'CLI and panel generated different site blueprints');
file_put_contents($siteFile, "<?php return ['tagline' => ['type' => 'textarea', 'rows' => 6]];");
$custom = file_get_contents($siteFile);
$request(200, '/panel?target=site');
check(str_contains($site->cli('cms.blueprints'), 'Created 0 '), 'Blueprint command was not idempotent');
check(file_get_contents($siteFile) === $custom, 'Existing site blueprint overwritten');
$work = "$root/site/content/work";
$blueprint = "$work/blueprint.php";
$entry = '/panel?target=content/work/sample';
$template = '/panel?target=template/type/work';
check(is_file($blueprint) && !file_exists("$work/sample/blueprint.php"), 'Expected a single type blueprint');
check(is_file("$root/site/pages/projects/flowers/blueprint.php"), 'Missing page blueprint');
check(!file_exists("$root/site/pages/blueprint.php"), 'Created a duplicate site blueprint in pages');
check(str_contains($request(200, '/panel?target=blueprint/page/projects/flowers'), 'name="settings[0][type]"'), 'Missing page field settings');
$original = file_get_contents($blueprint);
$typeForm = $request(200, $template);
check($original === file_get_contents($blueprint), 'Scaffolding modified an existing blueprint');
check(str_contains($typeForm, 'name="cover" value=""'), 'Missing optional cover setting');

// Only direct images count, even when an entry has several files with the same logical name.
$sample = "$work/sample";
if (!is_dir("$sample/behind")) mkdir("$sample/behind");
ob_start();
imagepng(imagecreatetruecolor(4, 4));
$image = ob_get_clean();
file_put_contents("$sample/01_one.png", $image);
file_put_contents("$sample/one.png", $image);
file_put_contents("$sample/behind/gallery.png", $image);
symlink("$sample/one.png", "$sample/link.png");
$coverSettings = [
	'csrf' => $token, 'action' => 'defaults', 'revision' => inputValue($typeForm, 'revision'),
	'settings' => [['type' => 'text', 'default' => 'work']],
];
foreach (['one.jpg', '../one', '01_', str_repeat('a', 121), ['one']] as $invalidCover) {
	$request(422, $template, ['cover' => $invalidCover] + $coverSettings);
}
check(file_get_contents($blueprint) === $original, 'Invalid cover changed the blueprint');
$request(303, $template, ['cover' => ' one '] + $coverSettings);
$request(409, $template, ['cover' => 'stale'] + $coverSettings);
$typeForm = $request(200, $template);
check(str_contains($typeForm, 'name="cover" value="one"'), 'Cover did not persist');
check(preg_match('/data-counts="([^"]+)"/', $typeForm, $counts) === 1, 'Missing cover counts');
$counts = json_decode(html_entity_decode($counts[1]), true, flags: JSON_THROW_ON_ERROR);
check($counts === ['total' => 1, 'covered' => 1, 'matches' => ['one' => ['count' => 1, 'retained' => 1]]], 'Incorrect cover counts');
$collection = '/panel?target=type/work';
$newEntry = ['csrf' => $token, 'action' => 'entry', 'title' => 'Second', 'slug' => 'second'];
$request(422, $collection, $newEntry);
$request(303, $collection, $newEntry, uploads: ['photo.png' => $image]);
check(is_file("$work/second/one.png"), 'Cover upload did not use the configured name');
$coverSettings['revision'] = inputValue($typeForm, 'revision');
$request(303, $template, ['cover' => 'other'] + $coverSettings);
check((require $blueprint)['cover'] === 'other' && is_file("$sample/one.png"), 'Changing cover moved a file');
check(substr_count($request(200, $collection), '<img loading="lazy" src="/panel/media') === 2, 'Missing fallback thumbnails');
$coverSettings['revision'] = inputValue($request(200, $template), 'revision');
$request(303, $template, ['cover' => ''] + $coverSettings);
check(!array_key_exists('cover', require $blueprint), 'Clearing the cover must remove the setting');
$request(303, $collection, ['slug' => 'third'] + $newEntry);

$definition = require $blueprint;
$definition['fields']['event_date'] = ['type' => 'date'];
$definition['fields']['info'] = ['type' => 'json'];
file_put_contents($blueprint, '<?php return ' . var_export($definition, true) . ';');
$record = $request(200, $entry);
$schema = [
	'csrf' => $token, 'action' => 'defaults', 'revision' => inputValue($request(200, $template), 'revision'),
	'settings' => [
		['type' => 'text', 'required' => 'on', 'label' => 'Project name', 'default' => 'work'],
		['type' => 'date', 'width' => '1/2', 'default' => ''],
		['type' => 'json', 'rows' => '7', 'default' => ''],
	],
	'key' => 'genre', 'type' => 'select', 'options' => "still\nabstract", 'initial' => 'still',
];
$request(422, $template, ['options' => "still\nstill"] + $schema);
$request(303, $template, $schema);
$saved = file_get_contents($blueprint);
$request(409, $template, $schema);
check($saved === file_get_contents($blueprint), 'Stale save changed the blueprint');
check(str_contains(file_get_contents("$work/fields.txt"), 'genre: still'), 'Missing template default');
$save = ['csrf' => $token, 'version' => inputValue($record, 'version'), 'values' => ['Project', '', '', 'abstract']];
$request(409, $entry, $save);
$record = $request(200, $entry);
foreach (['Project name', 'class="half"', 'rows="7"', 'value="abstract"'] as $control) {
	check(str_contains($record, $control), "Missing control $control");
}
$save['version'] = inputValue($record, 'version');
$request(422, $entry, ['values' => ['', '', '', 'still']] + $save);
$request(422, $entry, ['values' => ['Project', '', '', 'unlisted']] + $save);
$request(303, $entry, ['key' => 'price', 'type' => 'number', 'initial' => '42'] + $save);
$saved = file_get_contents("$sample/en.txt");
foreach (['title: Project', 'genre: abstract', 'price: 42'] as $field) {
	check(str_contains($saved, $field), "Missing saved field $field");
}
check((require $blueprint)['fields']['price']['type'] === 'number', 'Custom type missing from blueprint');
check(str_contains($request(200, "$entry&lang=de"), 'type="number"'), 'Custom field must be available across languages');

$request(303, '/panel', ['csrf' => $token, 'action' => 'type', 'slug' => 'articles', 'fields' => 'description, author']);
check((require "$root/site/content/articles/blueprint.php")['fields']['description']['type'] === 'textarea', 'Missing new type blueprint');
$request(303, '/panel', ['csrf' => $token, 'action' => 'template', 'slug' => 'story']);
check(is_file("$root/site/templates/story/blueprint.php"), 'Missing new template blueprint');
$request(303, '/panel', ['csrf' => $token, 'action' => 'page', 'slug' => 'intro', 'title' => 'Intro', 'template' => 'story']);
check(is_file("$root/site/pages/intro/blueprint.php"), 'Missing new page blueprint');
check(str_contains($request(200, '/panel?target=page/intro'), 'title="text"'), 'Missing inherited field');

// Both modes keep the current page and language. Only the local blueprint should change.
$intro = '/panel?target=page/intro&lang=de';
$introFields = '/panel?target=blueprint/page/intro&lang=de';
$templateFile = "$root/site/templates/story/blueprint.php";
$before = file_get_contents($templateFile);
$modes = static function (string $html): string {
	check(preg_match('~<nav class="modes"[^>]*>(.*?)</nav>~s', $html, $match) === 1, 'Missing editor tabs');
	check(substr_count($match[1], 'aria-current="page"') === 1, 'Expected one active editor tab');
	return $match[1];
};
foreach (['page/intro', 'page/projects/flowers', 'site'] as $key) {
	$contentHref = '/panel?target=' . rawurlencode($key) . '&amp;lang=de';
	$fieldsHref = '/panel?target=blueprint%2F' . rawurlencode($key) . '&amp;lang=de';
	foreach ([$contentHref, $fieldsHref] as $active) {
		$links = $modes($request(200, html_entity_decode($active)));
		check(!str_contains($links, 'target=images'), 'Images should only appear in the sidebar');
		check(str_contains($links, $contentHref) && str_contains($links, $fieldsHref), 'Editor tab lost the current record or language');
		check(str_contains($links, $active . '" aria-current="page"'), 'Incorrect editor mode');
	}
}
$pageForm = $request(200, $introFields);
check(str_contains($pageForm, 'template%2Fglobal%2Fstory&amp;lang=de&amp;field=text#field-text'), 'Missing shared field shortcut');
$sharedForm = $request(200, '/panel?target=template/global/story&lang=de&field=text');
check(!str_contains($pageForm . $sharedForm, 'name="cover"'), 'Cover setting outside a content type');
check(preg_match('~<details open>\s*<summary id="field-text">~', $sharedForm) === 1, 'Expected the selected template field to open');
$pageSettings = [
	'csrf' => $token, 'action' => 'defaults', 'revision' => inputValue($pageForm, 'revision'),
	'settings' => [['type' => 'date', 'label' => 'Release date', 'width' => '1/2']],
	'key' => 'deadline', 'type' => 'date',
];
$request(422, $introFields, ['key' => 'text'] + $pageSettings);
$redirect = $request(303, $introFields, $pageSettings);
check(str_contains($redirect, 'Location: /panel?target=blueprint%2Fpage%2Fintro&lang=de&done=defaults'), 'Saving changed the selected tab');
$request(409, $introFields, $pageSettings);
foreach ([$intro, '/panel?target=page/intro&lang=en'] as $uri) {
	$html = $request(200, $uri);
	check(str_contains($html, 'Release date') && str_contains($html, 'type="date"') && str_contains($html, 'title="deadline"'), 'Page fields missing from content');
	check(str_contains($html, 'Update this value to match the date field'), 'Expected a warning for the existing publication timestamp');
}
check(file_get_contents($templateFile) === $before, 'Page field edit changed the shared template');

// A field can opt in, return to plain text, or change type with the checkbox still checked.
$settings = ['csrf' => $token, 'action' => 'defaults', 'settings' => $pageSettings['settings'] + [1 => ['type' => 'date']]];
$form = $request(200, $introFields);
$request(303, $introFields, $settings + [
	'revision' => inputValue($form, 'revision'), 'key' => 'bio', 'type' => 'textarea', 'richtext' => 'on',
]);
$form = $request(200, $introFields);
check(str_contains($form, 'name="settings[2][richtext]" type="checkbox" checked'), 'Rich text checkbox did not persist');
check(str_contains($request(200, $intro), 'contenteditable="true"'), 'Missing visual editor');
foreach ([['type' => 'textarea'], ['type' => 'textarea', 'richtext' => 'on'], ['type' => 'text', 'richtext' => 'on']] as $row) {
	$settings['settings'][2] = $row;
	$request(303, $introFields, $settings + ['revision' => inputValue($form, 'revision')]);
	$form = $request(200, $introFields);
	$enabled = $row['type'] === 'textarea' && isset($row['richtext']);
	$bio = (require "$root/site/pages/intro/blueprint.php")['fields']['bio'];
	check(($bio['richtext'] ?? false) === $enabled, 'Incorrect rich text setting');
	check(str_contains($request(200, $intro), 'contenteditable="true"') === $enabled, 'Incorrect editor');
}
echo "Blueprint checks passed.\n";
