## 1. Requirement check

- [ ] 1.1 Add `Icms\Module\Requirements` in `htdocs/libraries/Icms/Module/Requirements.php` with a static check that takes the raw `requires` value, a build number and a PHP version and returns the unmet requirements (code, required, current, message); PHP 7.4 compatible
- [ ] 1.2 Handle `icms_build` (integer or string of digits), `php` (version string), unknown keys (ignored), a missing or empty `requires` (met) and invalid values (unmet, code `invalid`)
- [ ] 1.3 Add `Icms\Module\Entity::getUnmetRequirements()` that passes `modinfo['requires']`, `ICMS_VERSION_BUILD` and `PHP_VERSION` to the checker
- [ ] 1.4 Unit tests in `htdocs/tests/Unit/Module/RequirementsTest.php` for every scenario of the "Declaring requirements" and "Invalid requirement values" requirements

## 2. Language

- [ ] 2.1 Add the constants for unmet requirements, invalid declarations, refused install, refused update and "not installable" to `modules/system/language/english/admin/modulesadmin.php`
- [ ] 2.2 Add the same constants to `francais`, `italiano`, `nederlands` and `schinese` (translated where possible, English otherwise)
- [ ] 2.3 Note the new constants in `docs/language_changelog.md`

## 3. Enforce in System Admin

- [ ] 3.1 In `modules/system/admin/modulesadmin/modulesadmin.php`, make `xoops_module_install()` stop right after `loadInfoAsVar()` when requirements are unmet, returning the failure HTML with the reasons
- [ ] 3.2 Do the same in `icms_module_update()`, before the template cache is cleared and the module record is written
- [ ] 3.3 In `modules/system/admin/modulesadmin/main.php`, show the unmet requirements on the `op=install` and `op=update` screens and leave out the confirm button
- [ ] 3.4 In `xoops_module_list()`, pass the unmet requirements of installed and not-installed modules to the template
- [ ] 3.5 Update `modules/system/templates/system_adm_modulesadmin.html` to mark not-installable modules, show the reasons and hide the install and update actions for them
- [ ] 3.6 Bump the system module version so the changed template is reloaded on update

## 4. Enforce in the installation wizard

- [ ] 4.1 In `install/modulesadmin.php`, make the wizard's `xoops_module_install()` stop after `loadInfoAsVar()` when requirements are unmet
- [ ] 4.2 In `install/page_modulesinstall.php`, show the skipped module with its reasons and continue with the other modules

## 5. Documentation

- [ ] 5.1 Write a guideline topic for module authors on the `requires` key, including the `icms_version.php` guard for modules that must also be safe on 2.0.x (with the `icms-guideline-draft` skill)
- [ ] 5.2 Add an entry to `docs/changelog.md`

## 6. Verification

- [ ] 6.1 Run the unit test suite
- [ ] 6.2 On a local 2.1 site: install a test module with `'requires' => ['icms_build' => 999]` and confirm it is refused with no tables, module record, templates, blocks or config left behind
- [ ] 6.3 On the same site: install the test module without the requirement, then raise it on disk and confirm the update is refused and the recorded version is unchanged
- [ ] 6.4 Confirm the module list shows the module as not installable or not updatable, and that modules without `requires` install and update as before
- [ ] 6.5 Confirm the installation wizard skips a module with unmet requirements and installs the rest
