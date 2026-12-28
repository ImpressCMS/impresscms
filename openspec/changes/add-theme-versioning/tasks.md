## 1. Theme metadata

- [x] 1.1 Add `Icms\View\Theme\Metadata` value object (package name, display name, version, normalised version, description, authors, license, screenshot, error) — PHP 7.4 compatible
- [x] 1.2 Add `Icms\View\Theme\MetadataReader::read()` that parses `composer.json` with `json_decode`, ignores files whose `type` is not `impresscms-theme`, validates the version with `Composer\Semver\VersionParser` and reports invalid JSON/version as an error instead of throwing
- [x] 1.3 Unit tests in `htdocs/tests/Unit/` for valid file, missing file, other type, invalid JSON, invalid version, missing `extra.impresscms` (defaults)

## 2. Storage

- [x] 2.1 Add `RecordStoreInterface` and `Registry` under `libraries/Icms/View/Theme/` (plain namespaced classes; `Registry` depends only on the interface)
- [x] 2.2 Add the IPF entity `SystemThemes` (`themes_id`, `dirname`, `version`, `last_update` via `quickInitVar`/`initVar`) and `SystemThemesHandler` in `modules/system/admin/themes/class/themes.php`; the handler implements `RecordStoreInterface` with `getObjects()`, `insert()` and `delete()`, keeps `dirname` unique itself (update-if-exists in `save()`, first row wins in `all()`)
- [x] 2.3 Replace `DatabaseRecordStore` by the handler everywhere and delete `DatabaseRecordStore.php`
- [x] 2.4 Add `"themes"` to `$modversion["object_items"]` in `modules/system/icms_version.php`; change system dbversion step 52 in `modules/system/include/update.php` to drop the `icms_db_legacy_updater_Table` creation and only run `synchronise()` once the table exists (ensure the IPF upgrade has run first, via `automaticUpgrade('system', 'themes')` if the step runs before it); keep `ICMS_SYSTEM_DBVERSION` at 52
- [x] 2.5 Remove the hand-written `themes` table from `install/sql/mysql.structure.sql` and the theme registration from `install/makedata.php` (fresh installs get the table and records through step 52 on the first admin visit)

## 3. Status detection and update

- [x] 3.1 Implement `synchronise()` on the handler: scan `htdocs/themes/` only, recognising a folder as a theme when it has `theme.html`, `theme.html.tpl`, `theme_admin.html` and/or `theme_admin.html.tpl`, insert missing records at declared version without running scripts, return status per theme (`up_to_date`, `update_available`, `downgraded`, `no_metadata`, `invalid_metadata`, `missing`)
- [x] 3.2 Implement version comparison with `Composer\Semver\Comparator` (declared vs. recorded version; record without version + metadata now present = update available)
- [x] 3.3 Implement `update()`: run the callable returned by `theme_update.php` when present with the previous version and a messages array, catch exceptions, keep the record on failure, store new version and time on success, clear the theme's compiled template cache
- [x] 3.4 Implement removal of the record of a missing theme
- [x] 3.5 Unit tests for status detection (newer, equal, older, no metadata, missing folder) and for discovery (each of the four template files, none of them, folder in `modules/system/themes/` ignored) and for update success/failure/exception

## 4. Packagist lookup

- [x] 4.1 Add a release checker that fetches `https://repo.packagist.org/p2/<vendor>/<package>.json` with a 3 s stream timeout and selects the highest stable version
- [x] 4.2 Cache results and failures for 24 h per package in a JSON file in `ICMS_CACHE_PATH`
- [x] 4.3 Unit tests with a stubbed fetcher: newer release, no newer release, only unstable releases, failure, cache hit

## 5. Admin page

- [x] 5.1 Rebuild `modules/system/admin/themes/main.php` on `icms_ipf_view_Table`: list from the handler, calculated columns as `SystemThemes` methods (declared/recorded version, status, newer published release, default/allowed markers), update as a POST form with security token, restricted to system administrators
- [x] 5.2 Remove the record of a missing theme with `icms_ipf_Controller::handleObjectDeletion()`, refusing themes whose folder still exists; drop the Smarty template `system_adm_themes.html` and its entry in `modules/system/icms_version.php`
- [x] 5.3 Adjust language constants in `modules/system/language/english/admin/themes.php` for the IPF columns; the system admin menu entry stays
- [x] 5.4 Replace hand-made message markup with `Icms\Core\Message::error()`/`::result()` and let `Registry::discover()` use `Icms\Core\Filesystem::getDirList()` before filtering with `isThemeFolder()`

## 6. Bundled themes and documentation

- [x] 6.1 Add `composer.json` (`type: impresscms-theme`, version, `extra.impresscms`) to `themes/iTheme` and `themes/reflex`
- [x] 6.2 Document the theme `composer.json` format, `theme_update.php` contract and the "keep `version` equal to the git tag" rule for theme authors in `docs/`
- [x] 6.3 Add a changelog entry in `docs/changelog.md`

## 7. Verification

- [x] 7.1 Run the PHPUnit suite
- [x] 7.2 On a local install: upgrade from system dbversion 51, confirm all themes are registered; bump a theme's version on disk, confirm "update available", run the update with and without `theme_update.php` (success and failing script); confirm a theme without `composer.json` still renders and shows "no version information"
- [x] 7.3 Re-run the PHPUnit suite and repeat the local-install checks for the IPF variant: fresh install (table and records appear after the first admin update), upgrade from dbversion 51, update success/failure, remove record of a missing theme via the confirmation screen
