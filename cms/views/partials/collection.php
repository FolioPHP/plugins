<?php
declare(strict_types=1);

use Plugins\Cms\Content\Media;
?>
<section class="collection">
  <?php if ($items[$type]): ?>
    <?php require __DIR__ . '/browser-tools.php' ?>
  <?php else: ?>
    <p>There are no entries yet. Select New entry to create the first one.</p>
  <?php endif ?>
  <ul class="tiles">
    <?php foreach ($items[$type] as $key => $item):
      [$primary, $imageCount, $galleryCount] = Media::summary($item, $cover);
    ?>
      <li data-images="<?= $imageCount ?>">
        <a href="<?= $escape($url($key)) ?>">
          <?php if ($primary): ?>
            <?= $thumbnail($primary) ?>
          <?php else: ?>
            <?= $icon('photo') ?>
          <?php endif ?>
          <strong><?= $escape($title($key)) ?></strong>
          <small>
            <?= $imageCount ?> <?= $imageCount === 1 ? 'image' : 'images' ?>
            <?php if ($galleryCount): ?> · <?= $galleryCount ?> <?= $galleryCount === 1 ? 'gallery' : 'galleries' ?><?php endif ?>
          </small>
        </a>
      </li>
    <?php endforeach ?>
  </ul>
  <p hidden>No matching entries</p>
</section>
