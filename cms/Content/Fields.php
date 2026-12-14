<?php
declare(strict_types=1);

namespace Plugins\Cms\Content;

use Framework\Core\Plugins;
use InvalidArgumentException;
use RuntimeException;

final class Fields
{
	public const TYPES = ['text', 'textarea', 'number', 'date', 'url', 'toggle', 'select', 'json'];

	/** Plugin controls use the same plain string input and save flow as built-in fields. */
	public static function types(): array
	{
		static $types;
		if (isset($types)) return $types;
		$definitions = [];
		foreach (self::TYPES as $name) {
			$definitions[$name] = ['label' => $name === 'json' ? 'JSON' : ucfirst($name)];
		}
		foreach (Plugins::all('cms.fieldTypes') as $name => $definition) {
			if (isset($definitions[$name]) || !is_array($definition)
				|| !is_string($definition['label'] ?? null) || trim($definition['label']) === ''
				|| (isset($definition['validate']) && !is_callable($definition['validate']))
				|| (isset($definition['view']) && (!is_string($definition['view']) || !is_file($definition['view'])))) {
				throw new RuntimeException("Invalid or reserved CMS field type '$name'.");
			}
			$definitions[$name] = $definition;
		}
		return $types = $definitions;
	}

	private static function custom(string $type, string $raw, array $field): ?string
	{
		$definition = self::types()[$type] ?? null;
		if (!$definition) return null;
		$validate = $definition['validate'] ?? null;
		return !$validate || $validate($raw, $field) === true ? $raw : null;
	}

	public static function controls(array $definitions, array $source): array
	{
		$controls = [];
		foreach ($definitions as $name => $definition) {
			$definition['value'] = $source[$name] ?? '';
			// Number and date inputs silently erase incompatible values on render.
			$raw = self::display($definition['value']);
			try {
				self::parse((string)$name, $definition, $raw, true);
			} catch (InvalidArgumentException) {
				$definition['incompatible'] = true;
			}
			$controls[$name] = $definition;
		}
		return $controls;
	}

	public static function display(mixed $value): string
	{
		return match (true) {
			is_array($value) => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
			is_bool($value) => $value ? '1' : '0',
			default => (string)$value,
		};
	}

	/** Numeric form indices keep PHP from normalizing field names containing dots or brackets. */
	public static function changes(array $source, array $controls, array $post): array
	{
		$changes = [];
		$values = $post['values'] ?? [];
		if (!is_array($values) || count($values) !== count($controls)) {
			throw new InvalidArgumentException('Incomplete form. Reload the editor and try again.');
		}

		$i = 0;
		foreach ($controls as $key => $field) {
			$raw = $values[$i++] ?? null;
			$original = $source[$key] ?? '';
			$value = self::parse((string)$key, $field, $raw);
			// Don't rewrite existing file markup when a different field is edited.
			if ($field['type'] === 'textarea' && str_replace("\r\n", "\n", $raw) === $original) continue;
			if (self::display($original) === self::display($value)) continue;
			if ($field['type'] === 'json' && is_array($original)) {
				foreach ($original as $part => $item) {
					if (!is_array($value) || !array_key_exists($part, $value) || is_array($item) !== is_array($value[$part])) {
						throw new InvalidArgumentException("Keep the structure of $key, including $part.");
					}
				}
			}
			$changes[$key] = $value;
		}
		return $changes;
	}

