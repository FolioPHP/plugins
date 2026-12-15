<?php
declare(strict_types=1);

require __DIR__ . '/Fixture.php';

$site = new Fixture();
$root = $site->root;
$request = $site->request(...);
$token = inputValue($site->request(200), 'csrf');
$site->cli('cms.blueprints');
$images = "$root/site/assets/images";
if (!is_dir($images)) mkdir($images, 0700, true);
$tab = '/panel?target=images&lang=de';
$home = '/panel?target=page/home';
$item = '/panel?target=content/work/sample';

$mediaPost = static function (string $uri, string $action, array $fields = []) use ($token, $request): array {
	$html = $request(200, $uri);
	check(preg_match('~<form popover id="' . $action . '".*?</form>~s', $html, $form) === 1, "Missing $action form");
	return ['csrf' => $token, 'action' => $action, 'media_revision' => inputValue($form[0], 'media_revision')] + $fields;
};
$gallery = $mediaPost($tab, 'gallery', ['name' => 'drawings']);
$request(403, $tab, ['csrf' => 'invalid'] + $gallery);
$request(422, $tab, ['name' => '../outside'] + $gallery);
$request(303, $tab, $gallery);
$request(409, $tab, $gallery);
check(is_dir("$images/drawings"), 'Missing new gallery');
$upload = $mediaPost($tab, 'upload');
ob_start();
imagepng(imagecreatetruecolor(8, 6));
$png = ob_get_clean();
$request(422, $tab, $upload, uploads: ['valid.png' => $png, 'bad.png' => 'invalid']);
check(!is_file("$images/valid.png"), 'Partial upload');
$request(303, $tab, $upload, uploads: ['01_first.png' => $png, 'second.png' => $png]);
$request(422, $tab, $mediaPost($tab, 'upload'), uploads: ['02_FIRST.png' => $png]);
file_put_contents("$images/en.txt", "first: First image\n-------\nsecond: [other]\n-------");
file_put_contents("$images/de.txt", "first: Erstes Bild\n-------");
file_put_contents("$images/drawings/config.php", "<?php return ['data_format' => 'json'];");
symlink("$images/second.png", "$images/link.png");
symlink("$images/drawings", "$images/symlink");
$view = $request(200, $tab);
check(str_contains($view, 'href="/panel?target=images&amp;lang=de" aria-current="page"'), 'Missing active sidebar Images link');
check(!str_contains($view, '<nav class="modes"') && str_contains($view, 'popovertarget="gallery"'), 'Expected standalone image library controls');
$site = $request(200, '/panel?target=site&lang=de');
check(str_contains($site, 'data-branch="pages"') && str_contains($site, 'href="/panel?target=images&amp;lang=de"'), 'Missing sidebar Pages or Images');
check(!str_contains($site, 'class="children"') && !str_contains($site, 'class="editor-sidebar'), 'Unexpected right panel in Site settings');
foreach (['id="media"', 'id="upload"', 'name="media_revision"', 'data-gallery="drawings"'] as $control) {
	check(!str_contains($site, $control), "Duplicate image library in Site settings ($control)");
}
foreach ([$home, $item] as $editorUrl) {
	check(str_contains($request(200, $editorUrl), 'id="media"'), 'Missing editor image browser');
}
foreach (['<h1>Images</h1>', '<li data-gallery="drawings" hidden>', '<section data-gallery="drawings">', 'data-alt="Erstes Bild"', '8 × 6', 'aria-label="Filter images"'] as $label) {
	check(str_contains($view, $label), "Missing image control $label");
}
check(!str_contains($view, 'id="editor"') && !str_contains($view, 'link.png') && !str_contains($view, 'data-gallery="symlink"'), 'Unexpected library content');
$request(422, $tab, $mediaPost($tab, 'upload', ['gallery' => 'symlink']), uploads: ['blocked.png' => $png]);
$move = $mediaPost($tab, 'image', [
	'file' => '01_first.png', 'name' => '02_new', 'destination' => 'drawings', 'alt' => 'Skizze',
]);
$request(422, $tab, ['file' => 'link.png'] + $move);
$request(422, $tab, ['name' => '../outside'] + $move);
$request(422, $tab, ['destination' => '', 'name' => '03_SECOND'] + $move);
$request(422, $tab, ['destination' => 'symlink'] + $move);
$request(422, $tab, ['alt' => "text\n-------\nsecond: changed"] + $move);
$redirect = $request(303, $tab, $move);
check(str_contains($redirect, 'target=images&lang=de&done=image'), 'Lost library tab');
check(is_file("$images/drawings/02_new.png") && !file_exists("$images/01_first.png"), 'Move failed');
foreach (['en' => 'First image', 'de' => 'Skizze'] as $lang => $alt) {
	check(json_decode(file_get_contents("$images/drawings/$lang.json"), true) === ['new' => $alt], 'Lost translated alt text');
}
check(str_contains(file_get_contents("$images/en.txt"), 'second: [other]'), 'Changed unrelated alt text');
$rename = $mediaPost($tab, 'gallery', ['gallery' => 'drawings', 'name' => 'sketches']);
$request(422, $tab, ['archive' => '1'] + $rename);
$stale = $mediaPost($tab, 'upload', ['gallery' => 'drawings']);
$request(303, $tab, $rename);
$request(409, $tab, $stale, uploads: ['stale.png' => $png]);
check(!is_dir("$images/drawings"), 'A stale upload recreated a renamed gallery');
$request(303, $tab, $mediaPost($tab, 'image', ['file' => '02_new.png', 'gallery' => 'sketches', 'archive' => '1']));
check((bool)glob("$root/storage/cms/revisions/*/assets/images/sketches/02_new.png"), 'Archived image not recoverable');
$request(303, $tab, $mediaPost($tab, 'gallery', ['gallery' => 'sketches', 'archive' => '1']));
check(!is_dir("$images/sketches"), 'Empty gallery was not archived');

