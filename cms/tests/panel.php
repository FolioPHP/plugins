<?php
declare(strict_types=1);

require __DIR__ . '/Fixture.php';

$site = new Fixture();
$root = $site->root;
$request = $site->request(...);

$preview = '/panel/preview?item=work/sample';
$request(404, host: 'example.org');
$request(404, remote: '192.0.2.1');
$request(404, post: ['action' => 'save'], remote: '192.0.2.1');
check(!file_exists("$root/storage/cms"), 'Remote request reached panel storage');
$editor = $request(200);
check(str_contains($editor, 'path=/panel; HttpOnly; SameSite=Strict'), 'Unexpected session cookie settings');
check(str_contains($editor, 'id="editor"') && !str_contains($editor, 'type="password"'), 'Expected direct editor access');
check(!file_exists("$root/site/pages/home/blueprint.php"), 'GET created a blueprint');
$token = inputValue($editor, 'csrf');
$request(403, post: ['action' => 'save']);
$request(403, post: ['csrf' => 'wrong']);
$request(403, post: ['csrf' => [$token]]);
$request(422, post: ['csrf' => $token, 'action' => 'login']);
$request(405, '/panel?target=preferences', ['csrf' => $token]);
$nav = explode('</nav>', explode('<nav id="navigation"', $editor, 2)[1], 2)[0];
check(!preg_match('/<details[^>]*\bopen\b/', $nav), 'Sidebar should start collapsed');
foreach (['assets', 'pages', 'page/projects', 'page/projects/flowers', 'types', 'type/work', 'templates'] as $branch) {
	check(str_contains($nav, 'data-branch="' . $branch . '"'), "Missing sidebar branch $branch");
}
$parent = $request(200, '/panel?target=page/projects/flowers');
check(str_contains($parent, 'class="children"') && str_contains($parent, 'Child pages <small>1</small>'), 'Missing child pages panel');
check(str_contains($parent, 'data-parent="projects/flowers"'), 'Missing child-page shortcut');
$new = "$root/site/pages/untouched";
mkdir($new);
$preferencesPage = $request(200, '/panel?target=preferences');
check(!file_exists("$new/blueprint.php"), 'Preferences request scaffolded content');
rmdir($new);
check(str_contains($preferencesPage, '<h1>Preferences</h1>') && !str_contains($preferencesPage, '<aside>') && !str_contains($preferencesPage, '<form popover'), 'Preferences should use the entire panel');
check(!str_contains($preferencesPage, 'value="logout"') && str_contains($preferencesPage, 'href="/panel?target=site&amp;lang='), 'Missing preferences toolbar actions');
$fields = $request(200, '/panel?target=blueprint/page/projects/flowers&lang=de');
$origin = 'blueprint%2Fpage%2Fprojects%2Fflowers';
$preferences = "/panel?target=preferences&lang=de&from=$origin";
check(str_contains($fields, 'href="' . htmlspecialchars($preferences) . '"'), 'Preferences link lost the current tab');
check(str_contains($request(200, $preferences), 'href="/panel?target=' . $origin . '&amp;lang=de"'), 'Back to editor lost the current tab or language');
check(!str_contains($preferencesPage, 'name="fields"'), 'Obsolete field info preference');
check(str_contains($preferencesPage, 'name="exclusive"') && str_contains($preferencesPage, 'name="theme"'), 'Missing interface controls');
check(str_contains($preferencesPage, '<select name="style">') && str_contains($preferencesPage, '<option value="default">Default</option>'), 'Missing default style');
if (is_file(dirname(__DIR__) . '/assets/themes/editorial.css')) {
	check(str_contains($preferencesPage, '<option value="editorial">Editorial</option>'), 'Missing Editorial style');
	foreach ([$editor, $preferencesPage] as $screen) {
		check(preg_match("/style-src 'nonce-([a-f0-9]+)'/", $screen, $policy) === 1, 'Missing style policy');
		check(str_contains($screen, '<style nonce="' . $policy[1] . '" data-style="editorial" media="not all">'), 'Style must be authorized and initially inactive');
	}
}
check(str_contains($editor, '<h1>Site</h1>') && str_contains($editor, 'title="author"'), 'Expected Site fields at /panel');
$editor = $request(200, '/panel?target=page/home');
check(preg_match('~/panel/media\?id=[a-f0-9]+~', $editor, $media) === 1, 'Missing media URL');
check(str_contains($request(200, $media[0]), '<svg>'), 'Missing private image');
check(str_contains($request(200, $preview), 'Private preview'), 'Missing preview');
$site->cookie = '';
$request(403, post: ['csrf' => $token]);
$request(404, $media[0]);
$request(200, $preview);
foreach ([$preview, $media[0]] as $uri) {
	$request(404, $uri, host: 'example.org');
	$request(404, $uri, remote: '192.0.2.1');
}
$request(200, host: '[::1]:8000', remote: '::1');
check(!glob("$root/storage/cms/*.sqlite"), 'Unexpected database');
$request(200, '/'); // Let Folio create the public error page before production checks.
$site->cli('dev', 'off');
foreach (['/panel', $preview, $media[0]] as $uri) $request(404, $uri);
$request(404, post: ['action' => 'save']);
echo "Local access and navigation checks passed.\n";
