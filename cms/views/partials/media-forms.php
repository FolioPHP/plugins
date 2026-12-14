<?php
declare(strict_types=1);

foreach (['image' => 'Edit image', 'gallery' => 'New gallery'] as $intent => $label):
  if ($intent === 'gallery' && !$library->galleries) continue;
?>
  <form popover id="<?= $intent ?>" aria-label="<?= $label ?>" method="post" enctype="multipart/form-data" action="<?= $escape($url($target)) ?>">
    <input type="hidden" name="csrf" value="<?= $token ?>">
    <input type="hidden" name="action" value="<?= $intent ?>">
    <input type="hidden" name="media_revision" value="<?= $library->revision ?>">
    <input type="hidden" name="gallery">
    <header>
      <h2><?= $label ?></h2>
      <button type="button" popovertarget="<?= $intent ?>" popovertargetaction="hide" aria-label="Close"><?= $icon('close') ?></button>
    </header>
    <?php if ($intent === 'image'): ?>
      <input type="hidden" name="file">
      <label>Filename without extension<input name="name" required></label>
      <?php if ($library->galleries): ?>
        <label>Folder
          <select name="destination">
            <?php foreach (array_keys($library->groups) as $gallery): ?>
              <option value="<?= $escape($gallery) ?>"><?= $gallery === '' ? 'Direct images' : $escape($gallery) ?></option>
            <?php endforeach ?>
          </select>
        </label>
      <?php endif ?>
      <label hidden>Alt text (<?= $escape(strtoupper($lang)) ?>)<textarea name="alt" rows="2" disabled></textarea></label>
      <label><span>Replace file</span><input type="file" name="images[]" disabled></label>
      <small class="backup">A copy of the original is saved in storage/cms/revisions.</small>
    <?php else: ?>
      <label>Gallery name<input name="name" required maxlength="80" pattern="[a-zA-Z0-9][a-zA-Z0-9_\-]*"></label>
    <?php endif ?>
    <small>Use letters, digits, hyphens and underscores.</small>
    <small class="references">Renaming, moving or archiving affects all languages. Update any template references yourself.</small>
    <footer>
      <button type="submit"><?= $intent === 'image' ? 'Save changes' : 'Create gallery' ?></button>
      <button name="archive" value="1" formnovalidate hidden>Archive</button>
    </footer>
  </form>
<?php endforeach ?>
