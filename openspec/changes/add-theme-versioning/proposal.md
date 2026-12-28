## Why

Modules carry version information and have an update routine, but themes in `htdocs/themes/` have none: a theme is just a folder that is detected by the presence of its template file. Site administrators cannot see which version of a theme is installed, whether a newer one is available, or run the changes a new theme version needs. Theme authors have no supported way to ship versioned releases.

## What Changes

- Themes in `htdocs/themes/` can declare metadata in a `composer.json` file in their folder (`"type": "impresscms-theme"`, `version`, and an `extra.impresscms` block with display name and screenshot). No JavaScript tooling is involved; Composer's file format is reused so a theme is also a valid Composer package.
- The installed version of each theme is recorded in a new IPF object `system_themes` (directory name, version, last update time). Themes found on disk are registered automatically. A folder counts as a theme when it contains `theme.html`, `theme.html.tpl`, `theme_admin.html` and/or `theme_admin.html.tpl`.
- The system compares the version on disk with the recorded version and reports when a theme needs an update. The administrator runs the update from the admin area; an optional update script shipped with the theme is executed with the previously recorded version, and the recorded version is updated. Themes have no separate database version: the theme version alone drives updates.
- For themes published on Packagist, the system checks (cached, fail-silent) whether a newer release exists and shows it in the admin area.
- A new "Themes" page in System Admin lists all themes with their version, recorded version, status and actions.
- The bundled themes `iTheme` and `reflex` get a `composer.json`.
- Themes without a `composer.json` keep working unchanged and are shown as "no version information".

## Capabilities

### New Capabilities
- `theme-versioning`: declaring theme metadata and version, recording the installed version, detecting and running theme updates, and checking for newer published releases.

### Modified Capabilities
<!-- none: openspec/specs/ has no existing capabilities -->

## Impact

- **Database**: new IPF object `system_themes`. No SQL is written: the table is created and kept in sync with the object definition by the IPF updater (`automaticUpgrade()`), called from a new system module `dbversion` step (52) in `modules/system/include/update.php`; `ICMS_SYSTEM_DBVERSION` is bumped. Fresh installs get the table through that same step on the first admin visit, so `install/sql/mysql.structure.sql` and `install/makedata.php` stay unchanged.
- **Code**: new theme metadata reader and registry under `libraries/Icms/View/Theme/`, plus an IPF entity and handler (`SystemThemes`, `SystemThemesHandler`) under `modules/system/admin/themes/class/`; theme discovery in `Icms\View\Theme\Factory` stays the source of which themes exist.
- **Admin**: new `modules/system/admin/themes/` page built on the IPF table view and `Controller::handleObjectDeletion()`, and language constants.
- **Dependencies**: none added. `composer/semver` (already installed through `composer/composer`) is used for version comparison.
- **Network**: optional outbound HTTPS request to `repo.packagist.org` from the admin area, cached.
- **Theme authors**: new, optional `composer.json` convention and optional update script; documented in `docs/`.
- **Out of scope**: admin themes in `htdocs/modules/system/themes/`; rendering or selecting themes by a `.tpl` template file (only used here to recognise a theme folder); installing or updating theme files with `composer require`/`composer update` (needs a Composer installer plugin and an `allow-plugins` change); this may follow as a separate change.
