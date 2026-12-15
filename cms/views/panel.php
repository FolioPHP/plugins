<?php
declare(strict_types=1);

use Plugins\Cms\Http\Images;

$escape = static fn(mixed $value): string => is_scalar($value) ? htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '';
$imagesTab = $target === 'images';
$fontsTab = $target === 'fonts';
$siteSettings = $target === 'settings';
$pageOwner = $editor?->pageOwner;
$pageKey = $editor?->pageKey;
$applied = $editor?->applied;
$record = $editor?->record;
$type = $editor?->type;
$template = $editor?->template;
$entry = null;
$heading = 'Preferences';
$tabs = [];
if ($editor) {
	$records = $editor->records->all;
	$items = $editor->records->items;
	$types = $editor->records->types;
	$repository = $editor->records->repository;
	$templates = $editor->records->templates;
	$editorPage = $editor->editorPage;
	$cover = $editor->cover;
	$blueprintFile = $editor->blueprintFile;
	$title = static function (string $key) use ($records): string {
		$name = $records[$key]->sourceFields()['title'] ?? '';
		return is_string($name) && trim($name) !== '' ? $name : $records[$key]->id();
	};
	$templateName = static fn(string $name): string => $name === '' ? 'Site' : ucfirst($name);
	$owner = $editor->owner;
	$entry = $type !== null && isset($records[$owner]) ? $records[$owner] : null;
	$collection = $type !== null && !$entry;
	$heading = match (true) {
		$imagesTab => 'Images',
		$fontsTab => 'Fonts',
		$owner === 'site' => 'Site',
		$collection => ucfirst($type),
		isset($records[$owner]) => $title($owner),
		default => $templateName($template['name']) . ' template',
	};
	if ($pageKey || $type !== null) {
		$tabs = [
			...($collection ? [$owner => 'Entries'] : []),
			($collection ? 'defaults/' . $owner : $owner) => 'Fields',
			($collection ? 'template/type/' . $type : 'blueprint/' . $owner) => 'Blueprint',
			($owner === 'site' ? 'settings' : 'settings/' . $owner) => 'Settings',
		];
	}
	$preview = $editorPage?->isRoutable() && $owner !== 'site' ? $editorPage : $repository->site;
	$entryPreview = static fn($item): string => '/panel/preview?' . http_build_query(['item' => $item->id(), 'lang' => $lang]);
	$hasEntryLayout = $type !== null && is_file($types[$type] . '/template.php');
	$hasEditor = $editor->editingDefaults || $siteSettings || $record !== null || $template !== null || $editor->configFile;
	$crumbs = [];
	if ($pageKey && $owner !== 'site') {
		$crumbs[] = ['Pages', null];
		$ancestors = [];
		for ($parent = $editorPage->parent(); $parent; $parent = $parent->parent()) {
			$key = 'page/' . $parent->id();
			if (isset($records[$key])) $ancestors[] = [$title($key), $key];
		}
		$crumbs = [...$crumbs, ...array_reverse($ancestors)];
	} elseif ($type !== null) {
		$crumbs[] = ['Content', null];
		if ($entry) $crumbs[] = [ucfirst($type), 'type/' . $type];
	} elseif ($imagesTab || $fontsTab) {
		$crumbs[] = ['Assets', null];
	} elseif (!$pageKey) {
		$crumbs[] = ['Templates', null];
	}
	$crumbs[] = [$heading, $owner !== $target ? $owner : null];
	if ($tabs) $crumbs[] = [$tabs[$target], null];
	$current = static fn(string $key): string => $key === $owner ? 'aria-current="page"' : '';
}
$messages = [
	'save' => 'Changes saved to file',
	'settings' => 'Site settings saved to site/settings.php',
	'upload' => 'Images added',
	'font' => 'Fonts updated',
	'config' => 'Settings saved',
	'values' => 'Shared defaults saved',
	'image' => 'Image updated',
	'gallery' => 'Folder updated',
	'page' => 'Page created',
	'type' => 'Content type created',
	'entry' => 'Entry created',
	'template' => 'Global template created',
	'assign' => 'Page template updated',
	'defaults' => $pageOwner ? 'Field settings saved' : 'Blueprint saved',
];
$message = !$post && is_string($_GET['done'] ?? null) ? $messages[$_GET['done']] ?? null : null;
$hasFolders = $library && count($library->groups) > 1;
$imageCount = $library ? array_sum(array_map('count', $library->groups)) : 0;
$thumbnail = static function (string $file) use ($escape): string {
	$class = strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'svg' ? ' class="vector"' : '';
	return '<img' . $class . ' loading="lazy" src="' . $escape(Images::url($file, true)) . '" alt="">';
};
require __DIR__ . '/partials/icons.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $escape($heading) ?><?= $tabs ? ' · ' . $tabs[$target] : '' ?> · Folio Panel</title>
  <?php require __DIR__ . '/partials/theme.php' ?>
  <script type="module" nonce="<?= $nonce ?>">
    <?php
    $scripts = $preferences ? ['preferences'] : ['preferences', 'navigation', 'editor', 'browser', 'media'];
    foreach ($scripts as $script) readfile(dirname(__DIR__) . "/assets/js/$script.js");
    readfile(dirname(__DIR__) . '/assets/js/panel.js');
    ?>
  </script>
