<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
	exit;
}

function check(bool $valid, string $message): void
{
	if (!$valid) {
		throw new RuntimeException($message);
	}
}

function inputValue(string $html, string $name): string
{
	check(preg_match('/name="' . $name . '" value="([a-f0-9]+)"/', $html, $match) === 1, "Missing $name");
	return $match[1];
}

function frameworkPath(): string
{
	$path = getenv('FOLIO_FRAMEWORK') ?: dirname(__DIR__, 4) . '/framework';
	if (!getenv('FOLIO_FRAMEWORK') && !is_file("$path/bootstrap.php")) {
		$path = dirname(__DIR__, 3) . '/framework';
	}
	check(is_file("$path/App/Core/Plugins.php"), 'Set FOLIO_FRAMEWORK to a Folio checkout with plugin support.');
	return realpath($path);
}

final class Fixture
{
	public readonly string $root;
	public string $cookie = '';

	public function __construct()
	{
		$framework = frameworkPath();
		$this->root = $root = realpath(sys_get_temp_dir()) . '/folio-cms-' . bin2hex(random_bytes(8));
		check(mkdir($root, 0700), 'Cannot create test site');
		register_shutdown_function($this->cleanup(...));
		foreach (['public', 'site/plugins', 'site/pages/home', 'site/pages/projects/flowers/roses', 'site/content/work/sample'] as $dir) {
			mkdir("$root/$dir", 0700, true);
		}
		$bootstrap = var_export("$framework/bootstrap.php", true);
		file_put_contents("$root/folio", "<?php (require $bootstrap)(__DIR__);");
		file_put_contents("$root/folio.ref", str_repeat('0', 40));
		file_put_contents("$root/public/index.php", "<?php (require $bootstrap)(dirname(__DIR__));");
		file_put_contents("$root/site/plugins.php", "<?php return ['cms' => true];");
		symlink(dirname(__DIR__), "$root/site/plugins/cms");
		file_put_contents("$root/site/content/work/template.php", 'Private preview');
		file_put_contents("$root/site/pages/home/icon.svg", '<svg></svg>');
		file_put_contents("$root/site/project.php", "<?php return ['minify_code' => false];");
	}

	public function cli(string ...$args): string
	{
		$root = $this->root;
		$process = proc_open([PHP_BINARY, "$root/folio", ...$args], [1=>['pipe','w'], 2=>['pipe','w']], $pipes, $root);
		$output = stream_get_contents($pipes[1]);
		$error = stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);
		check(proc_close($process) === 0 && $error === '', $error);
		return $output;
	}

	public function request(
		int $expected,
		string $uri = '/panel',
		array|null $post = null,
		string $host = 'localhost',
		array $uploads = [],
		string $remote = '127.0.0.1',
	): string {
		$root = $this->root;
		$data = http_build_query($post ?? []);
		$contentType = 'application/x-www-form-urlencoded';
		if ($uploads) {
			$boundary = bin2hex(random_bytes(16));
			$contentType = "multipart/form-data; boundary=$boundary";
			$data = '';
			foreach ($post as $name => $value) {
				$data .= "--$boundary\r\nContent-Disposition: form-data; name=\"$name\"\r\n\r\n$value\r\n";
			}
			foreach ($uploads as $name => $body) {
				$data .= "--$boundary\r\nContent-Disposition: form-data; name=\"images[]\"; filename=\"$name\"\r\n"
					. "Content-Type: image/png\r\n\r\n$body\r\n";
			}
			$data .= "--$boundary--\r\n";
		}
		$env = [
			'REDIRECT_STATUS' => '200',
			'SCRIPT_FILENAME' => "$root/public/index.php",
			'REQUEST_URI' => $uri,
			'QUERY_STRING' => parse_url($uri, PHP_URL_QUERY) ?? '',
			'REQUEST_METHOD' => $post === null ? 'GET' : 'POST',
			'CONTENT_TYPE' => $contentType,
			'CONTENT_LENGTH' => (string)strlen($data),
			'REMOTE_ADDR' => $remote,
			'HTTP_HOST' => $host,
			'HTTP_COOKIE' => $this->cookie,
		];
		$process = proc_open([PHP_BINDIR . '/php-cgi', '-d', "upload_tmp_dir=$root"], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, $root, $env);
		fwrite($pipes[0], $data);
		fclose($pipes[0]);
		$response = stream_get_contents($pipes[1]);
		$log = stream_get_contents($pipes[2]);
		check(proc_close($process) === 0 && !preg_match('/Warning|Fatal error|Deprecated/', $log), $log);
		preg_match('/^Status: (\d+)/mi', $response, $status);
		check((int)($status[1] ?? 200) === $expected, "Expected $expected for $uri. " . substr($response, 0, 500));
		if (preg_match('/^Set-Cookie: ([^;]+)/mi', $response, $match)) {
			$this->cookie = $match[1];
		}
		return $response;
	}

	private function cleanup(): void
	{
		$root = $this->root;
		$files = new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS);
		foreach (new RecursiveIteratorIterator($files, RecursiveIteratorIterator::CHILD_FIRST) as $file) {
			if ($file->isLink() || $file->isFile()) {
				unlink($file->getPathname());
			} else {
				rmdir($file->getPathname());
			}
		}
		rmdir($root);
	}
}
