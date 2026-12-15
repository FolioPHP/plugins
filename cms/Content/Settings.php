<?php
declare(strict_types=1);

namespace Plugins\Cms\Content;

use Framework\Core\Config;
use Framework\Core\Plugins;
use Framework\Core\Store;
use Framework\Render\Renderer;
use InvalidArgumentException;
use Plugins\Cms\Http\Editor;

final class Settings
{
	public const QUALITY = ['low' => 'Smaller files', 'medium' => 'Balanced', 'high' => 'More detail'];

	public const FLAGS = [
		'caching' => 'Allow page caching',
		'show_header' => 'Show header',
		'show_footer' => 'Show footer',
		'indexable' => 'Allow search indexing',
	];

	public static function saveConfig(Editor $editor, array $input): void
	{
		$config = Config::get();
		$file = $editor->configFile;
		if (($input['revision'] ?? null) !== $editor->revision) {
			throw new InvalidArgumentException('Settings changed. Reload before saving.', 409);
		}
		$values = Store::requireArray($file);
		$page = $editor->editorPage;
		$formats = $page ? ['inherit', 'txt', 'json', 'php'] : ['txt', 'json', 'php'];
		if (!in_array($input['data_format'] ?? null, $formats, true)) {
			throw new InvalidArgumentException('Choose a data format.');
		}
		$values['data_format'] = $input['data_format'];
		if ($page) {
			if (!in_array($input['render_assets'] ?? null, ['inherit', 'external', 'inline'], true)) {
				throw new InvalidArgumentException('Choose how to render assets.');
			}
			$values['render_assets'] = $input['render_assets'];
			foreach (self::FLAGS as $key => $label) {
				if (!is_bool($values[$key] ?? null)) continue;
				if (!in_array($input[$key] ?? null, ['0', '1'], true)) {
					throw new InvalidArgumentException("Check the setting for $label.");
				}
				$values[$key] = $input[$key] === '1';
			}
			foreach ($config->supportedLangs as $lang) {
				$key = $lang . '_slug';
				if (!isset($values[$key]) || $values[$key] === ($input[$key] ?? null)) continue;
				$repository = $editor->records->repository;
				$values[$key] = Create::pageSlug($repository, $page->parent() ?? $repository->site, $lang, $input[$key] ?? null, $page);
			}
		}
		self::write($config, $file, $values, $editor->revision);
	}

	public static function save(Records $records, array $input): array
	{
		$config = Config::get();
		$file = Config::settingsFile();
		$revision = Revisions::revision($file);
		if (($input['revision'] ?? null) !== $revision) {
			throw new InvalidArgumentException('Site settings changed. Reload before saving.', 409);
		}
		$settings = Store::requireArray($file);
		$original = $settings;
		foreach (['dev_mode', 'performance_monitor', 'caching', 'minify_code'] as $name) {
			if (!in_array($input[$name] ?? null, ['0', '1'], true)) {
				throw new InvalidArgumentException('Check the site settings.');
			}
			$settings[$name] = $input[$name] === '1';
		}
		if (!$settings['dev_mode'] && ($input['confirm_disable'] ?? null) !== '1') {
			throw new InvalidArgumentException('Confirm that you want to close the panel.');
		}
		if (!in_array($input['image_quality'] ?? null, array_keys(self::QUALITY), true)) {
			throw new InvalidArgumentException('Choose an image quality preset.');
		}
		$settings['image_quality'] = $input['image_quality'];
		[$settings['supported_langs'], $settings['default_lang']] = self::languages($records, $settings, $input);
		if ($settings === $original) return $settings;

		self::write($config, $file, $settings, $revision);
		return $settings;
	}

	private static function write(Config $config, string $file, array $settings, string $revision): void
	{
		Store::checkDirectory(Config::roots()['website'], $config->cachePath . '/pages');
		Store::checkDirectory(Config::roots()['website'], $config->publicPath . '/generated-assets');
		Revisions::save($file, $settings, $revision);
		Renderer::purgeCache($config->cachePath, $config->publicPath);
	}

	private static function languages(Records $records, array $settings, array $input): array
	{
		$languages = $input['supported_langs'] ?? [];
		$default = $input['default_lang'] ?? null;
		$add = $input['add_languages'] ?? '';
		if (!is_array($languages) || !array_is_list($languages) || !is_string($add)) {
			throw new InvalidArgumentException('Check the language list.');
		}
		foreach ($languages as $code) {
			if (!in_array($code, $settings['supported_langs'], true)) {
				throw new InvalidArgumentException('Use Add languages to enable a new language.');
			}
		}
		// Folio synchronizes every translation against the default language files.
		if (!in_array($default, $languages, true)) {
			throw new InvalidArgumentException('Choose an active default language. Save new languages before making one the default.');
		}
		if (($default !== $settings['default_lang'] || array_diff($settings['supported_langs'], $languages))
			&& ($input['confirm_languages'] ?? null) !== '1') {
			throw new InvalidArgumentException('Confirm the changes to your languages and URLs.');
		}
		if (trim($add) !== '') {
			if (!$settings['dev_mode']) {
				throw new InvalidArgumentException('Save new languages in development mode first so Folio can create their files.');
			}
			foreach (explode(',', strtolower($add)) as $code) {
				$code = trim($code);
				if (!preg_match('/^[a-z]{2,3}(?:[-_][a-z0-9]{2,8})*$/D', $code) || strlen($code) > 35) {
					throw new InvalidArgumentException('Enter language codes like fr or pt-br, separated by commas.');
				}
				$languages[] = $code;
			}
		}
		if (count(array_unique($languages)) !== count($languages)) {
			throw new InvalidArgumentException('Use each language code only once.');
		}
		$added = array_diff($languages, $settings['supported_langs']);
		if ($added) self::checkNewLanguages($records, $added, $default);
		return [$languages, $default];
	}

	/** Language codes become URL prefixes and filenames during development sync. */
	private static function checkNewLanguages(Records $records, array $codes, string $default): void
	{
		$config = Config::get();
		foreach ($codes as $code) {
			if (Plugins::routes("/$code") || file_exists("$config->publicPath/$code")) {
				throw new InvalidArgumentException("The URL /$code is reserved.");
			}
		}
		foreach ($records->pages as $page) {
			$slug = $page->pageConfig()[$default . '_slug'] ?? null;
			if ($page->parent() === null && in_array($slug, $codes, true)) {
				throw new InvalidArgumentException("The URL /$slug already belongs to a page.");
			}
		}
		$dirs = [$config->sitePath, $config->imagesPath, ...array_map(static fn($record) => $record->path(), $records->all)];
		foreach ([$config->componentsPath, $config->imagesPath] as $root) {
			foreach (glob("$root/*", GLOB_ONLYDIR) ?: [] as $dir) $dirs[] = $dir;
		}
		foreach ($dirs as $dir) {
			foreach ($codes as $code) {
				$file = "$dir/$code.php";
				if (is_link($file) || (is_file($file) && !preg_match('/^<\?php\s+return\s*\[/', file_get_contents($file, length: 128)))) {
					throw new InvalidArgumentException("The filename $code.php is already in use. Choose another code.");
				}
			}
		}
	}
}
