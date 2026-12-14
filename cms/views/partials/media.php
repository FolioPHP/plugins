<?php
declare(strict_types=1);

use Plugins\Cms\Http\Images;
?>
<?php if (!$imagesTab): ?>
  <header>
    <h2><?= $icon('photo') ?> Images <small><?= $imageCount ?></small></h2>
    <?php if ($library->galleries): ?>
      <button popovertarget="gallery"><?= $icon('plus') ?> Gallery</button>
    <?php endif ?>
    <button popovertarget="upload"><?= $icon('up') ?> Upload</button>
  </header>
<?php endif ?>
<?php if ($imageCount || count($library->groups) > 1) require __DIR__ . '/browser-tools.php' ?>
<?php foreach ($library->groups as $gallery => $files): ?>
  <section data-gallery="<?= $escape($gallery) ?>">
    <?php if ($gallery !== '' || $imagesTab): ?>
      <h3>
        <?= $icon($gallery === '' ? 'photo' : 'folder') ?>
        <span><?= $gallery === '' ? 'Direct images' : $escape($gallery) ?></span>
        <small><?= count($files) ?></small>
        <?php if ($gallery !== ''): ?>
          <button popovertarget="gallery" aria-label="Edit gallery <?= $escape($gallery) ?>" title="Edit gallery" hidden><?= $icon('edit') ?></button>
        <?php endif ?>
        <button popovertarget="upload" aria-label="Upload to <?= $escape($gallery === '' ? 'direct images' : $gallery) ?>" title="Upload here" hidden><?= $icon('up') ?></button>
      </h3>
    <?php endif ?>
    <?php if (!$files): ?>
      <button popovertarget="upload">
        <?= $icon('up') ?> Choose images
        <small><?= $gallery === '' ? 'No direct images' : 'Empty gallery' ?></small>
      </button>
    <?php else: ?>
      <ul class="tiles">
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
