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

final class Media
{
	public const FORMATS = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_AVIF => 'avif'];

	public static function root(Page|ContentItem $record): string
	{
		return $record instanceof Site ? Config::get()->imagesPath : $record->path();
	}

	public static function galleries(Page|ContentItem $record): bool
	{
		return $record instanceof ContentItem || $record instanceof Site;
	}

	/** The empty key holds files directly on the model. Page subfolders are pages. */
	public static function groups(Page|ContentItem $record): array
	{
		$root = self::root($record);
		if (realpath($root) !== $root) return ['' => []];
		$dirs = ['' => $root];
		if (self::galleries($record)) {
			foreach (Store::filesMap($root) as $name => $dir) {
				if (is_dir($dir) && !is_link($dir) && !str_starts_with((string)$name, '_backup_')) {
					$dirs[$name] = $dir;
				}
			}
		}

		return array_map(self::images(...), $dirs);
	}

	private static function images(string $dir): array
	{
		$files = array_filter(Image::scanImages($dir), static fn(string $path) => !is_link($path));
		natcasesort($files);
		return array_values($files);
	}

	/** Count each entry once per name, including how many already have a designated cover. */
	public static function coverCounts(array $items, ?string $cover): array
	{
		$matches = [];
		$covered = 0;
		foreach ($items as $item) {
			$dir = $item->path();
			if (realpath($dir) !== $dir) continue;
			$names = [];
			foreach (self::images($dir) as $file) {
				$names[Store::stripOrder(pathinfo($file, PATHINFO_FILENAME))] = true;
			}
			$current = $cover !== null && isset($names[Store::stripOrder($cover)]);
			if ($current) $covered++;
			foreach ($names as $name => $_) {
				$matches[$name] ??= ['count' => 0, 'retained' => 0];
				$matches[$name]['count']++;
				if ($current) $matches[$name]['retained']++;
			}
		}
		return ['total' => count($items), 'covered' => $covered, 'matches' => (object)$matches];
	}

	public static function summary(ContentItem $item, ?string $cover): array
	{
		$groups = self::groups($item);
		$primary = $cover !== null ? array_find($groups[''], static fn($file) => Image::matches($file, $cover)) : null;
		$images = array_merge(...array_values($groups));
		return [$primary ?? $images[0] ?? null, count($images), count($groups) - 1];
	}

	public static function validateStem(string $name): void
	{
		if (!preg_match('/^[a-zA-Z0-9_-]{1,120}$/D', $name) || Store::stripOrder($name) === '') {
			throw new InvalidArgumentException('Use a filename of up to 120 letters, digits, hyphens or underscores.');
		}
	}

	/** Validate the entire selection before creating a folder or writing any images. */
	public static function files(array $upload, ?string $cover = null): array
	{
		$names = $upload['name'] ?? [];
		if (!is_array($names) || !$names || count($names) > ($cover === null ? 12 : 1)) {
			throw new InvalidArgumentException('Check the number of selected images.');
		}

		$files = [];
		foreach ($names as $i => $name) {
			$tmp = $upload['tmp_name'][$i] ?? '';
			if (($upload['error'][$i] ?? null) !== UPLOAD_ERR_OK || !is_string($name) || !is_uploaded_file($tmp)) {
				throw new InvalidArgumentException('Select a valid image within the upload limit.');
			}
			$info = @getimagesize($tmp);
			$ext = self::FORMATS[$info[2] ?? 0] ?? null;
			if (!$ext || $info[0] * $info[1] > 24000000 || !@imagecreatefromstring(file_get_contents($tmp))) {
				throw new InvalidArgumentException('Use JPEG, PNG, WebP or AVIF images up to 24 megapixels.');
			}
			$stem = $cover ?? trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', pathinfo($name, PATHINFO_FILENAME)), '-_');
			self::validateStem($stem);
			$key = strtolower(Store::stripOrder($stem));
			if (isset($files[$key])) {
				throw new InvalidArgumentException("Duplicate image name $stem.");
			}
			$files[$key] = ["$stem.$ext", $tmp];
		}
		return $files;
	}

	public static function checkNames(string $dir, array $keys, ?string $except = null): void
	{
		foreach (Image::scanImages($dir) as $path) {
			$key = strtolower(Store::stripOrder(pathinfo($path, PATHINFO_FILENAME)));
			if ($path !== $except && in_array($key, $keys, true)) {
				throw new InvalidArgumentException("An image named $key already exists.");
			}
		}
	}

	public static function writeNew(string $path, string $tmp): void
	{
		$name = basename($path);
		$file = @fopen($path, 'xb');
		if (!$file) throw new InvalidArgumentException("Could not create $name.");
		try {
			$written = fwrite($file, file_get_contents($tmp));
			if ($written !== filesize($tmp)) throw new InvalidArgumentException("Could not finish writing $name.");
		} catch (\Throwable $error) {
			unlink($path);
			throw $error;
		} finally {
			fclose($file);
		}
	}

	public static function write(string $dir, array $files): void
	{
		self::checkNames($dir, array_map('strval', array_keys($files)));
		$created = [];
		try {
			foreach ($files as [$name, $tmp]) {
				self::writeNew("$dir/$name", $tmp);
				$created[] = "$dir/$name";
			}
		} catch (\Throwable $error) {
			foreach ($created as $path) unlink($path);
			throw $error;
		}
	}
}
