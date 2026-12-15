<?php
declare(strict_types=1);

use Plugins\Cms\Content\Records;

// Include non-routable pages (such as the error page) in the editor tree.
$pages = $repository->all()->filter(static fn($page) => !$page->isVirtual());
$libraryTemplates = array_filter($templates->library, static fn($definition) => $definition['kind'] !== 'type');
$children = [];
foreach ($pages as $page) {
	$children[$page->parent()?->id() ?? ''][] = $page;
}
$pageTree = static function (string $parent) use (&$pageTree, $children, $templates, $icon, $title, $escape, $url, $current): void {
?>
  <ul>
    <?php foreach ($children[$parent] ?? [] as $page):
      $id = $page->id();
      $key = Records::key($page);
      $label = $title($key);
    ?>
      <li>
        <a href="<?= $escape($url($key)) ?>" <?= $current($key) ?> title="<?= $escape($id . ' · ' . $templates->pages[$id]['label']) ?>">
          <span><?= $escape($label) ?></span>
          <?php if (isset($children[$id])): ?><small><?= count($children[$id]) ?></small><?php endif ?>
        </a>
        <?php if (isset($children[$id])): ?>
          <details data-branch="<?= $escape($key) ?>">
            <summary aria-label="Child pages of <?= $escape($label) ?>"><?= $icon('collapsed') ?></summary>
            <?php $pageTree($id) ?>
          </details>
        <?php endif ?>
      </li>
    <?php endforeach ?>
  </ul>
<?php }; ?>
<aside>
  <header>
    <label><input type="checkbox" aria-controls="navigation"><?= $icon('menu') ?><?= $icon('close') ?> Browse</label>
  </header>
  <label hidden>
    <?= $icon('search') ?>
    <input type="search" placeholder="Search" aria-label="Search" aria-controls="navigation" autocomplete="off">
  </label>
  <nav id="navigation" aria-label="Content">
    <header>
      <a href="<?= $escape($url('site')) ?>" <?= $current('site') ?>><span>Site</span></a>
      <button title="Collapse all" aria-label="Collapse all" hidden><?= $icon('collapse') ?></button>
    </header>
    <section>
      <details data-branch="assets" data-label="Assets">
        <summary><?= $icon('collapsed') ?> <span>Assets</span></summary>
        <ul>
          <?php foreach (['images' => 'Images', 'fonts' => 'Fonts'] as $key => $label): ?>
            <li><a href="<?= $escape($url($key)) ?>" <?= $current($key) ?>><span><?= $label ?></span></a></li>
          <?php endforeach ?>
        </ul>
      </details>
      <button popovertarget="assets" title="Add asset" aria-label="Add asset"><?= $icon('plus') ?></button>
    </section>
    <section>
      <details data-branch="pages" data-label="Pages">
        <summary><?= $icon('collapsed') ?> <span>Pages</span> <small><?= $pages->count() ?></small></summary>
        <?php $pageTree('') ?>
      </details>
      <button popovertarget="page" title="New page" aria-label="New page"><?= $icon('plus') ?></button>
    </section>
    <section>
      <details data-branch="types" data-label="Content">
        <summary><?= $icon('collapsed') ?> <span>Content</span> <small><?= count($items) ?></small></summary>
        <ul>
          <?php if (!$items): ?><li class="empty">No content types yet</li><?php endif ?>
          <?php foreach ($items as $name => $list): ?>
            <li>
              <a href="<?= $escape($url('type/' . $name)) ?>" <?= $current('type/' . $name) ?>>
                <span><?= $escape(ucfirst((string)$name)) ?></span> <small><?= count($list) ?></small>
              </a>
              <?php if ($list): ?>
                <details data-branch="type/<?= $escape($name) ?>">
                  <summary aria-label="Entries in <?= $escape(ucfirst((string)$name)) ?>"><?= $icon('collapsed') ?></summary>
                  <ul>
                    <?php foreach ($list as $key => $item): ?>
                      <li>
                        <a href="<?= $escape($url($key)) ?>" <?= $current($key) ?> title="<?= $escape($item->id()) ?>">
                          <span><?= $escape($title($key)) ?></span>
                        </a>
                      </li>
                    <?php endforeach ?>
                  </ul>
                </details>
              <?php endif ?>
            </li>
          <?php endforeach ?>
        </ul>
      </details>
      <button popovertarget="type" title="New content type" aria-label="New content type"><?= $icon('plus') ?></button>
    </section>
    <section>
      <details data-branch="templates" data-label="Templates">
        <summary><?= $icon('collapsed') ?> <span>Templates</span> <small><?= count($libraryTemplates) ?></small></summary>
        <ul>
          <?php if (!$libraryTemplates): ?><li class="empty">No shared templates yet</li><?php endif ?>
          <?php foreach ($libraryTemplates as $key => $definition): ?>
            <li>
              <a href="<?= $escape($url($key)) ?>" <?= $current($key) ?>>
                <span><?= $escape($templateName($definition['name'])) ?></span>
                <small><?= ucfirst($definition['kind']) ?></small>
              </a>
            </li>
          <?php endforeach ?>
        </ul>
      </details>
      <button popovertarget="template" title="New global template" aria-label="New global template"><?= $icon('plus') ?></button>
    </section>
    <output hidden></output>
    <ul hidden></ul>
  </nav>
  <footer>
    <a href="<?= $escape($url('preferences')) ?>"><?= $icon('settings') ?> <span>Preferences</span></a>
    <button type="button" data-theme-switch aria-label="Switch to dark theme" hidden><?= $icon('sun') ?><?= $icon('moon') ?></button>
  </footer>
</aside>
<nav popover id="assets" aria-label="Add asset">
  <a href="<?= $escape($url('images')) ?>&amp;upload">Upload images</a>
  <a href="<?= $escape($url('fonts')) ?>&amp;upload">Upload a font</a>
</nav>
