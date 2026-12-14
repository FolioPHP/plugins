<?php
declare(strict_types=1);

use Plugins\Cms\Content\Fields;

$inputName = static fn(string $key): string => $prefix === '' ? $key : $prefix . '[' . $key . ']';
?>
<fieldset class="field-settings" aria-label="Field settings">
  <label>Type
    <select name="<?= $inputName('type') ?>">
      <?php foreach (Fields::types() as $kind => $definition): ?>
        <option value="<?= $escape($kind) ?>" <?= $kind === ($settings['type'] ?? 'text') ? 'selected' : '' ?>><?= $escape($definition['label']) ?></option>
      <?php endforeach ?>
    </select>
  </label>
  <label>Width
    <select name="<?= $inputName('width') ?>">
      <option value="1/1">Full</option>
      <option value="1/2" <?= ($settings['width'] ?? '') === '1/2' ? 'selected' : '' ?>>Half</option>
    </select>
  </label>
  <label>Label
    <input name="<?= $inputName('label') ?>" value="<?= $escape($settings['label'] ?? '') ?>" placeholder="Automatic">
  </label>
  <label class="rows">Rows
    <input name="<?= $inputName('rows') ?>" type="number" min="1" max="30" value="<?= $escape($settings['rows'] ?? '') ?>" placeholder="Auto">
  </label>
  <label class="options">Choices <small>One value per line</small>
    <textarea name="<?= $inputName('options') ?>" rows="3"><?= $escape(is_array($settings['options'] ?? null) ? implode("\n", $settings['options']) : ($settings['options'] ?? '')) ?></textarea>
  </label>
  <label><input name="<?= $inputName('required') ?>" type="checkbox" <?= !empty($settings['required']) ? 'checked' : '' ?>> Required</label>
  <label class="formatting"><input name="<?= $inputName('richtext') ?>" type="checkbox" <?= !empty($settings['richtext']) ? 'checked' : '' ?>> Rich text</label>
</fieldset>
