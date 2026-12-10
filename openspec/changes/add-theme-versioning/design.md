## Context

- This change covers the themes in `htdocs/themes/<dir>/` only. `Icms\View\Theme\Factory` currently lists a folder there as a theme when it has `theme.html` (front end) or `theme_admin.html` (admin). The only stored state is the config items `theme_set`, `theme_admin_set` and `theme_set_allowed`.
- Schema changes to core tables go through numbered `dbversion` steps in `modules/system/include/update.php` (current `ICMS_SYSTEM_DBVERSION` is 51) and, for fresh installs, `install/sql/mysql.structure.sql`.
- `composer/composer` is a runtime dependency, so `composer/semver` (`Composer\Semver\VersionParser`, `Comparator`) is available without new dependencies. The `vendor` directory may live in the trust path; the code must go through the normal autoloader only.
- The user does not want JavaScript tooling for version management.

## Goals / Non-Goals

**Goals:**
- One metadata file per theme that is readable without executing code and doubles as a Composer package manifest.
- Record the installed version of every theme in `htdocs/themes/` and offer an update when newer files are present.
- Recognise themes that use `theme.html`, `theme.html.tpl`, `theme_admin.html` or `theme_admin.html.tpl`.
- Zero impact on themes that have no metadata.

**Non-Goals:**
- Admin themes in `htdocs/modules/system/themes/`; they are part of the system module and follow its version.
- Rendering or selecting themes by their `.tpl` file: `Factory` and the theme preferences are not changed. Versioning only uses the file names to recognise a theme folder.
- Installing, updating or removing theme files through Composer (`composer require vendor/theme`). That needs an installer plugin and loosening `allow-plugins`; separate change.
- Uploading/installing themes as zip files from the admin area.
- Versioning template sets (`tplset`) or block/module templates inside a theme.
- Translating `composer.json` fields (display name/description stay as declared).

## Decisions

### 1. `composer.json` in the theme folder, not `icms_version.php`
The metadata file is `composer.json` with `"type": "impresscms-theme"`; ImpressCMS-specific fields go under `extra.impresscms`:

```json
{
  "name": "impresscms/theme-itheme",
  "type": "impresscms-theme",
  "version": "2.1.0",
  "description": "Default ImpressCMS front-end theme",
  "license": "GPL-2.0-or-later",
  "extra": {
    "impresscms": { "name": "iTheme", "screenshot": "shot.gif" }
  }
}
```

- *Why:* it is parsed with `json_decode`, so scanning themes never executes theme code; it is already a valid Composer package, which keeps the later Composer-install change open; it fits the stated preference for Composer.
- *Alternative:* `icms_version.php` with a `$themeversion` array (module convention). Rejected: executes PHP while listing themes and is a dead end for Composer.
- *Alternative:* a custom `theme.json`/`theme.ini`. Rejected: a third format with no tooling benefit.
- `version` in `composer.json` is discouraged by Composer for VCS-published packages, but Composer accepts it and it is the only way to know the version of files copied by hand. Theme authors who publish on Packagist must keep it equal to the git tag; this is documented.

### 2. Reader class with value object
`Icms\View\Theme\Metadata` (readonly-style value object) plus `Icms\View\Theme\MetadataReader::read(string $themePath): ?Metadata`. It returns `null` when there is no file or a different `type`, and a `Metadata` with an `error` message when the JSON or version is invalid. Versions are validated and normalised with `Composer\Semver\VersionParser::normalize()`; the original string is kept for display.

### 3. IPF object `system_themes` as record store
New IPF object `themes` in the system module (entity `SystemThemes`, handler `SystemThemesHandler`, table `system_themes`):

| column | type | notes |
|---|---|---|
| `themes_id` | `XOBJ_DTYPE_INT` | PK |
| `dirname` | `XOBJ_DTYPE_TXTBOX` | folder name in `htdocs/themes/` |
| `version` | `XOBJ_DTYPE_TXTBOX` | empty when no metadata |
| `last_update` | `XOBJ_DTYPE_LTIME` | unix timestamp |

- The table is created and altered by the IPF updater (`icms_db_legacy_Updater::automaticUpgrade('system', 'themes')`), which derives the columns from the object's `initVar` definitions. No `CREATE TABLE` is written by hand, in neither the installer SQL nor the upgrade step. The handler is found by `icms_getModuleHandler('themes', 'system')` (`modules/system/admin/themes/class/themes.php`).
- `SystemThemesHandler` implements `RecordStoreInterface` (`all()`, `save()`, `delete()`) on top of the inherited `getObjects()`, `insert()` and `delete()`. `Registry` depends only on the interface, so unit tests keep using the in-memory store without a database. There is no separate `DatabaseRecordStore`.
- IPF tables only get a primary key, so uniqueness of `dirname` is enforced by the handler: `save()` looks the record up by `dirname` first and updates it, and `all()` ignores duplicate rows (first wins).
- Fresh installs: the installer SQL and `makedata.php` are not touched. The system module starts at dbversion 40 on a fresh install and the first admin visit runs the update, including step 52, which creates the table and registers the themes. Until then no theme page is reachable, so nothing reads the table.
- The handler is not unit-tested (it needs the database and the booted core); it is verified on a local install only. `Registry` and the rest keep their PHPUnit tests through the in-memory store.
- *Alternative:* hand-written SQL in `mysql.structure.sql` and `update.php`. Rejected: duplicates what the IPF updater does and has to be kept in sync with the object by hand.
- *Alternative:* storing versions in the config table as a serialised array. Rejected: not queryable and races on concurrent saves.