// There is deliberately no gallery form on pages.
$request(422, $home, ['action' => 'gallery', 'name' => 'child'] + $mediaPost($home, 'upload'));
$request(422, $home, $mediaPost($home, 'upload', ['gallery' => 'child']), uploads: ['blocked.png' => $png]);
$request(303, $home, $mediaPost($home, 'image', ['file' => 'icon.svg', 'name' => 'mark']));
check(is_file("$root/site/pages/home/mark.svg"), 'Page image not renamed');
$request(303, $item, $mediaPost($item, 'upload', ['gallery' => 'behind']), uploads: ['one.png' => $png]);
$request(303, $item, $mediaPost($item, 'image', ['file' => 'one.png', 'gallery' => 'behind', 'destination' => '', 'name' => 'one']));
check(is_file("$root/site/content/work/sample/one.png"), 'Entry move failed');
check(str_contains($request(200, '/panel?target=type/work'), '1 image') && str_contains($request(200, $item), 'data-gallery="behind"'), 'Entry media summary missing');

$blueprint = "$root/site/content/work/blueprint.php";
$original = file_get_contents($blueprint);
file_put_contents($blueprint, "<?php return ['cover' => 'one', 'fields' => []];");
$cover = $mediaPost($item, 'image', ['file' => 'one.png', 'name' => 'one']);
$request(422, $item, ['archive' => '1'] + $cover);
$request(422, $item, ['destination' => 'behind'] + $cover, uploads: ['new.png' => $png]);
ob_start();
imagejpeg(imagecreatetruecolor(5, 5));
$jpeg = ob_get_clean();
$request(422, $item, $cover, uploads: ['wrong.png' => $jpeg]);
ob_start();
imagepng(imagecreatetruecolor(4, 4));
$replacement = ob_get_clean();
$request(303, $item, $cover, uploads: ['new.png' => $replacement]);
check(file_get_contents("$root/site/content/work/sample/one.png") === $replacement, 'Cover not replaced');
$backup = glob("$root/storage/cms/revisions/*/content/work/sample/one.png");
check($backup && file_get_contents($backup[0]) === $png, 'Original cover not retained');
file_put_contents($blueprint, $original);
echo "Media checks passed.\n";
