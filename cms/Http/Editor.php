<?php
declare(strict_types=1);

namespace Plugins\Cms\Http;

use Framework\Content\ContentItem;
use Framework\Core\Plugins;
use Framework\Core\Store;
use Framework\Page\Page;
use Framework\Page\Site;
use InvalidArgumentException;
use Plugins\Cms\Content\Blueprint;
use Plugins\Cms\Content\Fields;
use Plugins\Cms\Content\LanguageFiles;
use Plugins\Cms\Content\Records;
use Plugins\Cms\Content\Revisions;
use Plugins\Cms\Content\Templates;

/** The selected tab and the exact values against which its form was built. */
final readonly class Editor
{
	public Page|ContentItem|null $record;
	public Page|ContentItem|null $mediaRecord;
	public ?string $type;
	public ?string $cover;
	public ?string $pageOwner;
	public ?string $pageKey;
	public ?Page $editorPage;
	public ?array $template;
	public ?array $applied;
	public ?string $shared;
	public array $inherited;
	public array $blueprint;
	public ?string $blueprintFile;
	public array $definitions;
	public ?string $defaultsFile;
	public array $defaults;
	public ?string $revision;
	public array $source;
	public ?LanguageFiles $files;

	public function __construct(
		public Records $records,
		public string $target,
		public string $lang,
	) {
		$templates = $records->templates;
		$record = $records->all[$target] ?? null;
		$this->record = $record;
		$this->pageOwner = str_starts_with($target, 'blueprint/') ? substr($target, 10) : null;
		$this->pageKey = $target === 'settings' ? 'site' : ($this->pageOwner ?? ($record instanceof Page ? $target : null));
		$page = $this->pageKey !== null ? $records->pages[$this->pageKey] ?? null : null;
		if ($this->pageOwner !== null && !$page) {
			throw new InvalidArgumentException('Unknown page', 404);
		}
		$this->editorPage = $page;
		$this->template = $this->pageOwner !== null
			? ['kind' => 'page', 'name' => $page->id(), 'dir' => $page->fieldsPath(), 'label' => 'Blueprint', 'pages' => [$page]]
			: ($templates->library[$target] ?? null);
		$this->mediaRecord = $target === 'images' ? $records->repository->site : ($record instanceof Site ? null : $record);
		$this->type = $this->resolveType();
		$this->applied = $page && !$page instanceof Site ? $templates->pages[$page->id()] : null;
		$this->shared = $this->applied['shared'] ?? null;
		$shared = $this->shared ? $templates->library[$this->shared] : null;

		$dir = $this->template['dir'] ?? ($this->type !== null ? $records->types[$this->type] : $record?->fieldsPath());
		$this->blueprintFile = $dir ? Blueprint::file($dir) : null;
		$this->defaultsFile = $this->template && !$this->pageOwner ? Templates::fieldsFile($this->template) : null;
		$this->files = $record ? new LanguageFiles($record, $lang, $this->blueprintFile, $shared) : null;
		// Hash the files before reading them. A concurrent change will invalidate this form.
		$this->revision = match (true) {
			$this->defaultsFile !== null => Revisions::revision($this->defaultsFile, $this->blueprintFile),
			$this->pageOwner !== null => Revisions::revision($this->blueprintFile),
			default => null,
		};
		$this->inherited = $shared ? Blueprint::template($shared)['fields'] : [];
		$this->blueprint = match (true) {
			!$dir => ['fields' => []],
			$this->type !== null => Blueprint::template($templates->library['template/type/' . $this->type], $records->items[$this->type]),
			$this->defaultsFile !== null => Blueprint::template($this->template,
				$this->template['kind'] === 'type' ? $records->items[$this->template['name']] : []),
			is_file($this->blueprintFile) => Blueprint::read($dir),
			default => ['fields' => Blueprint::seed(array_diff_key($page->sourceFields(), $this->inherited))],
		};
		$this->cover = $this->type === null ? null : ($this->blueprint['cover'] ?? null);
		$this->definitions = $this->template
			? $this->blueprint['fields']
			: $this->inherited + $this->blueprint['fields'];
		$this->defaults = $this->defaultsFile ? Store::loadFile($this->defaultsFile) : [];
		$this->source = $record?->sourceFields() ?? [];
	}

	public function controls(): array
	{
		$editable = array_diff_key($this->definitions, $this->sharedFields());
		return Fields::controls($editable, $this->source);
	}

	public function sharedFields(): array
	{
		if (!$this->files?->translated()) return [];
		return array_filter($this->definitions, fn($key) => str_starts_with((string)$key, '_')
			|| array_key_exists("_$key", $this->source), ARRAY_FILTER_USE_KEY);
	}

	public function version(): string
	{
		return hash('sha256', serialize([
			$this->target, $this->lang, $this->source, $this->files->revision, $this->definitions,
		]));
	}

	public function required(): array
	{
		return match ($this->template['kind'] ?? null) {
			'type' => ['title', ...array_keys(Plugins::get('contentTypes', $this->template['name']) ?? [])],
			'local', 'global' => ['title', 'meta_title', 'meta_description'],
			default => ['title'],
		};
	}

	private function resolveType(): ?string
	{
		if ($this->record instanceof ContentItem) return $this->record->type();
		if ($this->record || $this->template || in_array($this->target, ['images', 'settings'], true)) return null;

		$type = substr($this->target, 5);
		if (!str_starts_with($this->target, 'type/') || !isset($this->records->types[$type])) {
			throw new InvalidArgumentException('Unknown record', 404);
		}
		return $type;
	}
}
