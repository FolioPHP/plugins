<?php
declare(strict_types=1);

namespace Plugins\Cms\Content;

use Framework\Core\Config;
use Framework\Core\Plugins;
use Framework\Core\Store;
use Framework\Page\Page;
use Framework\Page\PageRepository;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class Create
{
	private const PAGE_LAYOUT = <<<'HTML'
		<article class="container">
		  <h1><?= htmlspecialchars((string)$page->title) ?></h1>
		  <?= $page->image('cover')?->resize(width: 960) ?>
		  <p><?= nl2br(htmlspecialchars((string)$page->text)) ?></p>
		</article>
		HTML;

	private static function slug(mixed $slug): string
	{
		if (!is_string($slug) || strlen($slug) > 80 || !preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $slug)) {
			throw new InvalidArgumentException('Use lowercase letters, digits and hyphens for the slug.');
		}
		return $slug;
	}

	public static function pageSlug(PageRepository $repository, Page $parent, string $lang, mixed $value, ?Page $current = null): string
	{
		$config = Config::get();
		$slug = self::slug($value);
		$url = rtrim($parent->url($lang), '/') . '/' . $slug;
		if (Plugins::routes($url) || file_exists($config->publicPath . $url) || in_array(trim($url, '/'), $config->supportedLangs, true)) {
			throw new InvalidArgumentException("The URL $url is reserved.");
		}
		foreach ($repository->all() as $page) {
			if ($page !== $current && $page->url($lang) === $url) {
				throw new InvalidArgumentException("The URL $url is already in use.");
			}
		}
		return $slug;
	}

	private static function title(mixed $title): string
	{
		if (!is_string($title) || !preg_match('/^[^\x00-\x1f<>\[{][^\x00-\x1f<>]{0,159}$/uD', trim($title))) {
			throw new InvalidArgumentException('Enter a plain title up to 160 characters.');
		}
		return trim($title);
	}

	/** Reuse the same directory and collision checks as php folio create. */
	private static function folder(string $kind, string $path, callable $populate): string
	{
		$lock = Revisions::lock('creation');
		try {
			$dir = Store::createFolder($kind, $path);
			return self::populate($dir, $populate);
		} catch (RuntimeException $error) {
			throw new InvalidArgumentException($error->getMessage(), previous: $error);
		} finally {
			fclose($lock);
		}
	}

	/** Only called for new folders. An unsuccessful creation must be retryable. */
	private static function populate(string $dir, callable $write): string
	{
		try {
			$write($dir);
			return $dir;
		} catch (Throwable $error) {
			Store::removeTree($dir);
			throw $error;
		}
	}

	public static function page(PageRepository $repository, Templates $templates, array $input): string
	{
		$config = Config::get();
		$slug = self::slug($input['slug'] ?? null);
		$title = self::title($input['title'] ?? null);
		$id = $input['parent'] ?? '';
		$parent = $id === '' ? $repository->site : (is_string($id) ? $repository->findById($id) : null);
		if (!$parent?->isRoutable() || $parent->isVirtual() || $parent->id() === 'home' || in_array($slug, ['home', 'error', 'template'], true)) {
			throw new InvalidArgumentException('Choose an ordinary parent page and a non-reserved slug.');
		}

		foreach ($config->supportedLangs as $lang) {
			self::pageSlug($repository, $parent, $lang, $slug);
		}

		$mode = $templates->mode($input['template'] ?? 'unset');
		$scope = $parent === $repository->site ? 'local' : 'local/' . $parent->id();
		$shared = $templates->library['template/' . ($mode === 'inherit' ? $scope : 'global/' . $mode)] ?? null;
		$plugin = $repository->namedTemplate($mode);
		$format = $shared ? Store::requireArray($shared['dir'] . '/config.php')['data_format']
			: ($plugin?->config['data_format'] ?? $repository->site->dataFormat());
		if (!in_array($format, ['txt', 'json', 'php'], true)) throw new InvalidArgumentException('Unsupported field format.');
		$fields = ['title' => $title, 'meta_title' => $title];
		if ($plugin?->isPlugin()) {
			$fields += $plugin->fields();
		} elseif (!$shared) {
			$fields['text'] = '';
		}
		$inherited = $shared ? Blueprint::template($shared)['fields'] : [];
		$local = array_diff_key($fields + ['meta_description' => '', 'publish_date' => ''], $inherited);
		$path = substr($parent->path() . '/' . $slug, strlen($config->pagesPath) + 1);
		$filename = "{$config->defaultLang}.$format";
		$dir = self::folder('page', $path, static function (string $dir) use ($mode, $filename, $fields, $local) {
			Store::writeFile("$dir/config.php", ['template' => $mode]);
			Store::writeFile("$dir/$filename", $fields);
			Store::putContents("$dir/template.php", self::PAGE_LAYOUT);
			Blueprint::create($dir, $local);
		});
		return 'page/' . Store::folderId($dir, $config->pagesPath);
	}

	public static function template(PageRepository $repository, array $input): string
	{
		$name = self::slug($input['slug'] ?? null);
		$format = $repository->site->pageConfig()['data_format'];
		self::folder('template', $name, static function (string $dir) use ($format) {
			Store::writeFile("$dir/fields.$format", ['text' => '']);
			Blueprint::create($dir, ['title' => '', 'meta_title' => '', 'meta_description' => '', 'text' => '']);
		});
		return 'template/global/' . $name;
	}

	public static function type(array $types, array $input): string
	{
		$slug = self::slug($input['slug'] ?? null);
		$raw = $input['fields'] ?? '';
		if (!ctype_alpha($slug[0]) || isset($types[$slug]) || !is_string($raw)) {
			throw new InvalidArgumentException('Use a unique content type starting with a letter.');
		}

		$fields = ['title' => ''];
		foreach (preg_split('/[\s,]+/', $raw, flags: PREG_SPLIT_NO_EMPTY) as $name) {
			if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]{0,63}$/D', $name) || isset($fields[$name]) || count($fields) >= 100) {
				throw new InvalidArgumentException('Use distinct field keys. Title is included automatically.');
			}
			$fields[$name] = '';
		}
		self::folder('content-type', $slug, static function (string $dir) use ($fields) {
			Store::writeFile("$dir/fields.txt", $fields);
			Blueprint::create($dir, $fields);
		});
		return 'type/' . $slug;
	}

	public static function entry(string $type, string $parent, ?string $cover, array $input, array $upload): string
	{
		$slug = self::slug($input['slug'] ?? null);
		$title = self::title($input['title'] ?? null);
		$dir = "$parent/$slug";
		$config = Config::get();
		foreach (Store::filesMap($parent) as $path) {
			if (Store::folderId($path, $parent) === $slug) {
				throw new InvalidArgumentException('An entry with this slug already exists.');
			}
		}
		$format = Store::requireArray("$parent/config.php")['data_format'];
		$files = $cover === null ? [] : Media::files($upload, $cover);
		Revisions::directory($parent);
		if (!@mkdir($dir, 0755)) {
			throw new InvalidArgumentException('Could not create the entry folder.');
		}
		self::populate($dir, static function (string $dir) use ($files, $config, $format, $title) {
			Media::write($dir, $files);
			Store::writeFile("$dir/{$config->defaultLang}.$format", ['title' => $title]);
		});
		return "content/$type/$slug";
	}
}
