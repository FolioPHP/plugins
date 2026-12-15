<?php
declare(strict_types=1);
?>
<header class="toolbar">
  <?php if ($preferences): ?>
    <a href="<?= $escape($url($from ?? 'site')) ?>"><?= $icon('previous') ?> Back to editor</a>
  <?php else: ?>
    <nav aria-label="Breadcrumb">
      <?php foreach ($crumbs as $i => [$label, $key]): ?>
        <?php if ($i): ?><?= $icon('next') ?><?php endif ?>
        <?php if ($imagesTab && $hasFolders && $i === array_key_last($crumbs)): ?>
          <span hidden><a href="<?= $escape($url('images')) ?>"><?= $escape($heading) ?></a><?= $icon('next') ?></span>
        <?php endif ?>
        <?php if ($key): ?>
          <a href="<?= $escape($url($key)) ?>"><?= $escape($label) ?></a>
        <?php else: ?>
          <span><?= $escape($label) ?></span>
        <?php endif ?>
      <?php endforeach ?>
    </nav>
    <?php if ($hasEditor): ?>
      <output form="editor"></output>
      <a href="<?= $escape($url($target)) ?>" data-discard hidden>Discard</a>
    <?php endif ?>
    <nav aria-label="Language">
      <ul>
        <?php foreach ($config->supportedLangs as $locale): ?>
          <li><a href="<?= $escape($url($target, $locale)) ?>" <?= $lang === $locale ? 'aria-current="page"' : '' ?>><?= $escape(strtoupper($locale)) ?></a></li>
        <?php endforeach ?>
      </ul>
    </nav>
    <?php if ($hasEntryLayout && $entry): ?>
      <a href="<?= $escape($entryPreview($entry)) ?>" target="_blank" rel="noopener">Preview entry <?= $icon('open') ?></a>
    <?php else: ?>
      <a href="<?= $escape($preview->url()) ?>" target="_blank" rel="noopener">View <?= $preview === $repository->site ? 'site' : 'page' ?> <?= $icon('open') ?></a>
    <?php endif ?>
    <?php if ($hasEditor): ?>
      <button form="editor" title="Save changes (⌘/Ctrl S)">Save</button>
    <?php elseif ($fontsTab): ?>
      <button popovertarget="upload"><?= $icon('up') ?> Upload</button>
    <?php elseif (!$imagesTab): ?>
      <button popovertarget="entry"><?= $icon('plus') ?> New entry</button>
    <?php endif ?>
  <?php endif ?>
</header>
