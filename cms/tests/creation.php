<?php
declare(strict_types=1);

require __DIR__ . '/Fixture.php';

$site = new Fixture();
$root = $site->root;
$request = $site->request(...);
$token = inputValue($site->request(200), 'csrf');
$request(303, post: ['action' => 'template', 'slug' => 'story', 'csrf' => $token]);
$path = "$root/site/templates/story/blueprint.php";
$original = file_get_contents($path);
file_put_contents($path, "<?php return ['fields' => ['summary' => ['type' => 'bad']]];");
$page = ['action' => 'page', 'slug' => 'intro', 'title' => 'Intro', 'template' => 'story', 'csrf' => $token];
$request(422, post: $page);
check(!is_dir("$root/site/pages/intro"), 'Invalid blueprint left behind a page');
file_put_contents($path, $original);
// Fail the last write, after the folder, layout and language file exist.
$lock = "$root/storage/cms/templates.lock";
unlink($lock);
mkdir($lock);
$request(422, post: $page);
check(!file_exists("$root/site/pages/intro"), 'Final write failed without rolling back');
rmdir($lock);
$request(303, post: $page);
$uri = '/panel?target=page/intro';
$settings = $request(200, '/panel?target=settings/page/intro');
check(str_contains($settings, 'popovertarget="assign"'), 'Missing template assignment');
$edit = explode('<form popover id="assign"', $settings, 2)[1];
$assign = ['action' => 'assign', 'csrf' => $token, 'template' => 'unset', 'revision' => inputValue($edit, 'revision')];
$request(303, $uri, $assign);
$request(409, $uri, $assign);
check((require "$root/site/pages/intro/config.php")['template'] === 'unset', 'Assignment did not persist');
check(str_contains($request(200, $uri), 'title="text"'), 'Assignment hid existing fields');
$request(422, post: $page);
check(is_file("$root/site/pages/intro/template.php"), 'Duplicate page changed an existing folder');
$request(404, '/panel?target=page/missing');
$request(404, '/panel?target=blueprint/page/missing');
$request(404, '/panel?target=type/missing');
$request(200, '/panel?target=template/page/intro');
$request(200, '/panel?target=fields/global/story');
echo "Creation checks passed.\n";
