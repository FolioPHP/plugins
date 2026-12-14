# Folio plugins

Official plugins for [FolioPHP](https://github.com/FolioPHP/framework). Each top-level plugin directory ships independently.

| Plugin | What it does |
| --- | --- |
| [CMS](cms/README.md) | Edit pages, collections, images, blueprints and project settings locally. Render templates in production. |

## Install

In a project with the Folio plugin manager and Git, run `php folio plugin install cms`. Enable the plugin in `site/plugins.php` with `'cms' => true`. Commit `plugins.lock` and ignore `/site/plugins/cms` in the project. Run `php folio plugin install` on a fresh checkout before building or serving it.

Use `php folio plugin update cms` to select the latest stable release. Review and test the lock change before deploying. Restore a previous lock and run `php folio plugin install` to roll back.

For a manual installation, copy the `cms/` directory from the desired release into `site/plugins/cms/`.

## Develop and release

Clone this repository and the framework beside each other. Link a project's ignored `site/plugins/cms` to this checkout's `cms` directory to work on the same source across projects. A link uses your working files, so verify the locked version separately in a clean checkout.

Run `php cms/tests/run.php` with PHP 8.6 and php-cgi. To test a different framework checkout, set `FOLIO_FRAMEWORK` to its absolute path.

Release tags use the plugin ID and a stable version, for example `cms-v1.0.0`. Keep tags immutable. A release applies only to its named directory.

After testing, change `cms/VERSION` on `main` to publish a new CMS tag and GitHub release.

## License

Folio plugins are distributed under the [Apache License 2.0](LICENSE).
