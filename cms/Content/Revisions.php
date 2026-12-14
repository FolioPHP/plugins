<?php
declare(strict_types=1);

namespace Plugins\Cms\Content;

use Framework\Core\Config;
use Framework\Core\Store;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/** Protect changes to site files and keep recoverable copies of originals. */
final class Revisions
{
	private static function storage(): string
	{
		$storage = Config::roots()['storage'] . '/cms';
		Store::checkDirectory(Config::roots()['website'], $storage);
		if (!is_dir($storage) && !mkdir($storage, 0700, true) && !is_dir($storage)) {
			throw new RuntimeException('Cannot create the CMS storage directory.');
		}
		if (realpath($storage) !== $storage || is_link("$storage/revisions")) {
			throw new InvalidArgumentException('Backups require a local storage folder without symbolic links.');
		}
		return $storage;
	}

	/** @return resource Close the handle in a finally block to release the lock. */
	public static function lock(string $name)
	{
		$path = self::storage() . "/$name.lock";
		if (is_link($path) || !($lock = @fopen($path, 'c')) || !flock($lock, LOCK_EX)) {
			throw new RuntimeException("Cannot lock $name.");
		}
		clearstatcache(true);
		return $lock;
	}

	public static function directory(string $dir, bool $allowRoot = false): void
	{
		Store::checkWritePath($dir);
		$root = Config::get()->sitePath;
		$inside = str_starts_with($dir, $root . '/') || ($allowRoot && $dir === $root);
		if (realpath($dir) !== $dir || !$inside || !is_writable($dir)) {
			throw new InvalidArgumentException('Choose a writable site folder without symbolic links.');
		}
	}

	public static function archive(string $path): string
	{
		$storage = self::storage();
		$relative = substr($path, strlen(Config::get()->sitePath));
		$archive = "$storage/revisions/" . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(6)) . $relative;
		if (!@mkdir(dirname($archive), 0700, true) || !@rename($path, $archive)) {
			throw new InvalidArgumentException('Could not archive this item.');
		}
		return $archive;
	}

	public static function revision(string ...$files): string
	{
		$hash = hash_init('sha256');
		foreach ($files as $file) {
			hash_update($hash, $file . ':' . (is_file($file) ? hash_file('sha256', $file) : 'new'));
		}
		return hash_final($hash);
	}

	public static function save(string $file, array $value, string $revision): void
	{
		self::saveFiles([$file => $value], $revision);
	}

	/** Check the whole form revision under one lock including dependencies that will stay untouched. */
	public static function saveFiles(array $files, mixed $revision, array $dependencies = []): void
	{
		$storage = self::storage();
		$lock = self::lock('templates');
		try {
			$settingsFile = Config::settingsFile();
			foreach ($files as $file => $_) {
				$siteFile = $file === $settingsFile || basename($file) === 'blueprint.php'
					|| (in_array(pathinfo($file, PATHINFO_FILENAME), Config::get()->supportedLangs, true)
						&& in_array(pathinfo($file, PATHINFO_EXTENSION), ['txt', 'json', 'php'], true));
				self::directory(dirname($file), allowRoot: $siteFile);
				if (is_link($file)) throw new InvalidArgumentException('Choose a regular file.');
			}
			if (self::revision(...array_unique([...$dependencies, ...array_keys($files)])) !== $revision) {
				throw new InvalidArgumentException('These settings changed. Reload before saving.', 409);
			}
			$originals = [];
			$stamp = gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4));
			foreach ($files as $file => $value) {
				if (is_file($file) && $value === Store::loadFile($file)) continue;
				$originals[$file] = is_file($file) ? file_get_contents($file) : null;
				if ($originals[$file] !== null) {
					$relative = substr($file, strlen(Config::get()->sitePath));
					Store::putContents("$storage/revisions/$stamp$relative.bak", $originals[$file]);
				}
			}
			$written = [];
			try {
				foreach ($originals as $file => $_) {
					// Older Folio releases silently write an empty file when JSON encoding fails.
					if (str_ends_with($file, '.json')) json_encode($files[$file], JSON_THROW_ON_ERROR);
					if ($file === $settingsFile) Config::writeSettings($files[$file]);
					else Store::writeFile($file, $files[$file]);
					$written[] = $file;
				}
			} catch (Throwable $e) {
				foreach ($written as $file) {
					if ($originals[$file] === null) unlink($file);
					else Store::putContents($file, $originals[$file]);
					if (function_exists('opcache_invalidate')) opcache_invalidate($file, true);
				}
				throw $e;
			}
		} finally {
			fclose($lock);
		}
	}
}
