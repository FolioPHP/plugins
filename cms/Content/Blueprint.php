<?php
declare(strict_types=1);

namespace Plugins\Cms\Content;

use Framework\Core\Config;
use Framework\Core\Store;
use Framework\Page\PageRepository;
use Framework\Page\Site;
use InvalidArgumentException;
use Throwable;

/** All paths originate in the repository or template library, never the form. */
final class Blueprint
{
	public static function file(string $dir): string
	{
		$file = $dir . '/blueprint.php';
		if (realpath($dir) !== $dir || !str_starts_with($dir . '/', Config::get()->sitePath . '/')
			|| is_link($file) || (file_exists($file) && !is_file($file))) {
			throw new InvalidArgumentException('Choose a local blueprint without symbolic links.');
		}
		return $file;
	}

	public static function read(string $dir): array
	{
		$file = self::file($dir);
		if (!is_file($file)) {
			return ['fields' => []];
		}
		$relative = substr($file, strlen(Config::get()->sitePath) + 1);
		try {
			$data = Store::requireArray($file);
		} catch (Throwable $e) {
			throw new InvalidArgumentException("Cannot read $relative. Check the PHP array.", 422, $e);
		}
		// A bare field map is also valid when no collection settings are needed.
		if (!isset($data['fields']) || is_string($data['fields']['type'] ?? null)) {
			$data = ['fields' => $data];
		}
		if (!is_array($data['fields']) || (isset($data['cover']) && (!is_string($data['cover'])
			|| !preg_match('/^[a-zA-Z0-9_-]{1,120}$/D', $data['cover'])))) {
			throw new InvalidArgumentException("Invalid fields or cover in $relative.");
		}
		foreach ($data['fields'] as $name => $definition) {
			if (!is_array($definition)) {
				throw new InvalidArgumentException("Invalid field $name in $relative.");
			}
			self::validate((string)$name, $definition);
		}
		return $data;
	}

	public static function validate(string $name, array $field): void
	{
		$type = $field['type'] ?? null;
		if (!is_string($type) || !isset(Fields::types()[$type])
			|| !is_string($field['label'] ?? '') || !is_bool($field['required'] ?? false)
			|| (array_key_exists('richtext', $field) && ($type !== 'textarea' || !is_bool($field['richtext'])))
			|| !in_array($field['width'] ?? '1/1', ['1/1', '1/2'], true)
			|| (isset($field['rows']) && (!is_int($field['rows']) || $field['rows'] < 1 || $field['rows'] > 30))) {
			throw new InvalidArgumentException("Check the blueprint settings for $name.");
		}
		if ($type === 'select') {
			$options = $field['options'] ?? [];
			if (!is_array($options) || !$options || !array_is_list($options)
				|| !array_all($options, static fn($option) => is_string($option) && trim($option) !== '')
				|| count(array_unique($options)) !== count($options)) {
				throw new InvalidArgumentException("Enter unique choices for $name, one per line.");
			}
		}
	}

	/** Inference only seeds new files. It never decides how to render a saved field. */
	public static function seed(array $values): array
	{
		$fields = [];
		foreach ($values as $name => $value) {
			// A shared storage key and its public alias represent one editor control.
			if (str_starts_with((string)$name, '_')) {
				$name = substr($name, 1);
				if ($name === '') continue;
			}
			$type = match (true) {
				is_array($value) => 'json',
				is_bool($value) => 'toggle',
				is_float($value), is_int($value) => 'number',
				str_contains((string)$value, "\n"), mb_strlen((string)$value) > 85,
				$name === 'text', preg_match('/description|about_/', (string)$name) === 1 => 'textarea',
				default => 'text',
			};
			$fields[$name] = ['type' => $type];
		}
		return $fields;
	}

	public static function create(string $dir, array $values): void
	{
		$file = self::file($dir);
		$revision = Revisions::revision($file);
		if (!is_file($file)) {
			Revisions::save($file, ['fields' => self::seed($values)], $revision);
		}
	}

	public static function createSite(PageRepository $repository): void
	{
		$site = $repository->site;
		$dir = $site->fieldsPath();
		if (is_file("$dir/blueprint.php")) return;

		// Sync new sites first, then infer controls from the default language even on localized requests.
		$values = $site->sourceFields();
		$default = Config::get()->defaultLang;
		if ($site->lang() !== $default) $values = Store::loadLangFields($dir, $default, $site->dataFormat());
		self::create($dir, $values);
	}

	/** Infer missing definitions without creating site files when browsing. */
	public static function template(array $template, array $items = []): array
	{
		$dir = $template['dir'];
		if (is_file(self::file($dir))) return self::read($dir);
		$values = Store::loadFile(Templates::fieldsFile($template));
		foreach ($items as $item) {
			foreach ($item->sourceFields() as $key => $value) {
				if (!isset($values[$key]) || $values[$key] === '') $values[$key] = $value;
			}
		}
		return ['fields' => self::seed($values)];
	}

	private static function scaffold(Records $records): int
	{
		$created = 0;
		$templates = $records->templates;
		foreach ($templates->library as $template) {
			$file = self::file($template['dir']);
			$revision = Revisions::revision($file);
			if (is_file($file)) continue;
			$items = $template['kind'] === 'type' ? $records->items[$template['name']] : [];
			Revisions::save($file, self::template($template, $items), $revision);
			$created++;
		}
		foreach ($records->pages as $page) {
			$dir = $page->fieldsPath();
			if (!is_dir($dir) || is_link($dir)) continue;
			if (is_file(self::file($dir))) continue;
			$shared = $page instanceof Site ? null : ($templates->pages[$page->id()]['shared'] ?? null);
			$inherited = $shared ? self::read($templates->library[$shared]['dir'])['fields'] : [];
			self::create($dir, array_diff_key($page->sourceFields(), $inherited));
			$created++;
		}
		return $created;
	}

	public static function command(array $args): string
	{
		if ($args !== []) throw new InvalidArgumentException('Use php folio cms.blueprints without arguments.');
		$config = Config::get();
		$repository = new PageRepository($config, $config->defaultLang);
		$count = self::scaffold(new Records($repository));
		return "Created $count blueprint files.";
	}
}
