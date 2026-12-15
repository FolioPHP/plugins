<?php
declare(strict_types=1);

namespace Plugins\Cms\Http;

use Framework\Core\Plugins;
use Framework\Core\Store;
use Framework\Page\Page;
use Framework\Page\Site;
use InvalidArgumentException;
use Plugins\Cms\Content\Create;
use Plugins\Cms\Content\Fields;
use Plugins\Cms\Content\Fonts;
use Plugins\Cms\Content\Settings;
use Plugins\Cms\Content\Media;
use Plugins\Cms\Content\MediaLibrary;
use Plugins\Cms\Content\Revisions;

final class Actions
{
	/** Return the panel target to open after a successful submission. */
	public static function submit(Editor $editor, string $action, array $input, array $upload): string
	{
		$records = $editor->records;
		$record = $editor->record;
		$type = $editor->type;

		if ($action === 'save' && $record) {
			self::save($editor, $input);
		} elseif ($action === 'values' && $editor->editingDefaults) {
			$values = $editor->defaults;
			foreach (Fields::changes($values, $editor->controls(), $input) as $key => $value) {
				$values[$key] = Fields::fileValue($editor->defaultsFile, $value);
			}
			Revisions::saveFiles([$editor->defaultsFile => $values], $input['revision'] ?? null, [$editor->blueprintFile]);
		} elseif ($action === 'defaults' && $editor->template) {
			self::defaults($editor, $input);
		} elseif ($action === 'config' && $editor->configFile) {
			Settings::saveConfig($editor, $input);
		} elseif ($action === 'font' && $editor->target === 'fonts') {
			Fonts::submit($input, $upload);
		} elseif ($action === 'assign' && $record instanceof Page && !$record instanceof Site) {
			self::assign($editor, $input);
		} elseif ($editor->mediaRecord && in_array($action, ['upload', 'image', 'gallery'], true)) {
			MediaLibrary::submit($editor->mediaRecord, $editor->cover, $editor->lang, $action, $input, $upload);
		} else {
			$target = match ($action) {
				'page' => Create::page($records->repository, $records->templates, $input),
				'template' => Create::template($records->repository, $input),
				'type' => Create::type($records->types, $input),
				'entry' => $type !== null ? Create::entry($type, $records->types[$type], $editor->cover, $input, $upload)
					: throw new InvalidArgumentException('Choose a content type.'),
				default => throw new InvalidArgumentException('Choose an available action.'),
			};
			Plugins::run('cms.created', $target, $editor->lang);
			return $target;
		}
		return $editor->target;
	}

	private static function save(Editor $editor, array $input): void
	{
		if (($input['version'] ?? null) !== $editor->version()) {
			throw new InvalidArgumentException('This record has changed. Reopen it before saving.', 409);
		}
		$values = Fields::changes($editor->source, $editor->controls(), $input);
		$known = $editor->definitions + $editor->source;
		$blueprint = null;
		if ($addition = Fields::addition($input, $known)) {
			[$name, $field, $value] = $addition;
			$blueprint = $editor->blueprint;
			$blueprint['fields'][$name] = $field;
			$values[$name] = $value;
		}
		$saved = $editor->files->save($values, $blueprint);
		Plugins::run('cms.saved', $editor->record, $saved);
	}

	private static function defaults(Editor $editor, array $input): void
	{
		if (($input['revision'] ?? null) !== $editor->revision) {
			throw new InvalidArgumentException('This blueprint or its defaults changed. Reload before saving.', 409);
		}
		[$values, $fields] = Fields::defaults(
			$editor->defaults, $editor->definitions, $editor->required(), $editor->defaultsFile, $input
		);
		$blueprint = $editor->blueprint;
		$blueprint['fields'] = $fields;
		if ($editor->pageOwner) {
			if (array_intersect_key(array_diff_key($fields, $editor->definitions), $editor->inherited)) {
				throw new InvalidArgumentException('This field already belongs to the shared template.');
			}
			Revisions::save($editor->blueprintFile, $blueprint, $editor->revision);
			return;
		}
		if ($editor->template['kind'] === 'type' && isset($input['cover'])) {
			if (!is_string($input['cover'])) throw new InvalidArgumentException('Check the cover filename.');
			$stem = trim($input['cover']);
			unset($blueprint['cover']);
			if ($stem !== '') {
				Media::validateStem($stem);
				$blueprint['cover'] = $stem;
			}
		}
		Revisions::saveFiles([$editor->defaultsFile => $values, $editor->blueprintFile => $blueprint], $editor->revision);
	}

	private static function assign(Editor $editor, array $input): void
	{
		$path = $editor->record->path() . '/config.php';
		$settings = Store::requireArray($path);
		$mode = $editor->records->templates->mode($input['template'] ?? null);
		$blueprint = $editor->blueprint;
		if ($editor->shared && $mode !== ($settings['template'] ?? 'inherit')) {
			// Retain the former template's fields when the page becomes independent.
			$blueprint['fields'] += array_intersect_key($editor->definitions, $editor->source);
		}
		$settings['template'] = $mode;
		Revisions::saveFiles([$path => $settings, $editor->blueprintFile => $blueprint], $input['revision'] ?? null);
	}
}
