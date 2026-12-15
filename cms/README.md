# Folio Panel

Use PHP 8.6 with DOM, mbstring, GD and sessions. Add `'plugins' => ['cms' => true],` to the settings in `site/settings.php`. Run `php folio install` or link this directory at `site/plugins/cms`.

Open `/panel` on localhost with development mode enabled. The editor opens immediately. Anyone with local access can change site files. Use this on a trusted machine, bind the server to loopback and keep the panel out of tunnels and reverse proxies.

Panel routes are unavailable in production and static builds. The editor, previews and media check both the client address and the host. A browser session stores the CSRF token and the list of previewable images under `storage/cms/sessions/`. Keep storage outside the public directory.

## Navigation and settings

The panel opens on **Site → Fields**. The sidebar follows the site folders. Select a name to open it or use its arrow to show children. **+** adds an asset, page, content type or template.

| Area | Fields | Blueprint | Settings |
| --- | --- | --- | --- |
| Site | Site language file, such as `site/en.txt` | `site/blueprint.php` | `site/settings.php` |
| Page | Selected page’s language file | Page’s `blueprint.php` and inherited fields | Page’s `config.php` |
| Content type | Shared defaults in `fields.txt`, `fields.json` or `fields.php` | Type’s `blueprint.php` | Type’s `config.php` |
| Content entry | Entry’s language file | Shared by the type | Shared by the type |

- **Assets** opens Images and Fonts. **Content** lists types and their entries. **Templates** lists global and local page templates.
- Press `/` to search across closed branches. Use the arrow keys to select a result, Enter to open it and Escape to clear the search.
- The panel remembers expanded branches in the current tab. **Collapse all** closes them together. Enable **Auto-collapse sidebar** in Preferences to keep one branch open at a time.
- Open **Preferences** to choose a style and appearance, adjust spacing or auto-collapse sidebar sections. **Back to editor** returns to the same tab and language. Preferences apply immediately and are stored in this browser.

### Panel styles

**Default** uses the system UI font and opens in light mode. The sun or moon toggles Light and Dark. **Preferences → Interface** also offers System appearance. Saved appearance and style choices take precedence over the defaults.

For a custom style, save a stylesheet such as `assets/themes/soft-paper.css` and reload Preferences to see **Soft Paper**.

```css
:root {
  --canvas: light-dark(#f5f2ea, #1d1c19);
  --heading-font: Georgia, serif;
  --control-radius: 6px;
}

.title > h1 { font-weight: 400; }
```

- Use lowercase letters, digits and single hyphens between words. The name `default` is reserved. If the selected file disappears, the panel falls back to Default on reload.
- See `assets/css/tokens.css` for the shared values. Put spacing changes under `:root:not(.compact)` to preserve compact spacing.
- The built-in rules use `@layer framework`. Ordinary rules in a theme override them without matching their selector depth. Keep each file self-contained. The panel embeds all installed styles in the page and activates only the selected one.
- Use trusted CSS only. They do not change the public site.

### Site settings

Open **Site → Settings** to manage languages, image quality, code minification, page caching, performance monitoring and development mode. **Save** writes directly to `site/settings.php`, backs up its previous contents under `storage/cms/revisions/<timestamp-id>/settings.php.bak` and clears the local page cache. Folio rewrites the settings as a PHP array, so comments and custom formatting may change.

Enter new language codes such as `fr` or `pt-br` and save in development mode. Check the translations before selecting a new default. The default language uses the site root. The switches control which languages are available. Back up your site before changing the default or removing languages, as Folio can prune translated fields and URL slugs during synchronization. The backup covers only the settings file.

Turning off **Development mode** closes the panel. Confirm the change and save to open the public site. To restore access, run `php folio dev on` from the project root and open `/panel`.

## Editing

- Use **Fields** to edit values and **Blueprint** to add fields or change how the editor displays and validates them. Save or discard pending changes before switching tabs.
- **Page → Settings** edits localized slugs, asset rendering, the data format and page switches. Use **Change template** to assign a different template. **Add** in Child pages preselects the current page as the parent.
- A content type opens on **Entries**. Its **Fields** tab changes defaults for missing values. **Settings** controls the data format for the entire type. Changing data format causes Folio to convert files during development sync. Back up your content first.
- Open **Blueprint** to see field keys and types. For a JSON object with text values, use **JSON** to switch between individual fields and the source.
- Changed field labels use the style's highlight color. Press `⌘S` or `Ctrl+S` to save. **Discard** reloads the last saved values.
- Switch between grid and list in a collection. Filtering, sorting and thumbnail size affect only the panel view. The browser remembers the view, thumbnail size and theme.

### Formatting text

Textareas use plain text by default. To enable formatting, select **Textarea** in the field settings and check **Rich text**, or set `'richtext' => true` in the field's blueprint. Unchecking the box or setting it to `false` shows the original textarea with any existing HTML intact.

