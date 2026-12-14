<?php
declare(strict_types=1);

namespace Plugins\Cms\Content;

use Framework\Content\ContentItem;
use Framework\Core\Store;
use Framework\Page\Page;
use Framework\Page\PageRepository;
use Framework\Render\Renderer;
use InvalidArgumentException;

/**
 * Index known template folders. Panel targets never supply a filesystem path.
 */
final class Templates
{
	public private(set) array $library = [];
	public private(set) array $pages = [];
	public private(set) array $modes = ['unset' => 'Page only', 'inherit' => 'Inherit from parent'];

	public function __construct(PageRepository $repository, array $types)
	{
		foreach ($repository->templates() as $template) {
			$name = $template->name();
			if ($template->isPlugin()) {
				// Plugin folders belong to their author. Only site blueprints are editable.
				$this->modes[$name] = 'Plugin · ' . $name;
			} elseif (!is_link($template->path())) {
				if ($template->isLocal()) {
					$this->add('local', $name, $template->path());
				} elseif (!isset($this->modes[$name])) {
					$this->add('global', $name, $template->path());
					$this->modes[$name] = 'Global · ' . $name;
				}
			}
		}
		foreach ($types as $name => $dir) {
			$this->add('type', (string)$name, $dir);
		}

		// Respect Folio's actual resolution, including page-file fallback on a fields-only template.
		$folders = array_column($this->library, 'key', 'dir');
		foreach ($repository->all() as $page) {
			if ($page->isVirtual()) continue;
			$template = $page->template();
			$files = $page->templateFiles();
			$shared = $template ? ($folders[$template->path()] ?? null) : null;
			$layout = $files['template.php'] ?? $page->pageFiles()['template.php'] ?? null;
			$label = $shared ? $this->library[$shared]['label'] : ($layout ? 'Page template' : 'No template');
			if ($template?->isPlugin()) $label = $this->modes[$template->name()];
			if (($shared || $template?->isPlugin()) && !isset($files['template.php'])) {
				$label .= $layout ? ' · page layout' : ' · fields only';
			}
			$mode = $page->pageConfig()['template'] ?? 'inherit';
			if (!isset($this->modes[$mode])) {
				$label = "Missing $mode · " . $label;
			}
			$this->pages[$page->id()] = compact('shared', 'layout', 'label');
			if ($shared) {
				$this->library[$shared]['pages'][] = $page;
			}
		}
	}

	private function add(string $kind, string $name, string $dir): void
	{
		$key = rtrim("template/$kind/$name", '/');
		$label = match ($kind) {
			'local' => 'Inherited · ' . ($name === '' ? 'Site' : $name),
			'type' => 'Entries · ' . $name,
			'global' => 'Global · ' . $name,
		};
		$this->library[$key] = compact('key', 'kind', 'name', 'dir', 'label') + ['pages' => []];
	}

	public function mode(mixed $value): string
	{
		if (!is_string($value) || !isset($this->modes[$value])) {
			throw new InvalidArgumentException('Choose an available page template.');
		}
		return $value;
	}

	public static function render(Page $page, ContentItem $item): ?string
	{
		$file = dirname($item->path()) . '/template.php';
		if (!is_file($file) || realpath($file) !== $file) {
			return null;
		}
		return Renderer::renderTemplate($file, ['item' => $item] + Renderer::context($page));
	}

	public static function fieldsFile(array $template): string
	{
		$dir = $template['dir'];
		$format = Store::requireArray("$dir/config.php")['data_format'];
		if (!in_array($format, ['txt', 'json', 'php'], true)) {
			throw new InvalidArgumentException('Unsupported field format.');
		}
		$file = "$dir/fields.$format";
		if (realpath($dir) !== $dir || is_link($file) || (file_exists($file) && !is_file($file))) {
			throw new InvalidArgumentException('Choose a regular template file without symbolic links.');
		}
		return $file;
	}
}
