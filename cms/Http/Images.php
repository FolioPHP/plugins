<?php
declare(strict_types=1);

namespace Plugins\Cms\Http;

use Framework\Core\Config;
use Plugins\Cms\Content\Media;

final class Images
{
	/** Only expose files enumerated in this panel session. */
	public static function url(string $file, bool $thumb = false): string
	{
		$id = hash('sha256', $file . ':' . filemtime($file) . ':' . filesize($file));
		$_SESSION['media'][$id] = $file;
		return '/panel/media?id=' . $id . ($thumb ? '&thumb=1' : '');
	}

	public static function response(): array
	{
		$id = $_GET['id'] ?? null;
		$file = is_string($id) ? $_SESSION['media'][$id] ?? null : null;
		$missing = ['status' => 404, 'body' => 'Image unavailable'];
		if (!$file || !is_file($file) || realpath($file) !== $file || !str_starts_with($file, Config::get()->sitePath . '/')) {
			return $missing;
		}

		$headers = [
			'Cache-Control' => 'private, no-store',
			'Content-Security-Policy' => "sandbox; default-src 'none'; style-src 'unsafe-inline'",
			'X-Content-Type-Options' => 'nosniff',
			'Cross-Origin-Resource-Policy' => 'same-origin',
		];
		$svg = strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'svg';
		$info = $svg ? null : @getimagesize($file);
		if (!$svg && !isset(Media::FORMATS[$info[2] ?? 0])) {
			return $missing;
		}
		$headers['Content-Type'] = $svg ? 'image/svg+xml' : $info['mime'];
		$body = file_get_contents($file);
		// Panel thumbnails stay private and don't populate the site's public asset tree.
		// GD cannot decode animated WebP. Serve the original through the same private route.
		$animated = !$svg && $info[2] === IMAGETYPE_WEBP && substr($body, 12, 4) === 'VP8X'
			&& (ord($body[20] ?? "\0") & 0x02) !== 0;
		if (!$svg && !$animated && isset($_GET['thumb']) && max($info[0], $info[1]) > 440 && $info[0] * $info[1] <= 24000000) {
			$image = @imagecreatefromstring($body);
			if (!$image) {
				return $missing;
			}
			$width = max(1, (int)round(440 * $info[0] / max($info[0], $info[1])));
			$preview = imagescale($image, $width);
			ob_start();
			imagewebp($preview, null, 82);
			$body = ob_get_clean();
			$headers['Content-Type'] = 'image/webp';
		}
		return ['headers' => $headers, 'body' => $body];
	}
}
