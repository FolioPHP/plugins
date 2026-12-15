<?php
declare(strict_types=1);

use Plugins\Cms\Http\Images;
?>
<?php if (!$imagesTab): ?>
  <header>
    <h2><?= $icon('photo') ?> Images <small><?= $imageCount ?></small></h2>
    <?php if ($library->galleries): ?>
      <button popovertarget="gallery"><?= $icon('plus') ?> Folder</button>
    <?php endif ?>
    <button popovertarget="upload"><?= $icon('up') ?> Upload</button>
  </header>
<?php endif ?>
<?php if ($imageCount || $hasFolders) require __DIR__ . '/browser-tools.php' ?>
<?php foreach ($library->groups as $gallery => $files):
  $showFolders = $imagesTab && $hasFolders && $gallery === '';
?>
  <section data-gallery="<?= $escape($gallery) ?>">
    <?php if ($gallery !== ''): ?>
      <h3>
        <?= $icon('folder') ?>
        <span><?= $escape($gallery) ?></span>
        <small><?= count($files) ?></small>
        <button popovertarget="gallery" aria-label="Edit folder <?= $escape($gallery) ?>" title="Edit folder" hidden><?= $icon('edit') ?></button>
        <button popovertarget="upload" aria-label="Upload to <?= $escape($gallery) ?>" title="Upload here" hidden><?= $icon('up') ?></button>
      </h3>
    <?php endif ?>
    <?php if (!$files): ?>
      <button popovertarget="upload">
        <?= $icon('up') ?> Choose images
        <small><?= $gallery === '' ? 'No direct images' : 'Empty folder' ?></small>
      </button>
    <?php endif ?>
    <?php if ($files || $showFolders): ?>
      <ul class="tiles">
        <?php if ($showFolders) require __DIR__ . '/folders.php' ?>
        <?php foreach ($files as $file):
          $filename = basename($file);
          $svg = strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'svg';
          $info = $svg ? null : @getimagesize($file);
          $bytes = filesize($file);
          $size = $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, round($bytes / 1024)) . ' KB';
          $alt = $library->alt($file, $lang);
          $isCover = $library->isCover($file);
        ?>
          <li <?= $isCover ? 'data-cover' : '' ?> data-bytes="<?= $bytes ?>" data-modified="<?= filemtime($file) ?>" data-filename="<?= $escape($filename) ?>"
              <?php if ($alt !== null): ?>data-alt="<?= $escape($alt) ?>"<?php endif ?>>
            <a href="<?= $escape(Images::url($file)) ?>" target="_blank" rel="noopener" title="<?= $escape($alt ?: $filename) ?>">
              <?= $thumbnail($file) ?>
              <strong><?= $escape($filename) ?></strong>
              <small><?= $info ? "$info[0] × $info[1] · " : '' ?><?= $size ?></small>
            </a>
            <?php if ($isCover): ?>
              <span title="Required by the blueprint">Cover</span>
            <?php endif ?>
            <?php if (!$isCover || !$svg): ?>
              <button popovertarget="image" aria-label="Edit <?= $escape($filename) ?>" title="Edit image" hidden><?= $icon('edit') ?></button>
            <?php endif ?>
          </li>
        <?php endforeach ?>
      </ul>
    <?php endif ?>
  </section>
<?php endforeach ?>
<p hidden>No matching images</p>
