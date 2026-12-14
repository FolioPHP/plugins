<?php
declare(strict_types=1);

use Plugins\Cms\Content\Fields;

require __DIR__ . '/Fixture.php';
require dirname(__DIR__) . '/Content/Fields.php';
require dirname(__DIR__) . '/Content/InlineHtml.php';

function fieldValue(string $name, array $definition, string $input): mixed
{
	$changes = Fields::changes([], [$name => $definition], ['values' => [$input]]);
	return Fields::fileValue('en.txt', $changes[$name] ?? '');
}

$source = ['category' => ['title' => 'Floral', 'desc' => 'Original']];
$controls = Fields::controls(['category' => ['type' => 'text']], $source);
$changes = Fields::changes($source, $controls, ['values' => ['Floral']]);
check($changes === ['category' => 'Floral'], 'Failed to convert JSON to text');

$controls = Fields::controls(['category' => ['type' => 'json']], $source);
try {
	Fields::changes($source, $controls, ['values' => ['{"title":"Floral"}']]);
	throw new RuntimeException('JSON lost a required key');
} catch (InvalidArgumentException $error) {
	check(str_contains($error->getMessage(), 'desc'), 'Missing key should be identified');
}
$plain = ['type' => 'textarea'];
$literal = 'A & B <b>example</b>';
foreach ([$plain, $plain + ['richtext' => false]] as $definition) {
	$changes = Fields::changes([], ['text' => $definition], ['values' => [$literal]]);
	check($changes['text'] === $literal, 'Plain textarea changed during save');
	check(fieldValue('text', $definition, $literal) === $literal, 'Plain textarea changed during file conversion');
}
$field = $plain + ['richtext' => true];
check(fieldValue('meta_description', $field, '<i>Text</i>') === '<em>Text</em>', 'Field name overrode rich text');
$parse = static fn(string $html) => fieldValue('text', $field, $html);
$html = '<strong>Café</strong><br><em>Grün</em> &amp; <a href="/work?a=1&amp;b=2">Work</a>';
check($parse(str_replace('strong', 'b', $html)) === $html && $parse($html) === $html, 'Inline HTML round trip');
check($parse('<i onclick="x">Yes</i><img src=x><script>no</script>') === '<em>Yes</em>', 'Unsafe markup');
foreach (['javascript:bad', 'java&#x09;script:bad', 'data:text/html,bad', '//bad', '/\\bad'] as $url) {
	check($parse('<a href="' . $url . '">Link</a>') === 'Link', 'Unsafe link');
}
foreach (['/work', '#about', 'https://example.com', 'mailto:hi@example.com'] as $url) {
	check($parse('<a href="' . $url . '" target="x">Link</a>') === '<a href="' . $url . '">Link</a>', 'Lost link');
}
$original = "<a href=\"/work\" class=\"link\">Work</a>\n& more";
$controls = Fields::controls(['text' => $field], ['text' => $original]);
check(!Fields::changes(['text' => $original], $controls, ['values' => [str_replace("\n", "\r\n", $original)]]), 'Unedited source rewritten');
check(Fields::changes([], $controls, ['values' => ['<b>New</b>']])['text'] === '<strong>New</strong>', 'Save skipped cleanup');
try {
	fieldValue('text', $field + ['required' => true], '<b>&nbsp;</b><br>');
	throw new RuntimeException('Empty formatting passed required check');
} catch (InvalidArgumentException $error) {
	check(str_contains($error->getMessage(), 'required'), 'Incorrect empty field error');
}
echo "Field checks passed.\n";
