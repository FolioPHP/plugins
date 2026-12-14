<?php
declare(strict_types=1);

use Plugins\Cms\Content\Records;

// Include non-routable pages (such as the error page) in the editor tree.
$pages = $repository->all()->filter(static fn($page) => !$page->isVirtual());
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
          <?= $icon($id === 'home' ? 'home' : 'page') ?>
          <span><?= $escape($label) ?></span>
          <?php if (isset($children[$id])): ?><small><?= count($children[$id]) ?></small><?php endif ?>
        </a>
        <?php if (isset($children[$id])): ?>
          <details data-branch="<?= $escape($key) ?>">
            <summary aria-label="Child pages of <?= $escape($label) ?>"><?= $icon('next') ?></summary>
            <?php $pageTree($id) ?>
          </details>
        <?php endif ?>
      </li>
    <?php endforeach ?>
  </ul>
<?php }; ?>
<aside>
  <header>
    <?php require __DIR__ . '/brand.php' ?>
    <small>Local</small>
    <label><input type="checkbox" aria-controls="navigation"><?= $icon('menu') ?><?= $icon('close') ?> Browse</label>
  </header>
  <label hidden>
    <?= $icon('search') ?>
    <input type="search" placeholder="Search content" aria-label="Search content" aria-controls="navigation" autocomplete="off">
    <kbd>/</kbd>
  </label>
  <nav id="navigation" aria-label="Content">
    <header>
      <a href="<?= $escape($url('site')) ?>" <?= $current('site') ?>><?= $icon('grid') ?> Site settings</a>
      <button title="Collapse all" aria-label="Collapse all" hidden><?= $icon('collapse') ?></button>
    </header>
    <a href="<?= $escape($url('images')) ?>" <?= $current('images') ?>><?= $icon('photo') ?> Images</a>
    <section>
      <details data-branch="pages" data-label="Pages">
        <summary><?= $icon('next') ?> Pages <small><?= $pages->count() ?></small></summary>
        <?php $pageTree('') ?>
      </details>
      <button popovertarget="page" title="New page" aria-label="New page"><?= $icon('plus') ?></button>
    </section>
    <section>
      <details data-branch="types" data-label="Content types">
        <summary><?= $icon('next') ?> Content types <small><?= count($items) ?></small></summary>
        <ul>
          <?php if (!$items): ?><li class="empty">No content types yet</li><?php endif ?>
          <?php foreach ($items as $name => $list): ?>
            <li>
              <a href="<?= $escape($url('type/' . $name)) ?>" <?= $current('type/' . $name) ?>>
                <?= $icon('folder') ?> <span><?= $escape(ucfirst((string)$name)) ?></span> <small><?= count($list) ?></small>
              </a>
              <?php if ($list): ?>
                <details data-branch="type/<?= $escape($name) ?>">
                  <summary aria-label="Entries in <?= $escape(ucfirst((string)$name)) ?>"><?= $icon('next') ?></summary>
                  <ul>
                    <?php foreach ($list as $key => $item): ?>
                      <li>
                        <a href="<?= $escape($url($key)) ?>" <?= $current($key) ?> title="<?= $escape($item->id()) ?>">
                          <?= $icon('page') ?> <span><?= $escape($title($key)) ?></span>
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
        <summary><?= $icon('next') ?> Templates <small><?= count($templates->library) ?></small></summary>
        <ul>
          <?php if (!$templates->library): ?><li class="empty">No shared templates yet</li><?php endif ?>
          <?php foreach ($templates->library as $key => $definition): ?>
            <li>
              <a href="<?= $escape($url($key)) ?>" <?= $current($key) ?>>
                <?= $icon('template') ?> <span><?= $escape($templateName($definition['name'])) ?></span>
                <small><?= $definition['kind'] === 'type' ? 'Entry' : ucfirst($definition['kind']) ?></small>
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
    <a href="<?= $escape($url('settings')) ?>"><?= $icon('settings') ?> Settings</a>
    <button type="button" data-theme-switch aria-label="Switch to light theme" hidden><?= $icon('sun') ?><?= $icon('moon') ?></button>
  </footer>
</aside>
