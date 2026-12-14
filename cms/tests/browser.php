<?php
declare(strict_types=1);

// Generate a self-contained smoke test using the real rendered editor.
require __DIR__ . '/Fixture.php';

$site = new Fixture();
$home = "$site->root/site/pages/home";
file_put_contents("$home/blueprint.php", <<<'PHP'
<?php
return [
	'category' => ['type' => 'json'],
	'text' => ['type' => 'textarea', 'richtext' => true],
	'about_1' => ['type' => 'textarea', 'richtext' => true],
	'caption' => ['type' => 'textarea'],
	'meta_description' => ['type' => 'textarea', 'richtext' => false],
];
PHP);
file_put_contents("$home/en.txt", <<<'TXT'
category: {"title":"Floral","desc":"Original"}
-------
text: Floral & green
-------
about_1: <em>Roses</em>
-------
meta_description: Plain text
TXT);
$response = $site->request(200);
[, $html] = explode("\r\n\r\n", $response, 2);
check(str_contains($html, 'class="json"'), 'Missing JSON control');
$test = file_get_contents(__DIR__ . '/browser.js');
echo str_replace('</body>', "<script>$test</script></body>", $html);
