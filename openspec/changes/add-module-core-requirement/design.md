## Context

See proposal.md for the motivation and specs/module-requirements/spec.md for the behaviour.

Two copies of the module installer exist and both must enforce the check:

- System Admin: `modules/system/admin/modulesadmin/main.php` dispatches `op=install` and `op=update` (confirmation screens) and `op=install_ok` and `op=update_ok` (the actual work), implemented in `modulesadmin.php` by `xoops_module_install()` and `icms_module_update()`.
- Installation wizard: `install/page_modulesinstall.php` calls its own `xoops_module_install()` in `install/modulesadmin.php`.

In all of them the first step is `Icms\Module\Entity::loadInfoAsVar()`, which includes the module's `icms_version.php` and fills `modinfo`. Nothing is written to the database before that step; everything after it writes. The check therefore fits right after `loadInfoAsVar()`.

2.1 must stay PHP 7.4 compatible: no `match`, union types, nullsafe operator, enums, `readonly` or `str_contains()`.

## Goals / Non-Goals

**Goals:**
- One check, used by every install and update path, unit-testable without a database or a running site.
- Refuse before the first write, so a refused install or update leaves nothing behind.

**Non-Goals:**
- Dependencies on other modules, PHP extensions or database versions.
- Changing how a 2.0.x core behaves (see Migration Plan).
- Composer-style constraint syntax (`^2.1`, ranges, upper bounds).

## Decisions

### Compare on the build number, not the version name
`icms_build` is compared with `ICMS_VERSION_BUILD` as an integer. Builds only go up (2.0.5 is 122, 2.1.0 Beta is 130, 3.0 starts at 300), and the 2.x maintenance releases stay below 130. `ICMS_VERSION_NAME` carries words like "Beta" and "Final", which makes `version_compare()` on it unreliable.
*Alternative:* `'icms' => '2.1.0'`. Rejected: needs parsing of the name, and a release candidate or beta would compare wrongly.

### A pure checker plus a method on the module entity
A new class `Icms\Module\Requirements` with one static method that takes the raw `requires` value, the current build and the current PHP version and returns a list of unmet requirements. Each entry has a code (`icms_build`, `php`, `invalid`), the required and current value, and a readable message. `Icms\Module\Entity::getUnmetRequirements()` calls it with `ICMS_VERSION_BUILD` and `PHP_VERSION` and the loaded `modinfo['requires']`. Because build and PHP version are arguments, the tests can cover every case without changing constants.
*Alternative:* inline checks in `main.php`. Rejected: the installation wizard has its own copy of the installer, and the module list needs the same answer.

### Fail closed on invalid declarations
A `requires` value that cannot be interpreted counts as unmet, with the code `invalid`. A typo in a module definition then shows up at install time instead of installing a module that the author meant to block. Unknown keys are ignored, so later keys (for example module dependencies) can be added without old cores refusing modules.

### Enforce in the workers, show in the screens
The hard check sits in `xoops_module_install()` and `icms_module_update()` (both copies), right after `loadInfoAsVar()`; on failure they return the usual failure HTML (`_MD_AM_FAILINS` / a new `_MD_AM_FAILUPD_REQ`) with the reasons and stop. The confirmation screens (`op=install`, `op=update`) and the module list call the same method only to inform the administrator and to hide the confirm, install and update actions. A request that skips the screens (a crafted POST to `install_ok`) is still refused by the worker.

### For an update, check the files on disk
`icms_module_update()` reloads the module definition from disk with `loadInfoAsVar()`, so `getUnmetRequirements()` sees the requirements of the new version, which is what matters. The module record is not written until after the check.

### Language constants in every bundled language
New constants are added to `english`, `francais`, `italiano`, `nederlands` and `schinese` (English text where no translation is available yet). On PHP 8 a missing constant is a fatal error, so every language file that ships must define them.

## Risks / Trade-offs

- [The module list template is stored in the database and refreshed only on a system module update] → Bump the system module version so the updated `system_adm_modulesadmin.html` is loaded. The hard checks in the workers work without that step.
- [A 2.0.x core ignores `requires`] → Documented: modules that need 2.1 and must stay safe on 2.0.x add their own guard at the top of `icms_version.php` (see Migration Plan). This is the agreed consequence of keeping `2.0.x` for bug fixes only.
- [`loadInfo()` includes module code before the check] → Unchanged from today; `icms_version.php` was already included before any write. The check adds no new code execution.
- [Fail closed blocks a module with a sloppy declaration] → The message names the invalid entry, so the author or administrator can fix it.

## Migration Plan

- No database migration. Modules without `requires` behave as before.
- Module authors add `requires` in their next release. The content module adds `'requires' => ['icms_build' => 130, 'php' => '7.4']` in 2.0.0 and removes `include/requirements.php` and its template.
- For 2.0.x sites, a module that needs 2.1 adds a guard at the top of `icms_version.php`: when `ICMS_VERSION_BUILD` is lower than the needed build and the request is `op=install_ok` or `op=update_ok` in the module administration, it redirects back to the module list with a message, before `loadInfoAsVar()` returns. This guard belongs to the module, not to this change; the documentation describes it.
- Rollback: revert the change. Modules keep working, because older cores ignore the `requires` key.
