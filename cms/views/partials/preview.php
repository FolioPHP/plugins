<?php
declare(strict_types=1);
?>
<dialog aria-label="Image preview">
  <div>
    <img alt="">
    <p hidden>Preview unavailable</p>
  </div>
  <footer>
    <span aria-live="polite"></span>
    <button value="zoom" aria-label="Actual size" title="Actual size" aria-pressed="false"><?= $icon('zoom') ?></button>
    <a target="_blank" rel="noopener" aria-label="Open original" title="Open original"><?= $icon('open') ?></a>
    <button value="-1" aria-label="Previous image"><?= $icon('previous') ?></button>
    <button value="1" aria-label="Next image"><?= $icon('next') ?></button>
    <button value="close" aria-label="Close preview"><?= $icon('close') ?></button>
  </footer>
</dialog>
