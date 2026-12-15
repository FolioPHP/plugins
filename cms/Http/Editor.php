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
	public string $owner;
	public ?string $configFile;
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
	public bool $editingDefaults;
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
		// Tabs resolve to the same sidebar record. Only Fields edits its language file.
		[$section, $key] = array_pad(explode('/', $target, 2), 2, null);
		$settings = $section === 'settings' && $key !== null;
		$blueprint = $section === 'blueprint' && $key !== null;
		$this->editingDefaults = str_starts_with($target, 'defaults/type/');
		$owner = match (true) {
			$target === 'settings' => 'site',
			$settings, $blueprint, $this->editingDefaults, str_starts_with($target, 'template/type/') => $key,
			default => $target,
		};
		$this->owner = $owner;
		$record = $records->all[$owner] ?? null;
		$this->record = $records->all[$target] ?? null;
		$page = $records->pages[$owner] ?? null;
		$type = $record instanceof ContentItem ? $record->type() : null;
		if (str_starts_with($owner, 'type/') && isset($records->types[substr($owner, 5)])) {
			$type = substr($owner, 5);
		}
		if (($blueprint && !$record) || ($settings && (($type === null && !$page) || $page instanceof Site))) {
			throw new InvalidArgumentException('Unknown record', 404);
		}
		$this->configFile = $settings ? ($page?->path() ?? $records->types[$type]) . '/config.php' : null;
		$this->pageOwner = $blueprint && $page ? $owner : null;
		$this->pageKey = $page ? $owner : null;
		$this->editorPage = $page;
		$this->template = $this->pageOwner !== null
			? ['kind' => 'page', 'name' => $page->id(), 'dir' => $page->fieldsPath(), 'label' => 'Blueprint', 'pages' => [$page]]
			: ($templates->library[$blueprint ? 'template/type/' . $type : $target] ?? null);
		if (!$page && $type === null && !$this->template && !in_array($target, ['images', 'fonts'], true)) {
			throw new InvalidArgumentException('Unknown record', 404);
		}
		$this->mediaRecord = $target === 'images' ? $records->repository->site : ($record instanceof Site ? null : $this->record);
		$this->type = $type;
		$this->applied = $page && !$page instanceof Site ? $templates->pages[$page->id()] : null;
		$this->shared = $this->applied['shared'] ?? null;
		$shared = $this->shared ? $templates->library[$this->shared] : null;

		$dir = $this->template['dir'] ?? ($this->type !== null ? $records->types[$this->type] : $record?->fieldsPath());
		$this->blueprintFile = $dir ? Blueprint::file($dir) : null;
		$defaults = $this->editingDefaults ? $templates->library['template/' . $owner] : $this->template;
		$this->defaultsFile = $defaults && !$this->pageOwner ? Templates::fieldsFile($defaults) : null;
		$this->files = $this->record ? new LanguageFiles($record, $lang, $this->blueprintFile, $shared) : null;
		// Hash the files before reading them. A concurrent change will invalidate this form.
		$this->revision = match (true) {
			$settings => Revisions::revision($this->configFile),
			$this->editingDefaults => Revisions::revision($this->blueprintFile, $this->defaultsFile),
			$this->defaultsFile !== null => Revisions::revision($this->defaultsFile, $this->blueprintFile),
			$this->pageOwner !== null => Revisions::revision($this->blueprintFile),
			default => null,
		};
		$this->inherited = $shared ? Blueprint::template($shared)['fields'] : [];
		$this->blueprint = match (true) {
			!$dir => ['fields' => []],
			$this->type !== null => Blueprint::template($templates->library['template/type/' . $this->type], $records->items[$this->type]),
			$this->defaultsFile !== null => Blueprint::template($this->template),
			is_file($this->blueprintFile) => Blueprint::read($dir),
			default => ['fields' => Blueprint::seed(array_diff_key($page->sourceFields(), $this->inherited))],
		};
		$this->cover = $this->type === null ? null : ($this->blueprint['cover'] ?? null);
		$this->definitions = $this->template
			? $this->blueprint['fields']
			: $this->inherited + $this->blueprint['fields'];
		$this->defaults = $this->defaultsFile ? Store::loadFile($this->defaultsFile) : [];
		$this->source = $this->editingDefaults ? $this->defaults : ($this->record?->sourceFields() ?? []);
	}

	public function controls(): array
	{
		$editable = array_diff_key($this->definitions, $this->sharedFields());
		if ($this->editingDefaults) {
			// A required entry field can still start with an empty default.
			foreach ($editable as $key => $_) unset($editable[$key]['required']);
		}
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
}
