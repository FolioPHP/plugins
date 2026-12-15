<?php
declare(strict_types=1);

use Plugins\Cms\Content\Fields;
use Plugins\Cms\Content\Media;
use Plugins\Cms\Content\Records;

$name = $template['name'];
$required = $editor->required();
$submitted = $post && $action === 'defaults' ? $_POST : [];
$path = 'site/' . substr($editor->defaultsFile ?? $blueprintFile, strlen($config->sitePath) + 1);
$pages = $template['pages'];
?>
<div class="workspace">
  <form id="editor" method="post" action="<?= $escape($url($target)) ?>">
    <input type="hidden" name="csrf" value="<?= $token ?>">
    <input type="hidden" name="revision" value="<?= $escape($submitted['revision'] ?? $editor->revision) ?>">
    <input type="hidden" name="action" value="defaults">
    <?php if ($template['kind'] === 'type'):
      $counts = Media::coverCounts($items[$name], $editor->blueprint['cover'] ?? null);
    ?>
      <section class="cover-setting">
        <label>Cover image
          <input name="cover" value="<?= $escape($submitted['cover'] ?? $editor->blueprint['cover'] ?? '') ?>"
            placeholder="First available image" maxlength="120" spellcheck="false" autocapitalize="none"
            aria-describedby="cover-help cover-status">
        </label>
        <small id="cover-help">Enter a filename without its extension to require a cover for new entries. Leave blank to use the first available image.</small>
        <output id="cover-status" data-counts="<?= $escape(json_encode($counts, JSON_INVALID_UTF8_SUBSTITUTE)) ?>"></output>
      </section>
    <?php endif ?>
    <section class="defaults">
      <h2><?= $pageOwner ? ($pageOwner === 'site' ? 'Site fields' : 'Page fields') : 'Blueprint' ?> <small><?= count($editor->definitions) ?></small></h2>
      <?php if (!$editor->definitions): ?>
        <p><?= $editor->inherited ? 'All fields come from the template. Add a field below to use it only on this page.' : 'Add a field below to start editing content.' ?></p>
      <?php endif ?>
      <?php $index = 0; foreach ($editor->definitions as $key => $field):
        $prefix = "settings[$index]";
        $settings = $submitted['settings'][$index] ?? $field;
        if (!is_array($settings)) $settings = $field;
        $expanded = $post
          ? $error && $action === 'defaults' && str_contains($error, (string)$key)
          : ($_GET['field'] ?? null) === (string)$key;
      ?>
        <details <?= $expanded ? 'open' : '' ?>>
          <summary id="field-<?= $escape($key) ?>">
            <?= $icon('next') ?> <span><?= $escape($field['label'] ?? ucfirst(str_replace('_', ' ', (string)$key))) ?></span>
            <?php if (isset($editor->inherited[$key])): ?><small>Overridden by template</small><?php endif ?>
            <?php if (!empty($field['required'])): ?><small>Required</small><?php endif ?>
            <small><?= $escape($field['type']) ?></small>
          </summary>
          <div>
            <code><?= $escape($key) ?></code>
            <?php require __DIR__ . '/partials/field-settings.php' ?>
            <?php if ($editor->defaultsFile): ?>
              <label>Default value
                <textarea name="<?= $prefix ?>[default]" rows="1" placeholder="Empty"><?= $escape($settings['default'] ?? Fields::display($editor->defaults[$key] ?? '')) ?></textarea>
              </label>
            <?php endif ?>
            <?php if (!in_array($key, $required, true)): ?>
              <label><input type="checkbox" name="<?= $prefix ?>[remove]" <?= isset($settings['remove']) ? 'checked' : '' ?>> Remove from blueprint<?= $editor->defaultsFile ? ' and defaults' : '' ?></label>
            <?php endif ?>
          </div>
        </details>
      <?php $index++; endforeach ?>
    </section>
    <details <?= ($submitted['key'] ?? '') !== '' || ($submitted['initial'] ?? '') !== '' ? 'open' : '' ?>>
      <summary><?= $icon('plus') ?> Add a field</summary>
      <label>Field key <input name="key" pattern="[a-zA-Z_][a-zA-Z0-9_]{0,63}" placeholder="photo_credit" value="<?= $escape($submitted['key'] ?? '') ?>"></label>
      <?php $prefix = ''; $settings = $submitted; require __DIR__ . '/partials/field-settings.php' ?>
      <?php if ($editor->defaultsFile): ?><label>Default value <textarea name="initial" rows="2"><?= $escape($submitted['initial'] ?? '') ?></textarea></label><?php endif ?>
    </details>
    <?php if ($pageOwner || $entry): ?>
      <a href="<?= $escape($url($owner)) ?>&amp;add#add-field">Add a field with an initial value</a>
    <?php endif ?>
  </form>
  <aside class="usage">
    <?php if ($pageOwner): ?>
      <?php if ($editor->shared): $uses = count($templates->library[$editor->shared]['pages']); ?>
        <h2><?= $icon('template') ?> Inherited fields <small><?= count($editor->inherited) ?></small></h2>
        <p>Editing the template affects <?= $uses === 1 ? 'this page' : "all $uses pages using it" ?> in every language.</p>
        <ul class="inherited">
          <?php foreach ($editor->inherited as $key => $field): ?>
            <li>
              <a href="<?= $escape($url($editor->shared)) ?>&amp;field=<?= rawurlencode((string)$key) ?>#field-<?= rawurlencode((string)$key) ?>" title="Edit <?= $escape($key) ?> in template">
                <?= $escape($field['label'] ?? ucfirst(str_replace('_', ' ', (string)$key))) ?>
                <small><?= $escape($field['type']) ?></small><?= $icon('next') ?>
              </a>
            </li>
          <?php endforeach ?>
        </ul>
        <a href="<?= $escape($url($editor->shared)) ?>"><?= $icon('fields') ?> Edit template fields</a>
      <?php endif ?>
    <?php elseif ($template['kind'] === 'type'): ?>
      <h2>Content type</h2>
      <p>These fields are shared by all entries of this type.</p>
      <a href="<?= $escape($url('type/' . $name)) ?>"><?= $icon('folder') ?> <?= $escape(ucfirst($name)) ?> <small><?= count($items[$name]) ?> <?= count($items[$name]) === 1 ? 'entry' : 'entries' ?></small></a>
    <?php else: ?>
      <h2>Applied to <small><?= count($pages) ?> <?= count($pages) === 1 ? 'page' : 'pages' ?></small></h2>
      <?php if (!$pages): ?><p>Choose this template in a page’s Settings.</p><?php endif ?>
      <?php foreach ($pages as $page): $key = Records::key($page); ?>
        <nav>
          <a href="<?= $escape($url($key)) ?>"><?= $icon('page') ?> <?= $escape($title($key)) ?></a>
          <?php if ($page->isRoutable()): ?>
            <a href="<?= $escape($page->url()) ?>" target="_blank" rel="noopener" aria-label="View <?= $escape($title($key)) ?>" title="View page"><?= $icon('open') ?></a>
          <?php endif ?>
        </nav>
      <?php endforeach ?>
    <?php endif ?>
    <?php if ($pageOwner && !$editor->shared): ?>
      <h2><?= $icon('template') ?> Blueprint</h2>
    <?php else: ?>
      <h3>Blueprint</h3>
    <?php endif ?>
    <p><?= $pageOwner && $pageOwner !== 'site' ? 'Page fields apply only to this page, in every language.' : 'Field settings apply across all languages.' ?> Removing a field hides it in the editor and preserves existing values.</p>
    <code><?= $escape(dirname($path)) ?>/<wbr>blueprint.php</code>
    <?php if ($editor->defaultsFile): ?>
      <h3>Shared defaults</h3>
      <p>Folio fills missing fields during development sync. Changing or removing a default preserves existing values and translations.</p>
      <code><?= $escape($path) ?></code>
    <?php endif ?>
  </aside>
</div>
