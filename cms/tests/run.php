<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;

foreach (['edits', 'fields', 'creation', 'media', 'blueprints', 'settings', 'plugins', 'panel', 'structure'] as $test) {
	$process = proc_open([PHP_BINARY, __DIR__ . "/$test.php"], [], $pipes);
	if (!$process || proc_close($process) !== 0) exit(1);
}
