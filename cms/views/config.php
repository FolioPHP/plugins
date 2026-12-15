<?php
declare(strict_types=1);

use Framework\Core\Store;
use Plugins\Cms\Content\Settings;

$saved = Store::requireArray($editor->configFile);
$retry = $error !== null && $action === 'config';
$values = $retry ? $_POST : $saved;
$path = 'site/' . substr($editor->configFile, strlen($config->sitePath) + 1);
?>
<form class="settings" id="editor" method="post" action="<?= $escape($url($target)) ?>">
  <input type="hidden" name="csrf" value="<?= $token ?>">
  <input type="hidden" name="action" value="config">
  <input type="hidden" name="revision" value="<?= $escape($retry ? ($_POST['revision'] ?? '') : $editor->revision) ?>">
  <?php if ($type !== null): ?>
    <p>These settings apply to all <?= $escape($type) ?> entries in every language.</p>
  <?php else: ?>
    <nav aria-label="Page template">
      <?= $escape($applied['label']) ?>
      <button type="button" popovertarget="assign">Change template</button>
    </nav>
    <?php foreach ($config->supportedLangs as $locale):
      $slug = $locale . '_slug';
      if (!isset($saved[$slug])) continue;
    ?>
      <label>URL slug · <?= $escape(strtoupper($locale)) ?>
        <input required name="<?= $escape($slug) ?>" value="<?= $escape($values[$slug] ?? '') ?>" spellcheck="false">
      </label>
    <?php endforeach ?>
    <label>Render assets
      <select name="render_assets">
        <?php foreach (['inherit', 'external', 'inline'] as $mode): ?>
          <option value="<?= $mode ?>" <?= ($values['render_assets'] ?? '') === $mode ? 'selected' : '' ?>><?= ucfirst($mode) ?></option>
        <?php endforeach ?>
      </select>
    </label>
    <div class="switches">
      <?php foreach (Settings::FLAGS as $key => $label): if (!is_bool($saved[$key] ?? null)) continue; ?>
        <label>
          <?= $label ?>
          <input type="hidden" name="<?= $key ?>" value="0">
          <input type="checkbox" role="switch" name="<?= $key ?>" value="1" <?= in_array($values[$key] ?? null, [true, '1'], true) ? 'checked' : '' ?>>
        </label>
      <?php endforeach ?>
    </div>
    <?php if (is_array($saved['indexable'] ?? null)): ?>
      <p>Indexing languages are configured in the file. <?= $escape(implode(', ', $saved['indexable'])) ?></p>
    <?php endif ?>
  <?php endif ?>
  <label>Data format
    <select name="data_format">
      <?php foreach (['inherit' => 'Inherit', 'txt' => 'Text', 'json' => 'JSON', 'php' => 'PHP'] as $format => $label):
        if (!$pageKey && $format === 'inherit') continue;
      ?>
        <option value="<?= $format ?>" <?= ($values['data_format'] ?? '') === $format ? 'selected' : '' ?>><?= $label ?></option>
      <?php endforeach ?>
    </select>
    <small>Changing the format converts the language files during development sync. Back up your content first.</small>
  </label>
  <code><?= $escape($path) ?></code>
</form>
