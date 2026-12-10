## Why

A module cannot declare which ImpressCMS version it needs. The installer and the updater install any module they find, so a module built on 2.1-only IPF features installs "successfully" on an older core and then fails at runtime with fatal errors. A module's own `onInstall`/`onUpdate` hook cannot prevent this: it runs after the tables, the module record and the schema changes are already written, and the installer reports success regardless of its return value. Modules work around this with their own checks (for example `include/requirements.php` in the content module), which only run on their own admin pages, after installation.

This is needed now because the content module is being slimmed down on top of new IPF features: content 2.0.0 will require ImpressCMS 2.1, while content 1.4.x stays the line for 2.0. Other IPF modules will follow the same path.

Themes already get a `composer.json` with their own package type for version metadata (`add-theme-versioning`). Modules use the same file and the same constraint syntax, so module authors write requirements the way Composer packages do, and a later move to installing modules with Composer needs no second format.

## What Changes

- A module can declare its requirements in a `composer.json` in its folder, with `"type": "impresscms-module"` and a `require` section: `"impresscms/impresscms"` (a constraint on the core version, for example `"^2.1"`) and `"php"` (for example `">=7.4"`). Constraints use Composer's syntax and are evaluated with `composer/semver`, which the core already ships. The file is read with `json_decode` only; no module code is executed for this.
- The core gets a semantic version constant (`ICMS_VERSION_SEMVER`, for example `2.1.0-beta`) to evaluate `impresscms/impresscms` constraints against.
- Installing a module whose requirements are not met is refused before anything is written to the database, in System Admin and in the installation wizard. The administrator sees which requirement is not met.
- Updating an installed module to a version whose requirements are not met is refused before anything is changed; the installed version keeps working.
- The confirmation screens for install and update show the unmet requirements instead of a confirm button, and the module list marks a module that cannot be installed or updated.
- Modules without a `composer.json` of type `impresscms-module` are installed and updated as before.
- Not part of this change: installing or updating module files with `composer require` (needs an installer plugin and an `allow-plugins` change; a possible separate change), a backport to `2.0.x` (that branch only takes bug fixes), requirements on other modules or PHP extensions, and the online module catalog.

## Capabilities

### New Capabilities
- `module-requirements`: declaring a module's core and PHP version constraints in its `composer.json`, and enforcing them when a module is installed or updated.

### Modified Capabilities
<!-- none: openspec/specs/ has no existing capabilities -->

## Impact

- **Code**: a requirement check in `libraries/Icms/Module/` that reads the module's `composer.json` and evaluates the constraints (testable without a database), exposed on `Icms\Module\Entity`; called from `modules/system/admin/modulesadmin/main.php` (`install`, `install_ok`, `update`, `update_ok`), `modules/system/admin/modulesadmin/modulesadmin.php` (`xoops_module_install`, `icms_module_update`, `xoops_module_list`) and the installation wizard's own copy in `install/modulesadmin.php` and `install/page_modulesinstall.php`. New constant in `include/version.php`.
- **Templates and language**: the module list template `system_adm_modulesadmin.html` and new constants in the bundled languages of `modules/system/language/*/admin/modulesadmin.php`.
- **Dependencies**: none added; `composer/semver` is already installed through `composer/composer`.
- **Tests**: unit tests in `htdocs/tests/Unit/Module`.
- **Module authors**: new optional `composer.json` convention, documented in `docs/`. Modules that need 2.1 and must also be safe on 2.0.x still need their own guard in `icms_version.php`, because a 2.0.x core does not read the file.
- **Compatibility**: not breaking. PHP 7.4 compatible. No database changes.
