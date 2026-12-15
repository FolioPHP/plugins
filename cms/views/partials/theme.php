<?php
declare(strict_types=1);

$assets = dirname(__DIR__, 2) . '/assets';
?>
<style nonce="<?= $nonce ?>">
  @layer framework {
  <?php
  foreach (['tokens', 'base', 'navigation', 'panel', 'editor', 'media', 'settings', 'dialogs', 'preferences'] as $sheet) {
      readfile("$assets/css/$sheet.css");
  }
  if ($siteSettings ?? false) readfile("$assets/css/site-settings.css");
  ?>
  }
</style>
<?php
$styles = [];
foreach (glob("$assets/themes/*.css") ?: [] as $file):
    $name = basename($file, '.css');
    if ($name === 'default' || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $name)) continue;
    if (!is_file($file) || !is_readable($file) || is_link($file)) continue;
    $css = file_get_contents($file);
    if ($css === false || stripos($css, '</style') !== false) continue;
    $styles[$name] = ucwords(str_replace('-', ' ', $name));
?>
<style nonce="<?= $nonce ?>" data-style="<?= $name ?>" media="not all">
<?= $css ?>
</style>
<?php endforeach ?>
<script nonce="<?= $nonce ?>">
  function applyPanelStyle(name) {
    let active = "default"
    for (const sheet of document.querySelectorAll("style[data-style]")) {
      const selected = sheet.dataset.style === name
      const media = selected ? "all" : "not all"
      if (sheet.media !== media) sheet.media = media
      if (selected) active = name
    }
    return active
  }

  try {
    applyPanelStyle(localStorage.getItem("folio.style"))
    const theme = localStorage.getItem("folio.theme")
    const root = document.documentElement
    if (theme === "dark" || theme === "system") root.dataset.theme = theme
    root.classList.toggle("compact", localStorage.getItem("folio.compact") === "true")
  } catch {}
</script>
