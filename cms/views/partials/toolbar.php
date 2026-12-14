<?php
declare(strict_types=1);
?>
<header class="toolbar">
  <?php if ($preferences): ?>
    <a href="<?= $escape($url($from ?? 'page/home')) ?>"><?= $icon('previous') ?> Back to editor</a>
  <?php else: ?>
    <nav aria-label="Breadcrumb">
      <?php if ($template && !$pageOwner): ?>
        Templates
      <?php elseif ($parentKey): ?>
        <a href="<?= $escape($url($parentKey)) ?>" title="<?= $escape($parentId) ?>"><?= $escape($title($parentKey)) ?></a>
      <?php elseif ($type !== null && $record !== null): ?>
        <a href="<?= $escape($url('type/' . $type)) ?>"><?= $escape(ucfirst($type)) ?></a>
      <?php else: ?>
        <?= $type !== null ? 'Content types' : ($pageKey === 'site' || $imagesTab ? 'Site' : 'Pages') ?>
      <?php endif ?>
      <?= $icon('next') ?> <strong><?= $escape($breadcrumb) ?></strong>
    </nav>
    <?php if ($hasEditor): ?>
      <output form="editor"><?= $template || $siteSettings ? 'All languages' : 'Saved' ?></output>
      <a href="<?= $escape($url($target)) ?>" data-discard hidden>Discard</a>
    <?php endif ?>
    <nav aria-label="Language">
      <ul>
        <?php foreach ($config->supportedLangs as $locale): ?>
          <li><a href="<?= $escape($url($target, $locale)) ?>" <?= $lang === $locale ? 'aria-current="page"' : '' ?>><?= $escape(strtoupper($locale)) ?></a></li>
        <?php endforeach ?>
      </ul>
    </nav>
    <?php if ($hasEntryLayout && $record): ?>
      <a href="<?= $escape($entryPreview($record)) ?>" target="_blank" rel="noopener">Preview entry <?= $icon('open') ?></a>
    <?php elseif (!$template || $pageOwner): ?>
      <a href="<?= $escape($preview->url()) ?>" target="_blank" rel="noopener">View <?= $preview === $repository->site ? 'site' : 'page' ?> <?= $icon('open') ?></a>
    <?php endif ?>
    <?php if ($hasEditor): ?>
      <button form="editor" title="Save changes (⌘/Ctrl S)"><?= $icon('check') ?> Save</button>
    <?php elseif ($imagesTab): ?>
      <button popovertarget="upload"><?= $icon('up') ?> Upload</button>
    <?php else: ?>
      <button popovertarget="entry"><?= $icon('plus') ?> New entry</button>
    <?php endif ?>
  <?php endif ?>
</header>