Select text and use the buttons or press `⌘B`, `⌘I` or `⌘K` (Ctrl on Windows and Linux). To edit a link, place the cursor inside it and choose **Link**. Clear the address to remove it. Enter adds a line break. Pasting keeps plain text and line breaks.

The CMS stores inline HTML for these fields. A template can keep using `<p><?= $page->about_us ?></p>`. On save the CMS keeps `strong`, `em`, `br` and links to HTTP(S) addresses, email addresses starting with `mailto:`, paths starting with `/` or fragments starting with `#`. Editing a field can remove unsupported markup. Use these values only in HTML body text. Files edited outside the CMS bypass its cleanup.

If browser editing commands are unavailable, the original textarea shows the HTML source. Plain textareas skip HTML cleanup, so escape their values when rendering them as text in HTML.

## Fonts

Open **Assets → Fonts** to preview files directly in `site/assets/fonts`. Upload one WOFF2, WOFF, OTF or TTF file at a time. Use the pencil to rename a font or archive it under `storage/cms/revisions/`. Keep its extension and update references in your stylesheets yourself.

## Images

Open **Assets → Images** to manage `site/assets/images`. Page and content entry editors also show their own images beside the content form. The site library and content entries support one level of image folders. Subfolders of a page remain child pages.

- Open a folder by selecting its icon. Select **Images** in the breadcrumb to return to all folders, or search from there by filename, folder name or alt text. Sorting applies within each folder. Grid, list and thumbnail size preferences are saved separately for the library, the editor and content collections.
- Select a thumbnail to preview it. Use the arrow keys to browse matching images in that folder, click to zoom and press Escape to close.
- Drop up to 12 images onto a folder or choose **Upload**. Review the files and destination before uploading. The panel accepts JPEG, PNG, WebP and AVIF up to 24 megapixels, subject to PHP upload limits. Existing SVGs can be previewed, moved, renamed and archived.
- Use **New folder** to create a folder, or enter its name during upload. The pencil next to a folder name lets you rename the folder or archive it once empty. Keep other files and nested directories out of image folders.
- Use the pencil on an image to rename it, move it between folders on the same record, or replace it with a file in the same format. Blueprint covers must keep their name and location. The filename prefix (for example `01_`) controls Folio ordering. Image names must be distinct even after removing the prefix and extension.
- For site images other than SVGs, select the language in the toolbar before editing **Alt text**. The panel uses Folio’s `txt`, `json` or `php` language files and carries all translations along when moving or renaming an image.

Save or discard field edits before managing files. If another tab changes the library, reload the panel and confirm the destination before retrying an upload. Media changes write directly to disk and affect every language. **Check template references before moving, renaming or archiving files.** The panel does not rewrite template code. Archive and replacement keep originals under `storage/cms/revisions/<timestamp-id>/` with their path relative to `site/`. To restore a file, copy it back to its original location.

## Blueprints

On the **Blueprint** tab, page fields belong to the current page across all languages. Select an **Inherited field** to edit it in the shared template. Those changes apply to every page using that template. Template definitions take precedence when both define the same key.

Open **Blueprint** on a collection or entry to edit the fields shared by all entries of that type.

Set **Cover image** to a filename without its extension, such as `work`. The match count includes each entry once and ignores image folders. Names are case-sensitive and ignore ordering prefixes, so `01_work.jpg` and `work.webp` both match `work`. New entries require an upload that the CMS saves under the chosen name. Leave the field blank to remove the requirement. The collection uses the first available image when the setting is empty or no file matches. Changing this setting leaves existing files and frontend templates untouched.

The CMS reads field types, display order, labels, widths, required flags, row counts and select choices from `blueprint.php`. The optional `cover` setting gives the filename stem for a content type’s cover image. Keep the CMS enabled in the `plugins` array in `site/settings.php`.

| Scope | Example |
| --- | --- |
| Site | `site/blueprint.php` |
| Page | `site/pages/02_work/blueprint.php` |
| Local template | `site/pages/02_work/template/blueprint.php` |
| Global template | `site/templates/story/blueprint.php` |
| Content type | `site/content/portfolio/blueprint.php` |

```php
<?php
return [
  'cover' => 'work',
  'fields' => [
    'title' => ['type' => 'text', 'required' => true],
    'year' => ['type' => 'number', 'width' => '1/2'],
    'orientation' => [
      'type' => 'select',
      'width' => '1/2',
      'options' => ['portrait', 'landscape'],
    ],
    'description' => ['type' => 'textarea', 'label' => 'About the work', 'rows' => 6, 'richtext' => true],
  ],
];
```

Supported types are `text`, `textarea`, `number`, `date`, `url`, `toggle`, `select` and `json`. A select needs a list of unique strings. Width is `1/1` or `1/2`. Textarea and JSON fields accept 1–30 rows. The editor validates required fields and choices when saving a record. Changing a field type preserves existing content. When converting JSON to a scalar field, update templates that rely on the old keys before saving a replacement value. Fields that remain JSON retain their original top-level keys. If an old value is incompatible, the editor flags it for correction.

### Scaffolding and storage

