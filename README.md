# Folio plugins

Official plugins for [FolioPHP](https://github.com/FolioPHP/framework). Each plugin lives in its own top-level directory.

| Plugin | What it does |
| --- | --- |
| [CMS](cms/README.md) | Edit site fields, pages, collections, images, fonts, blueprints and settings locally. Render templates in production. |

## Install

Add `'plugins' => ['cms' => true],` to the settings in `site/settings.php` or add `'cms' => true` to the existing plugins array. Run `php folio install` from the site root to install missing enabled plugins from `main`. Ignore `/site/plugins/cms` in the site repository.

Use `php folio list` to inspect installed plugins. Run `php folio upgrade` for all managed copies or `php folio upgrade cms` for the CMS alone. To remove it, disable it in the site settings and run `php folio remove cms`.

## Development

Clone this repository and the framework beside each other. Link a project's ignored `site/plugins/cms` to this checkout's `cms` directory to work on the same source across projects. Installation and upgrades keep existing links. Test a clean install before deployment.

Run `php cms/tests/run.php` with PHP 8.6 and php-cgi. To test a different framework checkout, set `FOLIO_FRAMEWORK` to its absolute path.

Publishing a tagged release via `cms/VERSION` is optional. Sites follow `main` independently of releases.

## License

Folio plugins are distributed under the [Apache License 2.0](LICENSE).
