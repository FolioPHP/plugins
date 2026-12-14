<?php
declare(strict_types=1);

namespace Plugins\Cms\Content;

use Framework\Content\ContentItem;
use Framework\Core\Config;
use Framework\Core\Store;
use Framework\Page\Page;
use Framework\Page\Site;
use Framework\Render\Renderer;
use InvalidArgumentException;

/** Track the source files behind one record, including translation fallbacks. */
final readonly class LanguageFiles
{
	private string $file;
	private string $default;
	private array $dependencies;
	public string $revision;

	public function __construct(
		private Page|ContentItem $record,
		private string $language,
		private string $blueprint,
		?array $shared,
	) {
		$dir = $record instanceof Page ? $record->fieldsPath() : $record->path();
		Revisions::directory($dir, allowRoot: $record instanceof Site);
		$format = $record->dataFormat();
		if (!in_array($format, ['txt', 'json', 'php'], true)) {
			throw new InvalidArgumentException('Unsupported field format.');
		}
		$this->file = self::path($dir, $language, $format);
		$this->default = self::path($dir, Config::get()->defaultLang, $format);
		$files = [$this->file, $blueprint];
		if ($this->translated()) $files[] = $this->default;
		if ($shared) $files[] = Blueprint::file($shared['dir']);
		$this->dependencies = $files;
		$this->revision = Revisions::revision(...$files);
	}

	private static function path(string $dir, string $language, string $format): string
	{
		$file = "$dir/$language.$format";
		if (!preg_match('/^[a-z0-9_-]+$/D', $language) || is_link($file) || !is_file($file)) {
			throw new InvalidArgumentException('Expected a regular language file.');
		}
		return $file;
	}

	public function translated(): bool
	{
		return $this->file !== $this->default;
	}

	public function save(array $changes, ?array $blueprint): array
	{
		$config = Config::get();
		$defaults = Store::loadFile($this->default);
		$values = $this->translated() ? Store::loadFile($this->file) : $defaults;
		$files = [];
		foreach ($changes as $key => $value) {
			$stored = array_key_exists("_$key", $defaults) ? "_$key" : $key;
			if (str_starts_with((string)$stored, '_')) {
				if ($this->translated()) throw new InvalidArgumentException('Edit shared fields in the default language.');
				if (array_key_exists(substr($stored, 1), $defaults + $changes) && $stored === $key) {
					throw new InvalidArgumentException("The shared field $stored conflicts with an existing field.");
				}
			}
			$values[$stored] = Fields::fileValue($this->file, $value);
			// Folio prunes translation keys missing from the default language.
			if ($this->translated() && !array_key_exists($key, $defaults)) {
				$files[$this->default] ??= $defaults;
				$files[$this->default][$key] = '';
			}
		}
		$files[$this->file] = $values;
		if ($blueprint !== null) $files[$this->blueprint] = $blueprint;
		Store::checkDirectory(Config::roots()['website'], $config->cachePath . '/pages');
		Store::checkDirectory(Config::roots()['website'], $config->publicPath . '/generated-assets');
		Revisions::saveFiles($files, $this->revision, $this->dependencies);
		if ($changes) Renderer::purgeCache($config->cachePath, $config->publicPath);
		return Store::loadLangFields(dirname($this->file), $this->language, $this->record->dataFormat());
	}
}
