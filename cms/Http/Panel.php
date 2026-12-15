<?php
declare(strict_types=1);

namespace Plugins\Cms\Http;

use Framework\Assets\Image;
use Framework\Content\ContentItem;
use Framework\Core\Config;
use Framework\Core\Store;
use Framework\Page\PageRepository;
use InvalidArgumentException;
use Plugins\Cms\Content\MediaLibrary;
use Plugins\Cms\Content\Fonts;
use Plugins\Cms\Content\Settings;
use Plugins\Cms\Content\Records;
use Plugins\Cms\Content\Templates;
use RuntimeException;
use Throwable;

final class Panel
{
	public static function local(): bool
	{
		return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
			&& preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:[0-9]+)?$/iD', $_SERVER['HTTP_HOST'] ?? '') === 1;
	}

	/** Keep the CSRF token and the list of previewable images scoped to this browser. */
	private static function startSession(bool $readOnly = false): void
	{
		$roots = Config::roots();
		$dir = $roots['storage'] . '/cms/sessions';
		Store::checkDirectory($roots['website'], $dir);
		if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
			throw new RuntimeException('Cannot create the panel session directory.');
		}
		session_name('folio_forms_' . substr(hash('sha256', $dir), 0, 12));
		if (!session_start([
			'save_path' => $dir,
			'read_and_close' => $readOnly,
			'cookie_path' => '/panel',
			'cookie_httponly' => true,
			'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
			'cookie_samesite' => 'Strict',
			'use_only_cookies' => true,
			'use_strict_mode' => true,
		])) {
			throw new RuntimeException('Cannot start the panel session.');
		}
	}

	public static function font(): array
	{
		$name = $_GET['file'] ?? null;
		$file = self::local() && is_string($name) ? (Fonts::files()[$name] ?? null) : null;
		if (!$file) return ['status' => 404, 'body' => 'Not found'];
		return [
			'headers' => [
				'Cross-Origin-Resource-Policy' => 'same-origin',
				'Content-Type' => 'font/' . strtolower(pathinfo($file, PATHINFO_EXTENSION)),
				'Cache-Control' => 'private, no-store',
				'X-Content-Type-Options' => 'nosniff',
			],
			'body' => file_get_contents($file),
		];
	}

	public static function image(): array
	{
		if (!self::local()) {
			return ['status' => 404, 'body' => 'Not found'];
		}
		self::startSession(readOnly: true);
		return Images::response();
	}

	/** Preview a saved entry layout with the current language. */
	public static function preview(): array
	{
		$config = Config::get();
		$lang = $_GET['lang'] ?? $config->defaultLang;
		$id = $_GET['item'] ?? null;
		$missing = ['status' => 404, 'body' => 'Preview unavailable'];
		if (!is_string($id) || !in_array($lang, $config->supportedLangs, true) || !self::local()) {
			return $missing;
		}
		Image::setRequestLang($lang);
		$repository = new PageRepository($config, $lang);
		$item = $repository->content->find($id);
		if (!$item instanceof ContentItem) {
			return $missing;
		}
		$headers = [
			'Cache-Control' => 'private, no-store',
			'Content-Security-Policy' => "sandbox; default-src 'none'; img-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'",
		];
		$level = ob_get_level();
		try {
			$html = Templates::render($repository->findById('home'), $item);
		} catch (Throwable $exception) {
			while (ob_get_level() > $level) {
				ob_end_clean();
			}
			$headers['Content-Type'] = 'text/plain; charset=utf-8';
			return ['status' => 422, 'headers' => $headers, 'body' => 'Preview failed. ' . $exception->getMessage()];
		}
		if ($html === null) {
			return $missing;
		}
		$head = '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Entry preview</title>';
		return ['headers' => $headers, 'body' => $head . $html];
	}

	/** Keep bookmarks to earlier panel tabs working. */
	private static function normalizeTarget(string $target, bool $post): string
	{
		return match (true) {
			!$post && $target === 'project' => 'settings',
			!$post && $target === 'settings' && isset($_GET['from']) => 'preferences',
			str_starts_with($target, 'fields/') => 'template/' . substr($target, 7),
			!$post && str_starts_with($target, 'template/page/') => substr($target, 9),
			default => $target,
		};
	}

	private static function open(Config $config, string $target, string $lang): Editor
	{
		Image::setRequestLang($lang);
		$records = new Records(new PageRepository($config, $lang));
		return new Editor($records, $target, $lang);
	}

	public static function handle(): array
	{
		$config = Config::get();
		$lang = $_GET['lang'] ?? $config->defaultLang;
		$target = $_GET['target'] ?? 'site';
		if (!self::local() || !is_string($target) || !in_array($lang, $config->supportedLangs, true)) {
			return ['status' => 404, 'body' => 'Not found'];
		}

		$nonce = bin2hex(random_bytes(16));
		$headers = [
			'Cache-Control' => 'private, no-store',
			'X-Frame-Options' => 'DENY',
			'Content-Security-Policy' => "default-src 'none'; img-src 'self'; font-src 'self'; style-src 'nonce-$nonce'; script-src 'nonce-$nonce'; form-action 'self'; base-uri 'none'",
		];
		self::startSession();
		$token = $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
		$post = $_SERVER['REQUEST_METHOD'] === 'POST';
		if ($post && (!is_string($_POST['csrf'] ?? null) || !hash_equals($token, $_POST['csrf']))) {
			return [
				'status' => 403,
				'headers' => $headers,
				'body' => 'Session expired or upload too large. <a href="/panel">Reopen the panel</a>.',
			];
		}

		$target = self::normalizeTarget($target, $post);
		$preferences = $target === 'preferences';
		$from = $preferences ? ($_GET['from'] ?? null) : $target;
		if (!is_string($from) || $from === 'preferences' || $from === '') $from = null;
		$url = static fn(string $id, ?string $locale = null): string => '/panel?' . http_build_query([
			'target' => $id, 'lang' => $locale ?? $lang, 'from' => $id === 'preferences' ? $from : null,
		]);
		$action = $_POST['action'] ?? 'save';
		$editor = null;
		if ($preferences && $post) return ['status' => 405, 'headers' => $headers + ['Allow' => 'GET'], 'body' => ''];
		if (!$preferences) {
			try {
				$editor = self::open($config, $target, $lang);
			} catch (InvalidArgumentException $exception) {
				$headers['Content-Type'] = 'text/plain; charset=utf-8';
				$status = $exception->getCode() === 404 ? 404 : 422;
				return ['status' => $status, 'headers' => $headers, 'body' => $exception->getMessage()];
			}
		}

		$error = null;
		$status = 200;
		if ($post) {
			try {
				if (!is_string($action)) throw new InvalidArgumentException('Choose an available action.');
				if ($target === 'settings' && $action === 'settings') {
					$settings = Settings::save($editor->records, $_POST);
					$locale = in_array($lang, $settings['supported_langs'], true) ? $lang : $settings['default_lang'];
					$headers['Location'] = $settings['dev_mode'] ? $url('settings', $locale) . '&done=settings' : '/';
					return ['status' => 303, 'headers' => $headers, 'body' => ''];
				} else {
					$next = Actions::submit($editor, $action, $_POST, $_FILES[$target === 'fonts' ? 'font' : 'images'] ?? []);
				}
				$headers['Location'] = $url($next) . '&done=' . $action;
				return ['status' => 303, 'headers' => $headers, 'body' => ''];
			} catch (InvalidArgumentException $exception) {
				$error = $exception->getMessage();
				$status = in_array($exception->getCode(), [403, 404, 409], true) ? $exception->getCode() : 422;
				if ($status === 409 && $action === 'save') {
					$headers['Content-Type'] = 'text/plain; charset=utf-8';
					return ['status' => 409, 'headers' => $headers, 'body' => $error];
				}
			}
		}

		$library = $editor?->mediaRecord ? new MediaLibrary($editor->mediaRecord, $editor->cover) : null;
		ob_start();
		require dirname(__DIR__) . '/views/panel.php';
		return ['status' => $status, 'headers' => $headers, 'body' => ob_get_clean()];
	}
}
