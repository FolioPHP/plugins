<?php
declare(strict_types=1);

namespace Plugins\Cms\Content;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;

/** @internal Rebuild only the inline markup allowed inside a template's paragraph. */
final class InlineHtml
{
	public static function clean(string $value): string
	{
		if (!str_contains($value, '<') && !str_contains($value, '&')) return $value;
		$document = HTMLDocument::createFromString('<!doctype html><body>' . $value, LIBXML_NOERROR, 'UTF-8');
		$html = self::children($document->body);
		return preg_match('/\S/u', html_entity_decode(strip_tags($html), ENT_HTML5, 'UTF-8')) ? $html : '';
	}

	private static function children(Node $parent): string
	{
		$html = '';
		foreach ($parent->childNodes as $node) {
			if ($node instanceof Text) {
				$html .= htmlspecialchars($node->data, ENT_NOQUOTES, 'UTF-8');
				continue;
			}
			if (!$node instanceof Element || in_array($node->localName, ['script', 'style', 'template', 'svg', 'math'], true)) continue;
			$text = self::children($node);
			$html .= match ($node->localName) {
				'b', 'strong' => "<strong>$text</strong>",
				'i', 'em' => "<em>$text</em>",
				'br' => '<br>',
				'a' => self::link($node, $text),
				'div', 'p' => ($html !== '' && !str_ends_with($html, '<br>') ? '<br>' : '') . $text,
				default => $text,
			};
		}
		return $html;
	}

	private static function link(Element $node, string $text): string
	{
		$url = trim($node->getAttribute('href') ?? '');
		if (!preg_match('~^(?:https?://|mailto:|/(?!/)|#)[^\s\p{C}\\\\]*$~iuD', $url)) return $text;
		$class = $node->getAttribute('class') === 'link' ? ' class="link"' : '';
		return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"' . $class . '>' . $text . '</a>';
	}
}
