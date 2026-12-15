<?php
declare(strict_types=1);

use Plugins\Cms\Content\Fields;
use Plugins\Cms\Content\InlineHtml;
use Plugins\Cms\Content\Records;

$controls = $editor->controls();
$adding = $error !== null && $action === 'save' && (($_POST['key'] ?? '') !== '' || ($_POST['initial'] ?? '') !== '');
?>
<div class="workspace">
  <form id="editor" action="<?= $escape($url($target)) ?>" method="post">
    <input type="hidden" name="csrf" value="<?= $token ?>">
    <?php if ($editor->editingDefaults): ?>
      <input type="hidden" name="action" value="values">
      <input type="hidden" name="revision" value="<?= $escape($_POST['revision'] ?? $editor->revision) ?>">
      <p>Shared defaults for <?= $escape($type) ?> entries. Existing values and translations stay unchanged.</p>
    <?php else: ?>
      <input type="hidden" name="version" value="<?= $editor->version() ?>">
    <?php endif ?>
    <section aria-label="Fields">
      <?php $i = 0; foreach ($controls as $name => $field):
        $kind = $field['type'];
        $value = $_POST['values'][$i] ?? Fields::display($field['value']);
        $custom = Fields::types()[$kind] ?? [];
        $inputName = "values[$i]";
        $requiredAttr = !empty($field['required']) ? 'required' : '';
        $rows = $field['rows'] ?? ($kind === 'json' ? 6 : 5);
      ?>
        <div<?= ($field['width'] ?? '') === '1/2' ? ' class="half"' : '' ?>>
          <label>
            <span id="label-<?= $i ?>" title="<?= $escape($name) ?>">
              <?= $escape($field['label'] ?? ucfirst(str_replace('_', ' ', (string)$name))) ?><?= $requiredAttr ? ' *' : '' ?>
            </span>
            <?php if (!empty($field['incompatible']) && $kind !== 'select'): ?>
              <textarea name="values[<?= $i ?>]" rows="2" <?= $requiredAttr ?>><?= $escape($value) ?></textarea>
            <?php elseif (isset($custom['view'])): ?>
              <?php require $custom['view'] ?>
            <?php elseif (in_array($kind, ['textarea', 'json'], true)): ?>
              <textarea name="values[<?= $i ?>]" <?= $kind === 'json' ? 'class="json" spellcheck="false"' : '' ?> rows="<?= $rows ?>" <?= $requiredAttr ?>><?= $escape($value) ?></textarea>
            <?php elseif ($kind === 'toggle'): ?>
              <select name="values[<?= $i ?>]" <?= $requiredAttr ?>>
                <option value="">Unassigned</option>
                <option value="1" <?= $value === '1' ? 'selected' : '' ?>>Yes</option>
                <option value="0" <?= $value === '0' ? 'selected' : '' ?>>No</option>
              </select>
            <?php elseif ($kind === 'select'): ?>
              <select name="values[<?= $i ?>]" <?= $requiredAttr ?>>
                <?php foreach (array_unique(['', ...$field['options'], is_string($value) ? $value : '']) as $option): ?>
                  <option value="<?= $escape($option) ?>" <?= $value === $option ? 'selected' : '' ?>><?= $option === '' ? 'Unassigned' : $escape(ucfirst($option)) ?></option>
                <?php endforeach ?>
              </select>
            <?php else: ?>
              <input type="<?= in_array($kind, Fields::TYPES, true) ? $kind : 'text' ?>" <?= $requiredAttr ?> name="values[<?= $i ?>]" value="<?= $escape($value) ?>" <?= $kind === 'number' ? 'step="any"' : '' ?>>
            <?php endif ?>
          </label>
          <?php if ($kind === 'textarea' && ($field['richtext'] ?? false) && empty($field['incompatible'])): ?>
            <div class="richtext" hidden>
              <div role="group" aria-label="Formatting">
                <button type="button" value="bold" aria-label="Bold" title="Bold"><b>B</b></button>
                <button type="button" value="italic" aria-label="Italic" title="Italic"><i>I</i></button>
                <button type="button" value="createLink" title="Add, edit or remove a link">Link</button>
              </div>
              <div contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="label-<?= $i ?>"><?= InlineHtml::clean(is_string($value) ? $value : '') ?></div>
              <small hidden>Enter some text.</small>
            </div>
          <?php endif ?>
          <?php if (!empty($field['incompatible'])): ?>
            <small>Update this value to match the <?= $kind ?> field before saving.</small>
          <?php endif ?>
        </div>
      <?php $i++; endforeach ?>
      <?php if (!$editor->definitions): ?><p>Open Blueprint to add a field.</p><?php endif ?>
    </section>
    <?php if ($sharedFields = $editor->sharedFields()): ?>
      <p>Edit shared fields (<?= $escape(implode(', ', array_keys($sharedFields))) ?>) in
        <a href="<?= $escape($url($target, $config->defaultLang)) ?>"><?= $escape(strtoupper($config->defaultLang)) ?></a>.
      </p>
    <?php endif ?>
    <?php if ($adding || ($record && isset($_GET['add']))): ?>
      <details open id="add-field">
        <summary><?= $icon('plus') ?> Add a custom field</summary>
        <label>Field key
          <input name="key" pattern="[a-zA-Z_][a-zA-Z0-9_]{0,63}" placeholder="photo_credit" value="<?= $escape($_POST['key'] ?? '') ?>">
        </label>
        <?php $prefix = ''; $settings = $adding ? $_POST : []; require __DIR__ . '/partials/field-settings.php' ?>
        <label>Initial value
          <textarea name="initial" rows="2"><?= $escape($_POST['initial'] ?? '') ?></textarea>
        </label>
        <small>The field is added to <?= $type !== null ? 'all entries of this type' : ($target === 'site' ? 'the site' : 'this page') ?> in every language. Only this record receives the initial value.</small>
        <small>Use 1 or 0 for toggles, YYYY-MM-DD for dates, and an object or list for JSON.</small>
      </details>
    <?php endif ?>
  </form>
  <?php if ($library): ?>
    <section class="editor-sidebar files" id="media">
      <?php require __DIR__ . '/partials/media.php' ?>
      <?php if ($record instanceof Framework\Page\Page && $record->isRoutable() && $record->id() !== 'home'):
        $subpages = $record->children()->filter(static fn($child) => !$child->isVirtual());
      ?>
        <div class="children">
          <details <?= $subpages->count() ? 'open' : '' ?>>
            <summary><?= $icon('next') ?> Child pages <small><?= $subpages->count() ?></small></summary>
            <?php foreach ($subpages as $child): $key = Records::key($child); ?>
              <a href="<?= $escape($url($key)) ?>"><?= $icon('page') ?> <?= $escape($title($key)) ?> <?= $icon('next') ?></a>
            <?php endforeach ?>
            <?php if (!$subpages->count()): ?><p>No child pages yet.</p><?php endif ?>
          </details>
          <button popovertarget="page" data-parent="<?= $escape($record->id()) ?>" hidden><?= $icon('plus') ?> Add</button>
        </div>
      <?php endif ?>
    </section>
  <?php endif ?>
</div>
