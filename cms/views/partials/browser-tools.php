<?php
declare(strict_types=1);

$noun = $library ? 'images' : 'entries';
?>
<header class="browser-tools">
  <fieldset aria-label="View">
    <label title="Grid"><?= $icon('grid') ?><input type="radio" name="view" value="grid" aria-label="Grid" checked></label>
    <label title="List"><?= $icon('list') ?><input type="radio" name="view" value="list" aria-label="List"></label>
  </fieldset>
  <?php if ($library?->galleries): ?>
    <select aria-label="Filter by gallery" name="folder" hidden>
      <option value="*">All folders</option>
      <?php foreach (array_keys($library->groups) as $gallery): ?>
        <option value="<?= $escape($gallery) ?>"><?= $gallery === '' ? 'Direct images' : $escape($gallery) ?></option>
      <?php endforeach ?>
    </select>
  <?php endif ?>
  <select name="sort" aria-label="Sort <?= $noun ?>" hidden>
    <?php if ($library): ?>
      <option value="asc">Name A–Z</option>
      <option value="desc">Name Z–A</option>
      <option value="modified">Newest first</option>
      <option value="bytes">Largest first</option>
    <?php else: ?>
      <option value="order">Site order</option>
      <option value="asc">Title A–Z</option>
      <option value="desc">Title Z–A</option>
      <option value="images">Most images</option>
    <?php endif ?>
  </select>
  <output hidden></output>
  <label hidden><?= $icon('search') ?><input type="search" aria-label="Filter <?= $noun ?>" placeholder="Filter <?= $noun ?>"></label>
  <label hidden><?= $icon('photo') ?><input type="range" min="100" max="360" step="10" value="<?= $library && !$imagesTab ? 130 : 200 ?>" aria-label="Thumbnail size"></label>
</header>