	public static function addition(array $post, array $known, bool $default = false): ?array
	{
		$key = $post['key'] ?? '';
		$raw = $post['initial'] ?? '';
		if ($key === '' && $raw === '') return null;
		if (!is_string($key) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]{0,63}$/D', $key) || array_key_exists($key, $known)) {
			throw new InvalidArgumentException('Choose a unique field key using letters, digits and underscores.');
		}
		$field = self::definition($key, $post);
		$value = self::parse($key, $field, $raw, $default);
		return [$key, $field, $value];
	}

	private static function definition(string $name, array $settings, array $previous = []): array
	{
		$field = array_diff_key($previous, array_flip(['type', 'options', 'label', 'required', 'width', 'rows', 'richtext']));
		$field['type'] = $settings['type'] ?? '';
		foreach (['label', 'options', 'rows', 'width'] as $setting) {
			if (!is_string($settings[$setting] ?? '')) throw new InvalidArgumentException("Check $name.");
		}
		if (!mb_check_encoding($settings['options'] ?? '', 'UTF-8') || !mb_check_encoding($settings['label'] ?? '', 'UTF-8')) {
			throw new InvalidArgumentException("Invalid input for $name.");
		}
		$label = trim($settings['label'] ?? '');
		if ($label !== '') $field['label'] = $label;
		if (isset($settings['required'])) $field['required'] = true;
		if ($field['type'] === 'textarea' && isset($settings['richtext'])) $field['richtext'] = true;
		if (($settings['width'] ?? '1/1') !== '1/1') $field['width'] = $settings['width'];
		if ($field['type'] === 'select') {
			$field['options'] = array_map('trim', preg_split('/\R/u', trim($settings['options'] ?? '')));
		}
		if (in_array($field['type'], ['textarea', 'json'], true) && ($settings['rows'] ?? '') !== '') {
			$field['rows'] = filter_var($settings['rows'], FILTER_VALIDATE_INT);
		}
		Blueprint::validate($name, $field);
		return array_replace(array_intersect_key($previous, $field), $field);
	}

	/** Template defaults are values shared across languages. Required fields can start blank. */
	public static function defaults(array $defaults, array $definitions, array $required, ?string $file, array $post): array
	{
		$rows = $post['settings'] ?? [];
		if (!is_array($rows) || count($rows) !== count($definitions)) {
			throw new InvalidArgumentException('Incomplete blueprint. Reload the editor and try again.');
		}
		$updated = [];
		$i = 0;
		foreach ($definitions as $key => $field) {
			$row = $rows[$i++] ?? null;
			if (!is_array($row)) throw new InvalidArgumentException("Check $key.");
			if (isset($row['remove']) && !in_array($key, $required, true)) {
				unset($defaults[$key]);
				continue;
			}
			$definition = self::definition((string)$key, $row, $field);
			$updated[$key] = $definition;
			if ($file === null) continue;
			$value = self::parse((string)$key, $definition, $row['default'] ?? null, true);
			if ($definition['type'] === 'textarea' && str_replace("\r\n", "\n", $row['default']) === ($defaults[$key] ?? '')) continue;
			if (self::display($value) !== self::display($defaults[$key] ?? '')) {
				$defaults[$key] = self::fileValue($file, $value);
			}
		}
		if ($addition = self::addition($post, $definitions + $defaults, true)) {
			[$key, $field, $value] = $addition;
			$updated[$key] = $field;
			if ($file !== null) $defaults[$key] = self::fileValue($file, $value);
		}
		return [$defaults, $updated];
	}

	public static function fileValue(string $file, mixed $value): mixed
	{
		if (str_ends_with($file, '.txt') && !is_array($value)) {
			$value = trim(self::display($value));
			if (preg_match('/^\h*-{3,}\h*$/m', $value) || is_array(json_decode($value, true))) {
				throw new InvalidArgumentException('Avoid separator lines and use JSON for objects or lists.');
			}
		}
		return $value;
	}

	private static function parse(string $name, array $field, mixed $raw, bool $default = false): mixed
	{
		if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) {
			throw new InvalidArgumentException("Invalid input for $name.");
		}
		$raw = str_replace(["\r\n", "\r"], "\n", $raw);
		if ($field['type'] === 'textarea' && ($field['richtext'] ?? false)) {
			$raw = InlineHtml::clean($raw);
		}
		if (!$default && ($field['required'] ?? false) && trim($raw) === '') {
			throw new InvalidArgumentException("$name is required.");
		}
		if ($raw === '') return '';
		$type = $field['type'];
		$value = match ($type) {
			'number' => is_numeric($raw) && is_finite((float)$raw) ? $raw + 0 : null,
			'date' => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $raw, $date)
				&& checkdate((int)$date[2], (int)$date[3], (int)$date[1]) ? $raw : null,
			'url' => preg_match('~^https?://~i', $raw) && filter_var($raw, FILTER_VALIDATE_URL) ? $raw : null,
			'toggle' => match ($raw) { '1' => true, '0' => false, default => null },
			'select' => in_array($raw, $field['options'], true) ? $raw : null,
			'json' => is_array($data = json_decode($raw, true)) ? $data : null,
			'text' => str_contains($raw, "\n") ? null : $raw,
			'textarea' => $raw,
			default => self::custom($type, $raw, $field),
		};
		if ($value === null) {
			throw new InvalidArgumentException("Check $name. Expected a valid $type value.");
		}
		return $value;
	}
}
