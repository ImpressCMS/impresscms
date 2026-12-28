## Context

See proposal.md for the motivation and specs/module-requirements/spec.md for the behaviour.

Two copies of the module installer exist and both must enforce the check:

- System Admin: `modules/system/admin/modulesadmin/main.php` dispatches `op=install` and `op=update` (confirmation screens) and `op=install_ok` and `op=update_ok` (the actual work), implemented in `modulesadmin.php` by `xoops_module_install()` and `icms_module_update()`.
- Installation wizard: `install/page_modulesinstall.php` calls its own `xoops_module_install()` in `install/modulesadmin.php`.

In all of them the first step is `Icms\Module\Entity::loadInfoAsVar()`, which includes the module's `icms_version.php`. Nothing is written to the database before that step; everything after it writes. The check therefore fits right after `loadInfoAsVar()`.

The core already ships `composer/semver` 3.x (through `composer/composer`). `add-theme-versioning` reads a theme's `composer.json` with `json_decode` and recognises it by `"type": "impresscms-theme"`.

The core's version is only available as `ICMS_VERSION_NAME` ("ImpressCMS 2.1.0 Beta"), `ICMS_VERSION_STATUS` (1 alpha, 2 beta, 3 RC, 10 final) and `ICMS_VERSION_BUILD`.

2.1 must stay PHP 7.4 compatible: no `match`, union types, nullsafe operator, enums, `readonly` or `str_contains()`.

## Goals / Non-Goals

**Goals:**
- One check, used by every install and update path, unit-testable without a database or a running site.
- Refuse before the first write, so a refused install or update leaves nothing behind.
- The same file format and constraint syntax as Composer packages, so a later Composer-based installation channel can reuse the declarations as they are.

**Non-Goals:**
- Installing module files with `composer require` (installer plugin, `allow-plugins`, a package repository).
- Dependencies on other modules or PHP extensions; `require` entries other than `impresscms/impresscms` and `php` are ignored.
- Changing how a 2.0.x core behaves (see Migration Plan).

## Decisions

### Requirements live in the module's composer.json
A module declares `"type": "impresscms-module"` and puts its constraints in `require`, as a Composer package would. The file is read with `json_decode`; no module code runs for the check.
*Alternative:* a `requires` key in `icms_version.php` with a minimum build number. Rejected: a format of our own, a minimum only (no upper bound such as `<3.0`), and a second declaration once modules are installed through Composer. The theme metadata already uses `composer.json`.

### A semantic core version as a constant
`include/version.php` gets `ICMS_VERSION_SEMVER` (`2.1.0-beta` now), maintained together with `ICMS_VERSION_NAME` at each release. `impresscms/impresscms` constraints are evaluated against it with `Composer\Semver\Semver::satisfies()`; `php` constraints against `PHP_VERSION`. With Composer's rules `^2.1` accepts `2.1.0-beta`, so a module requiring `^2.1` installs on the 2.1 beta.
*Alternative:* derive the version from `ICMS_VERSION_NAME` and `ICMS_VERSION_STATUS`. Rejected: names such as "2.0.0 Beta 3" make the parsing fragile, and a constant is one line per release.
*Alternative:* the root `composer.json` `version` field. Rejected: Composer advises against a hard-coded `version` in a root package, and the file is not guaranteed to be on the web server.

### A pure checker plus a method on the module entity
A new class `Icms\Module\Requirements` with one static method that takes the decoded `composer.json` data (or a read error), the core version and the PHP version, and returns a list of unmet requirements. Each entry has a code (`impresscms`, `php`, `invalid`), the constraint, the current version and a readable message. A small reader returns the decoded data of `modules/<dirname>/composer.json`, or nothing when the file is missing or of another type. `Icms\Module\Entity::getUnmetRequirements()` combines both with `ICMS_VERSION_SEMVER` and `PHP_VERSION`. Because the versions are arguments, the tests cover every case without changing constants.
*Alternative:* inline checks in `main.php`. Rejected: the installation wizard has its own copy of the installer, and the module list needs the same answer.
*Later:* once `add-theme-versioning` is merged, the theme and module readers can share one `composer.json` reader; not required for this change.

### Fail closed on invalid declarations
A `composer.json` that cannot be parsed, or a constraint that `composer/semver` rejects, counts as unmet with the code `invalid`. A typo then shows up at install time instead of installing a module that the author meant to block. A broken file is treated as invalid even though its `type` cannot be read, because it sits in a module folder and might be meant as module metadata.

### Enforce in the workers, show in the screens
The hard check sits in `xoops_module_install()` and `icms_module_update()` (both copies), right after `loadInfoAsVar()`; on failure they return the usual failure HTML (`_MD_AM_FAILINS` / a new `_MD_AM_FAILUPD_REQ`) with the reasons and stop. The confirmation screens (`op=install`, `op=update`) and the module list call the same method only to inform the administrator and to hide the confirm, install and update actions. A request that skips the screens (a crafted POST to `install_ok`) is still refused by the worker.

### For an update, check the files on disk
The check reads the `composer.json` that is on disk now, which belongs to the new version, so the requirements of the version being installed are checked. The module record is not written until after the check.

### Language constants in every bundled language
New constants are added to `english`, `francais`, `italiano`, `nederlands` and `schinese` (English text where no translation is available yet). On PHP 8 a missing constant is a fatal error, so every language file that ships must define them.

## Risks / Trade-offs

- [The module list template is stored in the database and refreshed only on a system module update] → Bump the system module version so the updated `system_adm_modulesadmin.html` is loaded. The hard checks in the workers work without that step.
- [`ICMS_VERSION_SEMVER` is forgotten at a release] → A unit test checks that it is a valid version and agrees with `ICMS_VERSION_NAME` and `ICMS_VERSION_STATUS`.
- [A 2.0.x core ignores `composer.json`] → Documented: modules that need 2.1 and must stay safe on 2.0.x add their own guard at the top of `icms_version.php` (see Migration Plan). This is the agreed consequence of keeping `2.0.x` for bug fixes only.
- [`composer/semver` is a transitive dependency through `composer/composer`] → Add it to `require` in `htdocs/composer.json` so it stays when `composer/composer` is ever dropped.
- [Fail closed blocks a module with a sloppy declaration] → The message names the invalid entry, so the author or administrator can fix it.

## Migration Plan

- No database migration. Modules without `composer.json` behave as before.
- Module authors add a `composer.json` in their next release. The content module adds one with `"type": "impresscms-module"` and `"require": {"impresscms/impresscms": "^2.1", "php": ">=7.4"}` in 2.0.0, and removes `include/requirements.php` and its template.
- For 2.0.x sites, a module that needs 2.1 adds a guard at the top of `icms_version.php`: when `ICMS_VERSION_BUILD` is lower than 130 and the request is `op=install_ok` or `op=update_ok` in the module administration, it redirects back to the module list with a message, before `loadInfoAsVar()` returns. This guard belongs to the module, not to this change; the documentation describes it.
- Rollback: revert the change. Modules keep working, because older cores ignore their `composer.json`.
