<?php
declare(strict_types=1);

require __DIR__ . '/Fixture.php';

$site = new Fixture();
$request = $site->request(...);
$url = '/panel?target=settings&lang=de';
$file = "$site->root/site/settings.php";
file_put_contents($file, <<<'PROJECT'
<?php
return [
  'plugins' => ['cms' => ['format' => static fn($value) => strtoupper($value)]],
  'minify_code' => false,
];
PROJECT);
mkdir("$site->root/site/pages/art");
$token = inputValue($site->request(200), 'csrf');
foreach (['site', 'blueprint/site'] as $target) {
	check(str_contains($request(200, "/panel?target=$target"), 'href="/panel?target=settings&amp;lang=en"'), 'Missing settings tab');
}
check(!str_contains($request(200, '/panel?target=page/home'), 'href="/panel?target=settings&amp;'), 'Settings tab on ordinary page');
$html = $request(200, $url);
check(str_contains($html, 'site/settings.php') && str_contains($html, 'aria-current="page"')
	&& str_contains($html, 'target=preferences&amp;lang=de&amp;from=settings'), 'Missing site settings navigation');
check(str_contains($request(200, '/panel?target=project'), 'site/settings.php'), 'Old project bookmark lost');
check(str_contains($request(200, '/panel?target=settings&from=site'), '<h1>Preferences</h1>'), 'Old preferences bookmark lost');
$original = file_get_contents($file);
$form = [
	'csrf' => $token, 'action' => 'settings', 'revision' => inputValue($html, 'revision'),
	'supported_langs' => ['en', 'de'], 'default_lang' => 'en', 'add_languages' => '',
	'dev_mode' => '1', 'performance_monitor' => '1', 'caching' => '1', 'minify_code' => '0',
	'image_quality' => 'medium',
];
foreach (array_keys($form) as $key) {
	check(str_contains($html, 'name="' . $key . ($key === 'supported_langs' ? '[]' : '') . '"'), "Missing $key control");
}
$request(403, $url, ['csrf' => 'bad'] + $form);
$request(422, '/panel?target=site', $form);
file_put_contents("$site->root/site/pages/home/gif.php", '<section>Page template</section>');
foreach ([
	['add_languages' => 'gif'], ['add_languages' => 'art'],
	['supported_langs' => [['en']]], ['supported_langs' => ['en', 'en']], ['supported_langs' => ['de']],
	['add_languages' => '../fr'], ['add_languages' => 'template'], ['add_languages' => 'EN'],
	['add_languages' => ['fr']], ['default_lang' => 'de'], ['default_lang' => 'fr', 'confirm_languages' => '1'],
	['supported_langs' => ['en']], ['image_quality' => 'maximum'], ['caching' => 'true'],
	['dev_mode' => '0'], ['dev_mode' => '0', 'confirm_disable' => '1', 'add_languages' => 'fr'],
] as $bad) {
	$request(422, $url, $bad + $form);
}
$request(303, $url, $form);
check(file_get_contents($file) === $original && !glob("$site->root/storage/cms/revisions/*/settings.php.bak"), 'Invalid or unchanged form wrote settings');

$cache = "$site->root/storage/cache/pages";
if (!is_dir($cache)) mkdir($cache, 0700, true);
file_put_contents("$cache/old.html", 'stale');
$form = [
	'add_languages' => 'fr, PT-br', 'image_quality' => 'high', 'caching' => '0',
	'minify_code' => '1', 'performance_monitor' => '0', 'unrelated' => 'test',
] + $form;
check(str_contains($request(303, $url, $form), "Location: $url&done=settings"), 'Lost panel language');
$settings = require $file;
check($settings['supported_langs'] === ['en', 'de', 'fr', 'pt-br'] && $settings['image_quality'] === 'high'
	&& !$settings['caching'] && $settings['minify_code'] && !$settings['performance_monitor']
	&& $settings['dev_mode'] && !isset($settings['unrelated']), 'Settings did not persist correctly');
check($settings['plugins']['cms']['format']('test') === 'TEST', 'Lost plugin callback on settings save');
$copies = glob("$site->root/storage/cms/revisions/*/settings.php.bak");
check(count($copies) === 1 && file_get_contents($copies[0]) === $original && !file_exists("$cache/old.html"), 'Backup or cache invalidation failed');
check(!file_exists("$site->root/site/project.php"), 'Save recreated the old settings file');
$request(409, $url, $form);
$html = $request(200, $url);
check(str_contains($html, 'value="high" checked') && str_contains($html, 'value="pt-br"'), 'Incorrect saved controls');
$form = [
	'revision' => inputValue($html, 'revision'), 'supported_langs' => ['en', 'fr'],
	'add_languages' => '', 'default_lang' => 'fr', 'confirm_languages' => '1',
] + $form;
check(str_contains($request(303, $url, $form), 'Location: /panel?target=settings&lang=fr&done=settings'), 'Removed language in redirect');
check((require $file)['default_lang'] === 'fr', 'Default language was not changed');
$url = '/panel?target=settings';
$form['revision'] = inputValue($request(200, $url), 'revision');
$off = $request(303, $url, ['dev_mode' => '0', 'confirm_disable' => '1'] + $form);
check(preg_match('~^Location: /\r?$~m', $off) && (require $file)['dev_mode'] === false, 'Expected redirect to site after disabling panel');
echo "Site settings checks passed.\n";