</head>
<body>
  <?php if (!$preferences) require __DIR__ . '/partials/navigation.php' ?>
  <main>
    <?php require __DIR__ . '/partials/toolbar.php' ?>
    <?php if ($error !== null): ?>
      <p role="alert" <?= in_array($action, ['save', 'defaults', 'settings', 'config', 'values'], true) ? 'data-editor-error' : '' ?>><?= $escape($error) ?></p>
    <?php elseif ($message !== null): ?>
      <p role="status"><?= $icon('check') ?> <?= $message ?></p>
    <?php endif ?>
    <header class="title">
      <h1><?= $escape($heading) ?></h1>
      <?php if ($imagesTab): ?>
        <?php if ($hasFolders): ?>
          <button popovertarget="gallery" title="Rename folder" aria-label="Rename folder" hidden><?= $icon('edit') ?></button>
        <?php endif ?>
        <small><?= $imageCount ?> <?= $imageCount === 1 ? 'image' : 'images' ?></small>
        <div>
          <button popovertarget="gallery" title="Create a folder in Images"><?= $icon('plus') ?> New folder</button>
          <button popovertarget="upload"><?= $icon('up') ?> Upload</button>
        </div>
      <?php endif ?>
      <?php if ($record !== null && $target !== 'site'): ?>
        <a href="#media"><?= $icon('photo') ?> Images (<?= $imageCount ?>)</a>
      <?php endif ?>
      <?php if ($entry):
        $keys = array_keys($items[$type]);
        $offset = array_search($owner, $keys, true);
      ?>
        <nav aria-label="Entry navigation">
          <?php if ($offset > 0): ?><a href="<?= $escape($url($keys[$offset - 1])) ?>" aria-label="Previous entry"><?= $icon('previous') ?></a><?php endif ?>
          <?= $offset + 1 ?> / <?= count($keys) ?>
          <?php if (isset($keys[$offset + 1])): ?><a href="<?= $escape($url($keys[$offset + 1])) ?>" aria-label="Next entry"><?= $icon('next') ?></a><?php endif ?>
        </nav>
      <?php endif ?>
    </header>
    <?php if ($tabs): ?>
      <nav class="modes" aria-label="Editor mode">
        <?php foreach ($tabs as $key => $label): ?>
          <a href="<?= $escape($url($key)) ?>" <?= $target === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach ?>
      </nav>
    <?php endif ?>
    <?php if ($preferences): ?>
      <?php require __DIR__ . '/preferences.php' ?>
    <?php elseif ($siteSettings): ?>
      <?php require __DIR__ . '/settings.php' ?>
    <?php elseif ($editor->configFile): ?>
      <?php require __DIR__ . '/config.php' ?>
    <?php elseif ($fontsTab): ?>
      <?php require __DIR__ . '/fonts.php' ?>
    <?php elseif ($template): ?>
      <?php require __DIR__ . '/blueprint.php' ?>
    <?php elseif ($imagesTab): ?>
      <section class="files" id="media">
        <?php require __DIR__ . '/partials/media.php' ?>
      </section>
    <?php elseif ($record === null && !$editor->editingDefaults): ?>
      <?php require __DIR__ . '/partials/collection.php' ?>
    <?php else: ?>
      <?php require __DIR__ . '/editor.php' ?>
    <?php endif ?>
  </main>
  <?php if (!$preferences) require __DIR__ . '/partials/forms.php' ?>
  <?php if ($library): ?>
    <?php require __DIR__ . '/partials/media-forms.php' ?>
    <?php require __DIR__ . '/partials/preview.php' ?>
  <?php endif ?>
</body>
</html>
