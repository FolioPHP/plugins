<?php
declare(strict_types=1);

namespace Plugins\Cms\Content;

use Framework\Assets\Image;
use Framework\Content\ContentItem;
use Framework\Core\Config;
use Framework\Core\Store;
use Framework\Page\Page;
use Framework\Page\Site;
use InvalidArgumentException;
use Throwable;

/** One record's direct images and immediate galleries. Never accept a path from the browser. */
final class MediaLibrary
{
	public readonly array $groups;
	public readonly string $revision;
	public readonly bool $galleries;
	private readonly string $root;
	private array $translations = [];
	private array $paths = [];

	public function __construct(Page|ContentItem $record, private readonly ?string $cover)
	{
		$this->root = Media::root($record);
		$this->galleries = Media::galleries($record);
		$this->groups = Media::groups($record);
		$version = [$this->root, $cover];
		foreach ($this->groups as $gallery => $files) {
			$dir = $this->root . ($gallery === '' ? '' : "/$gallery");
			$version[] = [$dir, is_dir($dir) ? fileinode($dir) : null];
			foreach ($files as $file) {
				$version[] = [$file, fileinode($file), filemtime($file), filesize($file)];
			}
			if ($record instanceof Site && realpath($dir) === $dir) {
				$this->readTranslations($dir);
			}
		}
		$this->revision = hash('sha256', serialize([$version, $this->paths, $this->translations]));
	}

	/** Only global raster images use Folio's language files. Page and entry files are content. */
	private function readTranslations(string $dir): void
	{
		$config = "$dir/config.php";
		if (is_link($config)) return;
		$format = Store::loadFile($config)['data_format'] ?? 'txt';
		if (!in_array($format, ['txt', 'json', 'php'], true)) return;
		$paths = [];
		foreach (Config::get()->supportedLangs as $lang) {
			$file = "$dir/$lang.$format";
			if (is_link($file) || (file_exists($file) && !is_file($file))) return;
			$paths[$lang] = $file;
		}
		$this->paths[$dir] = $paths;
		foreach ($paths as $file) {
			$this->translations[$file] = Store::loadFile($file, textOnly: true);
		}
	}

	public function alt(string $file, string $lang): ?string
	{
		$path = $this->paths[dirname($file)][$lang] ?? null;
		if (!$path || strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'svg') return null;
		$key = Store::stripOrder(pathinfo($file, PATHINFO_FILENAME));
		return (string)($this->translations[$path][$key] ?? $this->translations[$path]["# $key"] ?? '');
	}

	public function isCover(string $file): bool
	{
		return $this->cover !== null && dirname($file) === $this->root && Image::matches($file, $this->cover);
	}

	public static function submit(Page|ContentItem $record, ?string $cover, string $lang, string $action, array $input, array $upload): void
	{
		$lock = Revisions::lock('media');
		try {
			$library = new self($record, $cover);
			if (($input['media_revision'] ?? null) !== $library->revision) {
				throw new InvalidArgumentException('The images changed. Reload before editing.', 409);
			}
			if ($record instanceof Site && !file_exists($library->root)) {
				$assets = dirname($library->root);
				if (is_link($assets) || is_link($library->root) || !@mkdir($library->root, 0755, true)) {
					throw new InvalidArgumentException('Cannot create the images folder.');
				}
			}
			Revisions::directory($library->root);
			if ($action === 'upload') {
				$library->upload($input['gallery'] ?? '', $upload);
				return;
			}
			$gallery = $input['gallery'] ?? '';
			if (!is_string($gallery) || !isset($library->groups[$gallery])) {
				throw new InvalidArgumentException('Choose an existing gallery.');
			}
			if ($action === 'gallery') {
				$library->gallery($gallery, $input);
			} else {
				$library->image($gallery, $lang, $input, $upload);
			}
		} finally {
			fclose($lock);
		}
	}

	private function directory(string $gallery): string
	{
		if (!isset($this->groups[$gallery])) throw new InvalidArgumentException('Choose an existing gallery.');
		$dir = $gallery === '' ? $this->root : "$this->root/$gallery";
		Revisions::directory($dir);
		return $dir;
	}

