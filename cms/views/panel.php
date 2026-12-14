<?php
declare(strict_types=1);

use Plugins\Cms\Http\Images;

$escape = static fn(mixed $value): string => is_scalar($value) ? htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '';
$imagesTab = $target === 'images';
$siteSettings = $target === 'settings';
$pageOwner = $editor?->pageOwner;
$pageKey = $editor?->pageKey;
$applied = $editor?->applied;
$record = $editor?->record;
$type = $editor?->type;
$template = $editor?->template;
$heading = 'Preferences';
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
	$heading = match (true) {
		$imagesTab => 'Images',
		$pageKey !== null => $title($pageKey),
		$template !== null => $templateName($template['name']) . ' template',
		$record !== null => $title($target),
		default => ucfirst($type),
	};
	$preview = $editorPage?->isRoutable() ? $editorPage : $repository->site;
	$entryPreview = static fn($item): string => '/panel/preview?' . http_build_query(['item' => $item->id(), 'lang' => $lang]);
	$hasEntryLayout = $type !== null && is_file($types[$type] . '/template.php');
	$hasEditor = $siteSettings || $record !== null || $template !== null;
	$parentId = $applied ? $editorPage->parent()?->id() : null;
	$parentKey = $parentId !== null && isset($records['page/' . $parentId]) ? 'page/' . $parentId : null;
	$breadcrumb = match (true) {
		$imagesTab => 'Images',
		$pageKey === 'site' => $siteSettings ? 'Settings' : ($pageOwner ? 'Fields' : 'Content'),
		$editorPage !== null => basename($editorPage->id()),
		$template !== null => $template['label'],
		$type !== null && $record !== null => basename($record->id()),
		default => $record?->id() ?? $type,
	};
	$current = static fn(string $key): string => $key === ($pageKey ?? $target) ? 'aria-current="page"' : '';
}
$messages = [
	'save' => 'Changes saved to file',
	'settings' => 'Site settings saved to site/settings.php',
	'upload' => 'Images added',
	'image' => 'Image updated',
	'gallery' => 'Gallery updated',
	'page' => 'Page created',
	'type' => 'Content type created',
	'entry' => 'Entry created',
	'template' => 'Global template created',
	'assign' => 'Page template updated',
	'defaults' => $pageOwner ? 'Field settings saved' : 'Blueprint saved',
];
$message = !$post && is_string($_GET['done'] ?? null) ? $messages[$_GET['done']] ?? null : null;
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
  <title><?= $escape($heading) ?><?= $siteSettings ? ' · Settings' : ($pageOwner ? ' · Fields' : '') ?> · Folio Panel</title>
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
      <p role="alert" <?= in_array($action, ['save', 'defaults', 'settings'], true) ? 'data-editor-error' : '' ?>><?= $escape($error) ?></p>
    <?php elseif ($message !== null): ?>
      <p role="status"><?= $icon('check') ?> <?= $message ?></p>
    <?php endif ?>
    <header class="title">
      <h1><?= $escape($heading) ?></h1>
      <?php if ($pageKey): ?>
        <nav class="modes" aria-label="Editor mode">
          <a href="<?= $escape($url($pageKey)) ?>" <?= $target === $pageKey ? 'aria-current="page"' : '' ?>><?= $icon('page') ?> Content</a>
          <a href="<?= $escape($url('blueprint/' . $pageKey)) ?>" <?= $pageOwner ? 'aria-current="page"' : '' ?>><?= $icon('fields') ?> Fields</a>
          <?php if ($pageKey === 'site'): ?>
            <a href="<?= $escape($url('settings')) ?>" <?= $siteSettings ? 'aria-current="page"' : '' ?>><?= $icon('settings') ?> Settings</a>
          <?php endif ?>
        </nav>
      <?php elseif ($imagesTab): ?>
        <small><?= $imageCount ?> <?= $imageCount === 1 ? 'image' : 'images' ?> · <?= count($library->groups) - 1 ?> <?= count($library->groups) === 2 ? 'gallery' : 'galleries' ?></small>
        <nav aria-label="Gallery actions"><button popovertarget="gallery"><?= $icon('plus') ?> New gallery</button></nav>
      <?php elseif ($type !== null && !$hasEditor): ?><small><?= count($items[$type]) ?> <?= count($items[$type]) === 1 ? 'entry' : 'entries' ?></small><?php endif ?>

      <?php if ($applied): ?>
        <nav aria-label="Page template">
          <?php if ($applied['shared']): ?>
            <a href="<?= $escape($url($applied['shared'])) ?>" title="Edit blueprint"><?= $icon('template') ?> <?= $escape($applied['label']) ?></a>
          <?php else: ?>
            <?= $icon('template') ?> <?= $escape($applied['label']) ?>
          <?php endif ?>
          <button popovertarget="assign">Change</button>
        </nav>
      <?php elseif ($type !== null): ?>
        <a href="<?= $escape($url('template/type/' . $type)) ?>" aria-label="Blueprint" title="Blueprint"><?= $icon('template') ?> <span>Blueprint</span></a>
      <?php endif ?>
      <?php if ($record !== null && $target !== 'site'): ?>
        <a href="#media"><?= $icon('photo') ?> Images (<?= $imageCount ?>)</a>
      <?php endif ?>
      <?php if ($type !== null && $record !== null):
        $keys = array_keys($items[$type]);
        $offset = array_search($target, $keys, true);
      ?>
        <nav aria-label="Entry navigation">
          <?php if ($offset > 0): ?><a href="<?= $escape($url($keys[$offset - 1])) ?>" aria-label="Previous entry"><?= $icon('previous') ?></a><?php endif ?>
          <?= $offset + 1 ?> / <?= count($keys) ?>
          <?php if (isset($keys[$offset + 1])): ?><a href="<?= $escape($url($keys[$offset + 1])) ?>" aria-label="Next entry"><?= $icon('next') ?></a><?php endif ?>
        </nav>
      <?php endif ?>
    </header>
    <?php if ($preferences): ?>
      <?php require __DIR__ . '/preferences.php' ?>
    <?php elseif ($siteSettings): ?>
      <?php require __DIR__ . '/settings.php' ?>
    <?php elseif ($template): ?>
      <?php require __DIR__ . '/blueprint.php' ?>
    <?php elseif ($imagesTab): ?>
      <section class="files" id="media">
        <?php require __DIR__ . '/partials/media.php' ?>
      </section>
    <?php elseif ($record === null): ?>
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
