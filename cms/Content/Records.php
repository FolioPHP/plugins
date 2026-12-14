<?php
declare(strict_types=1);

namespace Plugins\Cms\Content;

use Framework\Content\ContentItem;
use Framework\Page\Page;
use Framework\Page\PageRepository;
use Framework\Page\Site;

/** One index for navigation, field ownership and blueprint scaffolding. */
final readonly class Records
{
	public array $types;
	public array $items;
	public array $pages;
	public array $all;
	public Templates $templates;

	public function __construct(public PageRepository $repository)
	{
		$types = [];
		foreach ($repository->content->types() as $id) {
			$dir = $repository->content->type((string)$id);
			if (is_dir($dir) && !is_link($dir)) $types[$id] = $dir;
		}
		$this->types = $types;
		$this->templates = new Templates($repository, $this->types);
		$records = ['site' => $repository->site];
		foreach ($repository->all() as $page) {
			if (!$page->isVirtual()) $records[self::key($page)] = $page;
		}
		$this->pages = $records;
		$items = [];
		foreach ($this->types as $id => $dir) {
			$list = [];
			foreach ($repository->content->find((string)$id) as $item) {
				if (!is_link($item->path())) {
					$list[self::key($item)] = $item;
				}
			}
			uasort($list, static fn(ContentItem $a, ContentItem $b) => strnatcasecmp($a->path(), $b->path()));
			$items[$id] = $list;
			$records += $list;
		}
		$this->items = $items;
		$this->all = $records;
	}

	public static function key(Page|ContentItem $record): string
	{
		return match (true) {
			$record instanceof Site => 'site',
			$record instanceof ContentItem => 'content/' . $record->id(),
			default => 'page/' . $record->id(),
		};
	}
}