### 4. Registration and update flow
- `Registry::synchronise()` scans `htdocs/themes/` with its own discovery: a folder in `htdocs/themes/` that contains at least one of `theme.html`, `theme.html.tpl`, `theme_admin.html` or `theme_admin.html.tpl` is a theme. `Factory::getThemesList()` is not reused because it only checks `theme.html`. It inserts missing records at the declared version without running scripts, and returns per-theme status: `up_to_date`, `update_available`, `downgraded`, `no_metadata`, `invalid_metadata`, `missing`.
- Called from the themes admin page and once from the system dbversion 52 upgrade step.
- `Registry::update(string $dirname)` runs `<theme>/theme_update.php` when present. The file must `return` a callable `function (string $previousVersion, array &$messages): bool`. Returning a closure instead of a named function avoids name clashes and folder names that are not valid PHP identifiers. Exceptions are caught and reported. On success the record gets the declared version and `time()`, and all compiled templates and caches are cleared (`icms_view_Tpl::clear_compiled_tpl()` and `clear_all_cache()`, since Smarty cannot clear per theme).
- No separate database version: themes normally own no tables, and the update script already receives the previous version, so it can branch on it with semver (`Comparator::lessThan($previousVersion, '1.2.0')`). A second counter would only add work for theme authors and an ambiguous "same version, higher dbversion" state.
- Comparison: `Comparator::greaterThan(declared, recorded)` → update; `lessThan` → downgraded; equal → up to date. A record without version and a theme that now has metadata counts as update available.

### 5. Packagist lookup
- Only for metadata with a `name`. Fetch `https://repo.packagist.org/p2/<vendor>/<package>.json` (the public, CDN-backed metadata endpoint), pick the highest stable version with `VersionParser::parseStability()` and `Comparator`.
- HTTP through a small stream-context helper with a 3 s timeout; no Composer `HttpDownloader` (it needs Composer IO/config setup).
- Results (including failures, as "unknown") are cached for 24 h in a JSON file in `ICMS_CACHE_PATH`, keyed by package name, so a page load does at most one request per package per day and a down Packagist does not retrigger timeouts.
- *Alternative:* RSS feed URL per theme (like `Versionchecker`). Rejected for now: no ecosystem of feeds exists; Packagist works for any Composer-published theme. Can be added later as an `extra.impresscms.update_url`.

### 6. Admin page
New `modules/system/admin/themes/` (`fct=themes`), menu entry in the system admin menu, language file `modules/system/language/english/admin/themes.php`. The list is an `icms_ipf_view_Table` on the handler; calculated columns (declared version, status, newer published release, markers) are methods on `SystemThemes`, filled from `Registry::synchronise()`, as `SystemRating::name()` does. Row actions use `addCustomAction()`: the table calls `$object->$method()` per row and prints the returned HTML in the actions column, so the method may return a form as well as a link. `getUpdateButton()` returns a small `<form method="post">` (`op=update`, `dirname`, `icms::$security` token), or an empty string when no update is available; `main.php` handles the POST and checks the token. `getForgetLink()` returns the standard delete link (`op=del`, `themes_id`) only for themes whose folder is gone, and `icms_ipf_Controller::handleObjectDeletion()` handles it (confirmation screen and token). The table is created with an `$actions` array without `edit` and `delete`, so the default edit and delete links are not shown. The actions column is narrow (30 px per action), so the update button is a short text button ("Update"). No separate Smarty template: `system_adm_themes.html` is dropped.

## Risks / Trade-offs

- [Theme update scripts run arbitrary PHP] → Only run on an explicit, token-protected admin action; themes can already contain PHP (`theme_functions.php` patterns, Smarty plugins), so the trust model does not change. Documented for theme authors.
- [`version` field out of sync with git tag on Packagist] → Document the rule; the overview shows declared vs. published version so a mismatch is visible.
- [Outbound requests from admin pages on locked-down servers] → 3 s timeout, failure cached for 24 h, nothing shown on failure.
- [A `.tpl`-only theme is versioned but cannot be selected or rendered yet, because `Factory` only knows `theme.html`/`theme_admin.html`] → The overview still lists it; rendering support is a separate change.
- [PHP 7.4 support (`config.platform.php` 7.4.33)] → No PHP 8-only syntax (no readonly properties, enums, constructor promotion).

## Migration Plan

1. Add `themes` to `$modversion["object_items"]` in `modules/system/icms_version.php`, so the system module update creates and syncs the table through `moduleUpgrade()`/`automaticUpgrade()` like the other IPF objects. System dbversion 52 in `modules/system/include/update.php` then only runs `synchronise()` (after the table exists), bump `ICMS_SYSTEM_DBVERSION` to 52. Fresh installs reach this step on the first admin visit; the installer SQL is not changed.
3. Ship `composer.json` for `iTheme` and `reflex`.
4. Rollback: the table is additive; dropping `system_themes` and resetting the system dbversion to 51 restores the previous state. Themes keep working without it because rendering never reads the table.

## Open Questions

- Package names for the bundled themes on Packagist (`impresscms/theme-itheme`, …) — they are not published yet, so the lookup simply finds nothing until they are. Can be decided when they are published.
