<?php
declare(strict_types=1);

use Plugins\Cms\Content\Revisions;

$forms = ['page' => 'New page', 'type' => 'New content type', 'template' => 'New global template'];
if ($applied && ($editor->configFile || $action === 'assign')) {
	$forms['assign'] = 'Change page template';
}
if ($type !== null && ($target === 'type/' . $type || $action === 'entry')) {
	$forms['entry'] = 'New ' . $type . ' entry';
}
if ($library) {
	$forms['upload'] = 'Upload images';
}
foreach ($forms as $intent => $label):
  $failed = $error !== null && $action === $intent;
  $prior = $failed ? $_POST : [];
  $upload = $intent === 'upload';
  $assign = $intent === 'assign';
  $needsCover = $intent === 'entry' && $cover !== null;
?>
  <form popover id="<?= $intent ?>" aria-label="<?= $escape($label) ?>" method="post" action="<?= $escape($url($assign ? $pageKey : $target)) ?>" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= $token ?>">
    <input type="hidden" name="action" value="<?= $intent ?>">
    <header>
      <h2><?= $escape($label) ?></h2>
      <button type="button" popovertarget="<?= $intent ?>" popovertargetaction="hide" aria-label="Close"><?= $icon('close') ?></button>
    </header>
    <?php if ($failed): ?><p role="alert"><?= $escape($error) ?></p><?php endif ?>
    <?php if ($upload): ?>
      <input type="hidden" name="media_revision" value="<?= $library->revision ?>">
    <?php endif ?>
    <?php if ($upload || $needsCover): ?>
      <label><?= $needsCover ? $escape($cover) . ' image' : 'Select up to 12 images' ?>
        <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/avif" <?= $upload ? 'multiple' : '' ?> required>
      </label>
      <small>JPEG, PNG, WebP or AVIF · <?= $escape(ini_get('upload_max_filesize')) ?> per image · <?= $escape(ini_get('post_max_size')) ?> total</small>
    <?php endif ?>
    <?php if ($upload && $library->galleries): ?>
      <label>Folder
        <input name="gallery" list="galleries" placeholder="Leave empty for direct images" value="<?= $escape($prior['gallery'] ?? '') ?>">
        <datalist id="galleries">
          <?php foreach (array_keys($library->groups) as $name): if ($name === '') continue; ?>
            <option value="<?= $escape($name) ?>"></option>
          <?php endforeach ?>
        </datalist>
      </label>
      <small>Choose an existing folder or enter a new name.</small>
    <?php endif ?>
    <?php if (!$upload && !$assign): ?>
      <?php if ($intent === 'page' || $intent === 'entry'): ?>
        <label>Title <input name="title" maxlength="160" required value="<?= $escape($prior['title'] ?? '') ?>"></label>
      <?php endif ?>
      <label><?= match ($intent) { 'type' => 'Type ID', 'template' => 'Template ID', default => 'Slug' } ?>
        <input name="slug" required maxlength="80" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="<?= $intent === 'type' ? 'projects' : 'new-project' ?>" value="<?= $escape($prior['slug'] ?? '') ?>">
      </label>
      <?php if ($intent === 'page'): ?>
        <label>Parent
          <select name="parent">
            <option value="">Site root</option>
            <?php foreach ($repository->all() as $parent): if ($parent->isVirtual() || !$parent->isRoutable() || $parent->id() === 'home') continue; ?>
              <option value="<?= $escape($parent->id()) ?>" <?= ($prior['parent'] ?? '') === $parent->id() ? 'selected' : '' ?>><?= $escape($parent->id()) ?></option>
            <?php endforeach ?>
          </select>
        </label>
      <?php elseif ($intent === 'template'): ?>
        <small>Creates shared field defaults. Pages keep their own layout files.</small>
      <?php elseif ($intent === 'type'): ?>
        <label>Field keys
          <textarea name="fields" rows="3" placeholder="year, client, description"><?= $escape($prior['fields'] ?? '') ?></textarea>
        </label>
        <small>Separate keys with commas. Every entry already has a title.</small>
      <?php endif ?>
    <?php endif ?>
    <?php if ($assign || $intent === 'page'):
      $selected = $prior['template'] ?? ($assign ? ($editorPage->pageConfig()['template'] ?? 'inherit') : 'unset');
      if (!is_string($selected) || !isset($templates->modes[$selected])) {
          $selected = 'inherit';
      }
    ?>
      <?php if ($assign): ?>
        <input type="hidden" name="revision" value="<?= $escape($prior['revision'] ?? Revisions::revision($editorPage->path() . '/config.php', $blueprintFile)) ?>">
      <?php endif ?>
      <label>Template
        <select name="template">
          <?php foreach ($templates->modes as $mode => $description): ?>
            <option value="<?= $escape($mode) ?>" <?= $selected === (string)$mode ? 'selected' : '' ?>><?= $escape($description) ?></option>
          <?php endforeach ?>
        </select>
      </label>
      <small>Blueprints apply to every language.</small>
      <?php if ($assign): ?>
        <?php if ($applied['shared']): ?>
          <a href="<?= $escape($url($applied['shared'])) ?>"><?= $icon('template') ?> Edit blueprint</a>
        <?php endif ?>
        <?php if (!isset($editorPage->pageFiles()['template.php'])): ?>
          <small>This page has no layout of its own. Page only will leave the main area empty.</small>
        <?php endif ?>
      <?php endif ?>
    <?php endif ?>
    <footer>
      <small><?= $assign ? 'Updates config.php' : 'Adds files to site/' ?></small>
      <button><?= $assign ? 'Apply' : ($upload ? 'Upload' : 'Create') ?></button>
    </footer>
  </form>
<?php endforeach ?>
