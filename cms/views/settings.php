<?php
declare(strict_types=1);

use Framework\Core\Config;
use Framework\Core\Store;
use Plugins\Cms\Content\Settings;
use Plugins\Cms\Content\Revisions;

$revision = Revisions::revision(Config::settingsFile());
$saved = Store::requireArray(Config::settingsFile());
$retry = $error !== null && $action === 'settings';
$values = $retry ? $_POST : $saved;
$active = is_array($values['supported_langs'] ?? null) ? $values['supported_langs'] : [];
$default = $values['default_lang'] ?? null;
$switch = static function (string $name, string $label, string $hint) use ($values): void {
?>
  <label>
    <span><?= $label ?><small><?= $hint ?></small></span>
    <input type="hidden" name="<?= $name ?>" value="0">
    <input type="checkbox" role="switch" name="<?= $name ?>" value="1" <?= in_array($values[$name] ?? null, [true, '1'], true) ? 'checked' : '' ?>>
  </label>
<?php }; ?>
<form class="settings site-settings" id="editor" method="post" action="<?= $escape($url('settings')) ?>">
  <input type="hidden" name="csrf" value="<?= $token ?>">
  <input type="hidden" name="action" value="settings">
  <input type="hidden" name="revision" value="<?= $escape($retry ? ($_POST['revision'] ?? '') : $revision) ?>">
  <section>
    <h2><?= $icon('globe') ?> Languages</h2>
    <div>
      <fieldset class="languages" data-default="<?= $escape($saved['default_lang']) ?>">
        <legend>Default language <small>The default opens at the site root.</small></legend>
        <?php foreach ($saved['supported_langs'] as $code):
          $name = class_exists(Locale::class) ? Locale::getDisplayName($code, 'en') : strtoupper($code);
        ?>
          <div>
            <label>
              <input type="radio" name="default_lang" value="<?= $escape($code) ?>" <?= $default === $code ? 'checked' : '' ?> required>
              <?= $escape($name) ?> <code>/<?= $default === $code ? '' : $escape($code) ?></code>
            </label>
            <label title="Enable <?= $escape($name) ?>">
              <input type="checkbox" name="supported_langs[]" value="<?= $escape($code) ?>" role="switch"
                aria-label="Enable <?= $escape($name) ?>" <?= in_array($code, $active, true) ? 'checked' : '' ?>>
            </label>
          </div>
        <?php endforeach ?>
      </fieldset>
      <label class="confirm">
        <input type="checkbox" name="confirm_languages" value="1">
        <span>Apply language changes. Folio may remove translated fields and URL slugs. Back up the site first.</span>
      </label>
      <label>Add languages
        <input name="add_languages" value="<?= $escape($values['add_languages'] ?? '') ?>" autocapitalize="off" spellcheck="false" placeholder="fr, pt-br">
        <small>Separate codes with commas. Save to make a new language available as the default.</small>
      </label>
    </div>
  </section>
  <section>
    <h2><?= $icon('photo') ?> Site output</h2>
    <div class="switches">
      <fieldset class="quality">
        <legend>Image quality <small>Default for generated images</small></legend>
        <?php foreach (Settings::QUALITY as $preset => $description): ?>
          <label>
            <input type="radio" name="image_quality" value="<?= $preset ?>" <?= ($values['image_quality'] ?? null) === $preset ? 'checked' : '' ?> required>
            <?= ucfirst($preset) ?>
            <small><?= $description ?></small>
          </label>
        <?php endforeach ?>
      </fieldset>
      <?php $switch('minify_code', 'Minify code', 'Reduce the size of HTML, CSS and JavaScript.') ?>
      <?php $switch('caching', 'Cache pages', 'Reuse HTML for eligible pages in production.') ?>
    </div>
  </section>
  <section>
    <h2><?= $icon('settings') ?> Development</h2>
    <div class="switches">
      <?php $switch('performance_monitor', 'Performance monitor', 'Show request timings in the server log and the Server-Timing header.') ?>
      <?php $switch('dev_mode', 'Development mode', 'Enable the local panel, content previews and automatic file creation.') ?>
      <label class="confirm">
        <input type="checkbox" name="confirm_disable" value="1">
        <span>Close the panel and open the site on save. Run <code>php folio dev on</code> to reopen the panel.</span>
      </label>
    </div>
  </section>
  <small>Save writes directly to <code>site/settings.php</code> and keeps a backup in <code>storage/cms/revisions/</code>.</small>
</form>
