<?php
declare(strict_types=1);

use Plugins\Cms\Content\Fonts;
use Plugins\Cms\Content\Revisions;

$fonts = Fonts::files();
$failed = $error !== null && $action === 'font';
?>
<section aria-label="Fonts">
  <?php if (!$fonts): ?>
    <p>Upload a font to add it to <code>site/assets/fonts</code>.</p>
  <?php endif ?>
  <?php $index = 0; foreach ($fonts as $name => $path):
    $id = 'font-' . $index++;
    $retry = $failed && ($_POST['file'] ?? '') === $name;
  ?>
    <article>
      <style nonce="<?= $nonce ?>">
        @font-face {
          font-family: <?= $id ?>;
          src: url("/panel/font?file=<?= rawurlencode($name) ?>");
          font-display: swap;
        }
        article:has(> button[popovertarget="<?= $id ?>"]) > p {
          font-family: <?= $id ?>, var(--font);
        }
      </style>
      <p>The quick brown fox jumps over the lazy dog. 0123456789</p>
      <span><?= $escape($name) ?> <small><?= round(filesize($path) / 1024, 1) ?> KB</small></span>
      <button popovertarget="<?= $id ?>" aria-label="Edit <?= $escape($name) ?>"><?= $icon('edit') ?></button>
      <form popover id="<?= $id ?>" method="post" action="<?= $escape($url('fonts')) ?>">
        <input type="hidden" name="csrf" value="<?= $token ?>">
        <input type="hidden" name="action" value="font">
        <input type="hidden" name="file" value="<?= $escape($name) ?>">
        <input type="hidden" name="revision" value="<?= $escape($retry ? ($_POST['revision'] ?? '') : Revisions::revision($path)) ?>">
        <header>
          <h2>Edit font</h2>
          <button type="button" popovertarget="<?= $id ?>" popovertargetaction="hide" aria-label="Close"><?= $icon('close') ?></button>
        </header>
        <?php if ($retry): ?><p role="alert"><?= $escape($error) ?></p><?php endif ?>
        <label>Filename <input name="name" required value="<?= $escape($retry ? ($_POST['name'] ?? '') : $name) ?>"></label>
        <small>Update any references in your stylesheets after renaming or archiving a font.</small>
        <footer>
          <button>Rename</button>
          <button name="archive" value="1" formnovalidate>Archive</button>
        </footer>
      </form>
    </article>
  <?php endforeach ?>
</section>
<form popover id="upload" method="post" enctype="multipart/form-data" action="<?= $escape($url('fonts')) ?>">
  <input type="hidden" name="csrf" value="<?= $token ?>">
  <input type="hidden" name="action" value="font">
  <header>
    <h2>Upload a font</h2>
    <button type="button" popovertarget="upload" popovertargetaction="hide" aria-label="Close"><?= $icon('close') ?></button>
  </header>
  <?php if ($failed && !isset($_POST['file'])): ?><p role="alert"><?= $escape($error) ?></p><?php endif ?>
  <label>Font file <input type="file" name="font" accept=".woff2,.woff,.ttf,.otf" required></label>
  <small>WOFF2, WOFF, TTF or OTF · <?= $escape(ini_get('upload_max_filesize')) ?> maximum</small>
  <footer>
    <small>site/assets/fonts</small>
    <button>Upload</button>
  </footer>
</form>
