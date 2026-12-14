<?php
declare(strict_types=1);
?>
<div class="settings">
  <section>
    <h2><?= $icon('fields') ?> Interface</h2>
    <noscript>Enable JavaScript to change interface preferences.</noscript>
    <div id="preferences" hidden>
      <label>
        Style
        <select name="style">
          <option value="default">Default</option>
          <?php foreach ($styles as $name => $label): ?>
            <option value="<?= $name ?>"><?= $label ?></option>
          <?php endforeach ?>
        </select>
      </label>
      <fieldset>
        <legend>Appearance</legend>
        <?php foreach (['dark' => 'Dark', 'light' => 'Light', 'system' => 'System'] as $value => $label): ?>
          <label>
            <span class="swatch" aria-hidden="true">
              <?php if ($value !== 'light'): ?><span class="dark"></span><?php endif ?>
              <?php if ($value !== 'dark'): ?><span class="light"></span><?php endif ?>
            </span>
            <input type="radio" name="theme" value="<?= $value ?>"> <?= $label ?>
          </label>
        <?php endforeach ?>
      </fieldset>
      <label>
        <span>Compact layout<small>Reduce spacing in menus, forms and lists.</small></span>
        <input type="checkbox" role="switch" name="compact">
      </label>
      <label>
        <span>Auto-collapse sidebar<small>Open one section, page branch or content type at a time.</small></span>
        <input type="checkbox" role="switch" name="exclusive">
      </label>
      <label>
        <span>Show field info<small>Display field keys and types in the editor.</small></span>
        <input type="checkbox" role="switch" name="fields">
      </label>
      <footer>
        <small role="status">Preferences are saved in this browser.</small>
        <button type="button">Reset to defaults</button>
      </footer>
    </div>
  </section>
</div>