	private function newGallery(mixed $name): string
	{
		if (!$this->galleries || !is_string($name) || !preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_-]{0,79}$/D', $name)) {
			throw new InvalidArgumentException('Choose a valid gallery name for this record.');
		}
		foreach (Store::filesMap($this->root) as $entry => $_) {
			if (strcasecmp((string)$entry, $name) === 0) throw new InvalidArgumentException('That gallery name is taken.');
		}
		return "$this->root/$name";
	}

	private function upload(mixed $name, array $upload): void
	{
		$files = Media::files($upload);
		if (is_string($name) && isset($this->groups[$name])) {
			Media::write($this->directory($name), $files);
			return;
		}
		$dir = $this->newGallery($name);
		if (!@mkdir($dir, 0755)) throw new InvalidArgumentException('Could not create the gallery.');
		try {
			Media::write($dir, $files);
		} catch (Throwable $error) {
			@rmdir($dir);
			throw $error;
		}
	}

	private function gallery(string $gallery, array $input): void
	{
		if (!$this->galleries) throw new InvalidArgumentException('Pages cannot contain galleries.');
		if ($gallery === '') {
			$dir = $this->newGallery($input['name'] ?? null);
			if (!@mkdir($dir, 0755)) throw new InvalidArgumentException('Could not create the gallery.');
			return;
		}
		$dir = $this->directory($gallery);
		// Avoid moving unrelated files or subdirectories along with a gallery.
		$allowed = [...$this->groups[$gallery], ...array_values($this->paths[$dir] ?? []), "$dir/.DS_Store"];
		if (isset($this->paths[$dir])) $allowed[] = "$dir/config.php";
		foreach (new \FilesystemIterator($dir) as $entry) {
			if ($entry->isLink() || !$entry->isFile() || !in_array($entry->getPathname(), $allowed, true)) {
				throw new InvalidArgumentException('This gallery contains other files. Manage its folder outside the panel.');
			}
		}
		if (isset($input['archive'])) {
			if ($this->groups[$gallery]) throw new InvalidArgumentException('Empty the gallery before archiving it.');
			Revisions::archive($dir);
		} elseif (!@rename($dir, $this->newGallery($input['name'] ?? null))) {
			throw new InvalidArgumentException('Could not rename this gallery.');
		}
	}

	private function image(string $gallery, string $lang, array $input, array $upload): void
	{
		$dir = $this->directory($gallery);
		$file = array_find($this->groups[$gallery], static fn($path) => basename($path) === ($input['file'] ?? null));
		if (!$file || realpath($file) !== $file) throw new InvalidArgumentException('Choose an existing image.');
		$cover = $this->isCover($file);
		if (isset($input['archive'])) {
			if ($cover) throw new InvalidArgumentException('The blueprint requires this cover image.');
			Revisions::archive($file);
			return;
		}

		$destination = $input['destination'] ?? $gallery;
		$name = $input['name'] ?? null;
		if (!is_string($name) || !is_string($destination)) throw new InvalidArgumentException('Choose a filename and folder.');
		$folder = $this->directory($destination);
		$stem = pathinfo($file, PATHINFO_FILENAME);
		$ext = pathinfo($file, PATHINFO_EXTENSION);
		if ($name !== $stem) Media::validateStem($name);
		$target = "$folder/$name.$ext";
		$replacement = null;
		if (($upload['error'][0] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
			[$filename, $replacement] = array_first(Media::files($upload, 'replacement'));
			$format = strtolower($ext) === 'jpeg' ? 'jpg' : strtolower($ext);
			if (pathinfo($filename, PATHINFO_EXTENSION) !== $format) {
				throw new InvalidArgumentException("Choose a replacement in the same format (.$ext).");
			}
		}
		if ($cover && ($file !== $target || !$replacement)) {
			throw new InvalidArgumentException('Replace the cover without changing its filename or folder.');
		}
		if ($file !== $target) {
			Media::checkNames($folder, [strtolower(Store::stripOrder($name))], $file);
			if (file_exists($target) || is_link($target)) throw new InvalidArgumentException('That filename is taken.');
		}
		$updates = [];
		if ($this->root === Config::get()->imagesPath && strtolower($ext) !== 'svg') {
			$updates = $this->altChanges($dir, $folder, Store::stripOrder($stem), Store::stripOrder($name), $lang, $input['alt'] ?? null);
		}
		$revision = Revisions::revision(...array_keys($updates));
		$backup = null;
		$writtenReplacement = false;
		if ($replacement) {
			$backup = Revisions::archive($file);
		} elseif ($file !== $target && !@rename($file, $target)) {
			throw new InvalidArgumentException('Could not move this image.');
		}
		try {
			if ($replacement) {
				Media::writeNew($target, $replacement);
				$writtenReplacement = true;
			}
			if ($updates) Revisions::saveFiles($updates, $revision);
		} catch (Throwable $error) {
			if ($backup) {
				if ($writtenReplacement) unlink($target);
				rename($backup, $file);
			} elseif ($file !== $target) {
				rename($target, $file);
			}
			throw $error;
		}
	}

	private function altChanges(string $dir, string $folder, string $old, string $new, string $lang, mixed $alt): array
	{
		if (!isset($this->paths[$dir], $this->paths[$folder])) {
			throw new InvalidArgumentException('Check the gallery configuration and language files.');
		}
		if (is_string($alt)) $alt = str_replace(["\r\n", "\r"], "\n", $alt);
		if ($alt !== null && (!is_string($alt) || preg_match('/^\h*-{3,}\h*$/m', $alt))) {
			throw new InvalidArgumentException('Use plain alt text without field separators.');
		}
		$updates = [];
		foreach ($this->paths[$dir] as $locale => $from) {
			if ($dir === $folder && $old === $new && $locale !== $lang) continue;
			$to = $this->paths[$folder][$locale];
			$source = $this->translations[$from];
			$value = $source[$old] ?? $source["# $old"] ?? '';
			if ($locale === $lang && $alt !== null) $value = trim($alt);
			if ($from !== $to || $old !== $new) {
				$existing = $this->translations[$to][$new] ?? $this->translations[$to]["# $new"] ?? '';
				if ($existing !== '' && $existing !== $value) {
					throw new InvalidArgumentException('The destination already has alt text for this name.');
				}
				$updates[$from] = $source;
				unset($updates[$from][$old], $updates[$from]["# $old"]);
			}
			$updates[$to] ??= $this->translations[$to];
			unset($updates[$to]["# $new"]);
			$updates[$to][$new] = $value;
		}
		if (!is_file("$folder/config.php")) $updates["$folder/config.php"] = ['data_format' => 'txt'];
		return $updates;
	}
}
