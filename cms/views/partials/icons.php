<?php
declare(strict_types=1);

$icons = [
	'globe' => 'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0 M2 12h20 M12 2c-6 5-6 15 0 20 6-5 6-15 0-20',
	'edit' => 'M4 16L16 4l4 4L8 20H4z M13 7l4 4',
	'menu' => 'M3 5h18 M3 12h18 M3 19h18',
	'list' => 'M3 5h3m3 0h12 M3 12h3m3 0h12 M3 19h3m3 0h12',
	'home' => 'M3 10l9-8 9 8v11h-7v-7h-4v7H3z',
	'settings' => 'M10 2h4l.6 3 2 .9 2.7-1.6 2 3.5-2.2 2V14l2.2 2-2 3.5-2.7-1.5-2 .9L14 22h-4l-.6-3.1-2-.9-2.7 1.5-2-3.5 2.2-2V9.8l-2.2-2 2-3.5 2.7 1.6 2-.9z M15 12a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
	'sun' => 'M16 12a4 4 0 1 1-8 0 4 4 0 1 1 8 0 M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5',
	'moon' => 'M20.5 14A9 9 0 0 1 10 3.5 9 9 0 1 0 20.5 14Z',
	'collapse' => 'M6 3l6 6 6-6 M6 21l6-6 6 6',
	'fields' => 'M3 6h4m4 0h10 M3 18h10m4 0h4 M7 3h4v6H7z M13 15h4v6h-4z',
	'zoom' => 'M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0 M15 15l6 6 M7 10h6 M10 7v6',
	'page' => 'M5 3h9l5 5v13H5z M13 3v6h6 M9 13h6 M9 17h4',
	'template' => 'M3 4h18v16H3z M3 9h18 M10 9v11',
	'folder' => 'M3 6h7l2 2h9v12H3z M3 6V4h7l2 2',
	'plus' => 'M5 12h14 M12 5v14',
	'close' => 'M5 5l14 14 M19 5L5 19',
	'open' => 'M10 5H4v15h15v-6 M14 4h6v6 M20 4L9 15',
	'search' => 'M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0 M15 15l6 6',
	'check' => 'M4 13l5 5L20 6',
	'photo' => 'M3 4h18v16H3z M3 17l6-6 4 4 3-3 5 5 M16 8h.1',
	'grid' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
	'up' => 'M6 9l6-6 6 6 M12 3v13 M4 15v5h16v-5',
	'previous' => 'M15 5l-7 7 7 7',
	'next' => 'M9 5l7 7-7 7',
];
$icon = static fn(string $key): string => '<svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17"><path d="' . $icons[$key] . '"/></svg>';
