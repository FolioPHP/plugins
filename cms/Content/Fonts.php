<?php
declare(strict_types=1);

namespace Plugins\Cms\Content;

use Framework\Core\Config;
use Framework\Core\Store;
use InvalidArgumentException;

final class Fonts
{
	private const SIGNATURES = ['woff2' => 'wOF2', 'woff' => 'wOFF', 'otf' => 'OTTO', 'ttf' => "\0\1\0\0"];

	private static function folder(): string
	{
		return Config::get()->sitePath . '/assets/fonts';
	}

	/** Only expose regular files directly inside the site's fonts directory. */
	public static function files(): array
	{
		$dir = self::folder();
		if (realpath($dir) !== $dir || !is_dir($dir)) return [];
		$files = [];
		foreach (scandir($dir) as $name) {
			$path = "$dir/$name";
			$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
			if (!str_starts_with($name, '.') && isset(self::SIGNATURES[$ext]) && !is_link($path) && is_file($path)) {
				$files[$name] = $path;
			}
		}
		ksort($files, SORT_NATURAL | SORT_FLAG_CASE);
		return $files;
	}

	public static function submit(array $input, array $upload): void
	{
		$lock = Revisions::lock('fonts');
		try {
			$dir = self::folder();
			$files = self::files();
			$file = $input['file'] ?? '';
			if (!is_string($file) || ($file !== '' && !isset($files[$file]))) {
				throw new InvalidArgumentException('Choose an existing font.');
			}
			if ($file !== '' && Revisions::revision($files[$file]) !== ($input['revision'] ?? null)) {
				throw new InvalidArgumentException('This font changed. Reload before editing.', 409);
			}
			if (is_link(dirname($dir)) || is_link($dir)) {
				throw new InvalidArgumentException('Choose a local fonts folder without symbolic links.');
			}
			Store::checkDirectory(Config::roots()['website'], $dir);
			if ($file !== '' && isset($input['archive'])) {
				Revisions::directory($dir);
				Revisions::archive($files[$file]);
				return;
			}
			$name = $file === '' ? ($upload['name'] ?? null) : ($input['name'] ?? null);
			if (!is_string($name) || !preg_match('/^[a-z0-9][a-z0-9 _-]{0,150}\.(woff2?|otf|ttf)$/iD', $name, $match)) {
				throw new InvalidArgumentException('Use letters, numbers, spaces, underscores or hyphens and a font extension.');
			}
			$ext = strtolower($match[1]);
			$dest = "$dir/$name";
			if (file_exists($dest) || is_link($dest)) throw new InvalidArgumentException('That filename is already in use.');
			if ($file !== '') {
				Revisions::directory($dir);
				if ($ext !== strtolower(pathinfo($file, PATHINFO_EXTENSION)) || !@rename($files[$file], $dest)) {
					throw new InvalidArgumentException('Could not rename the font. Keep the same extension.');
				}
				return;
			}
			$tmp = $upload['tmp_name'] ?? '';
			if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($tmp) || !self::valid($tmp, $ext)) {
				throw new InvalidArgumentException('Choose a valid WOFF2, WOFF, OTF or TTF file.');
			}
			if (!is_dir($dir) && !@mkdir($dir, 0755, true)) throw new InvalidArgumentException('Cannot create the fonts folder.');
			Revisions::directory($dir);
			if (!move_uploaded_file($tmp, $dest)) throw new InvalidArgumentException('Could not upload this font.');
		} finally {
			fclose($lock);
		}
	}

	private static function valid(string $path, string $ext): bool
	{
		$size = filesize($path);
		$header = file_get_contents($path, false, null, 0, 48);
		if ($size < 48 || substr($header, 0, 4) !== self::SIGNATURES[$ext]) return false;
		if (str_starts_with($ext, 'woff')) {
			$info = unpack('Nlength/ntables/nreserved', $header, 8);
			return $info['length'] === $size && $info['reserved'] === 0 && $info['tables'] > 0
				&& $size > ($ext === 'woff' ? 44 + 20 * $info['tables'] : 48);
		}
		$count = unpack('n', $header, 4)[1];
		return $count > 0 && $size > 12 + 16 * $count;
	}
}