- In development mode, the CMS creates a missing `site/blueprint.php` when you open the site or panel. It infers controls from the default language file, including custom fields in `site/en.txt` when English is the default.
- When upgrading, rename `site/project.php` to `site/settings.php`. Move the site language files and site blueprint from `site/pages/` to `site/`. Leave page defaults in `site/pages/config.php`.
- The editor infers other missing blueprints in memory. Run `php folio cms.blueprints` from the project root to create all missing blueprints, including the site blueprint. Existing files are preserved. For later additions, use the panel or update the blueprint alongside the language file.
- Store blueprints in version control as PHP arrays. The panel rewrites edited arrays and keeps previous files under `storage/cms/revisions/`. Comments and hand formatting may change on save.
- Folio keeps template default values in `fields.txt`, `fields.json` or `fields.php` according to the configured data format. Translations remain in their language files. Removing a field from a blueprint hides it in the editor and preserves existing record values.
- **Blueprint → Add a field with an initial value** saves the definition to the page, site or content type blueprint. The initial value applies only to the current record and language.

## Saving content

**Save** validates the fields, writes changes to the selected language file (`txt`, `json` or `php`) and clears the local page cache. Hidden fields and untouched translations stay in their files. **Discard** drops unsaved changes and reloads the file. Review the Git diff before deploying or running `php folio build`.

Edit shared fields such as `_price` in the default language. When a translation introduces a new key, the panel adds a blank key to the default language so Folio keeps the translation during synchronization.

A stale form returns a conflict. Reload it to see the latest files. The panel backs up originals under `storage/cms/revisions/<timestamp-id>/` and uses atomic replacement for each file. To restore an earlier version, copy the corresponding `.bak` file back to its original path under `site/` without the suffix. For a field addition, check both the blueprint and the language files.

When upgrading from a version that stored drafts in SQLite, use that version to review and publish pending edits before switching. The file-based panel ignores existing databases and snapshots. Keep them private until you have verified your files.

## Extend the panel

The editor uses `sourceFields()` for scaffolding and comparisons. Site templates use the filtered `fields()`. Virtual pages are excluded from the filesystem editor. Plugin templates can be selected on pages. Their files stay read-only in the panel. Site overrides appear as ordinary global templates.

Another plugin can contribute a text-based control in its `plugin.php`.

```php
return [
    'cms.fieldTypes' => [
        'sku' => [
            'label' => 'Product code',
            'validate' => static fn(string $value): bool => str_starts_with($value, 'SKU-'),
            'view' => __DIR__ . '/views/sku.php',
        ],
    ],
    'hooks' => [
        'cms.saved' => static function ($record, array $fields): void {
            // $fields contains the saved values, including shared fields.
        },
        'cms.created' => static function (string $target, string $lang): void {
            // $target identifies the new page, entry, template or content type.
        },
    ],
];
```

Only `label` is required. The optional validator receives the nonempty string and field definition and must return `true` to accept the value. The optional view replaces the text input inside the field label. It receives `$inputName`, `$value`, `$field`, `$requiredAttr` and `$escape`. A minimal `views/sku.php` looks like this.

```php
<input name="<?= $escape($inputName) ?>" value="<?= $escape($value) ?>" <?= $requiredAttr ?> placeholder="SKU-123">
```

Keep the contributing plugin enabled while its types are in use. Event listeners run after a successful write. Use the values passed to `cms.saved` when updating an index because a record can already have cached its fields.

## Plugin layout

`plugin.php` registers the routes, render helper and blueprint command. Folio loads classes under `Plugins\Cms` from matching folders.

- `Content/Records.php` indexes pages and entries once for the editor and blueprint scaffolding.
- `Content/LanguageFiles.php` merges validated changes into language files. `Revisions.php` handles locks, backups and recovery for file writes.
- `Http/Panel.php` checks access and selects the screen. `Editor.php` resolves the selected record, blueprint and defaults. `Actions.php` handles submissions. `Images.php` serves private image responses. `Content/Fonts.php` manages the site font library.
- `views/` contains PHP templates and partials. `views/partials/theme.php` loads the stylesheets in cascade order. `views/panel.php` combines the JavaScript files into a single inline module. No build step is required.

## Checks

From the plugins repository, run `php cms/tests/run.php` with a sibling framework checkout or set `FOLIO_FRAMEWORK` to an absolute checkout path. From the project root, run `php site/plugins/cms/tests/run.php` with `php-cgi` installed alongside PHP. Each test can also run independently, for example `php site/plugins/cms/tests/media.php`. The integration tests use temporary sites. They do not write to the real website.

To check the interface, generate a standalone test page with `php site/plugins/cms/tests/browser.php > /tmp/folio-panel-test.html` and open it in a browser. It exercises style overrides and fallback, sidebar search, inline formatting, links, paste, JSON editing, undo, upload protection and image selection. Pass `images` to `browser.php` to test folder browsing, search, sorting and upload destinations. The heading reports the result. The temporary site is deleted when the generator exits.
