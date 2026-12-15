<?php
declare(strict_types=1);

foreach ($library->groups as $folder => $contents):
  if ($folder === '') continue;
?>
  <li data-gallery="<?= $escape($folder) ?>" hidden>
    <button type="button">
      <svg aria-hidden="true" viewBox="0 0 96 76" fill="currentColor">
        <path d="M6 62V9Q6 3 12 3H33Q36 3 38 5L44 11H84Q90 11 90 17V62Z"/>
        <?php if ($contents): ?><rect x="10" y="17" width="76" height="46" rx="3"/><?php endif ?>
        <path d="M2 28Q1.5 22 8 22H88Q94.5 22 94 28L91 67Q90.5 73 84 73H12Q5.5 73 5 67Z"/>
      </svg>
      <strong><?= $escape($folder) ?></strong>
      <small><?= count($contents) ?> <?= count($contents) === 1 ? 'image' : 'images' ?></small>
    </button>
  </li>
<?php endforeach ?>
