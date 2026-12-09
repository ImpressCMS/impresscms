## 1. Editor decision

- [ ] 1.1 Add the static method `usesWysiwyg(int $moduleId, ?string $editor = null): bool` to `htdocs/libraries/Icms/Form/Elements/Dhtmltextarea.php`:
  - Look for `icms_version.php`, then `xoops_version.php`, and log a deprecation for the latter.
  - Check the `use_wysiwygeditor` right, counting guests as the anonymous group.
- [ ] 1.2 Use it in the `Dhtmltextarea` constructor, without changing which editor is loaded
- [ ] 1.3 Make `icms_need_do_br()` in `htdocs/include/functions.php` resolve the module and return `!usesWysiwyg($mid)`. This also fixes the crash for guests.

## 2. IPF

- [ ] 2.1 Support the `'auto'` default for `dobr` in `Ipf\Entity::initCommonVar()`:
  - Store `true` as the initial value.
  - Hide the field from the form.
  - Set an `autoDobr` flag on the entity.
- [ ] 2.2 In `Ipf\Controller::postDataToObject()`, for entities with `autoDobr`:
  - Ignore a posted `dobr`.
  - Set it to `!usesWysiwyg(<handler module id>)`.

## 3. Tests

- [ ] 3.1 Unit tests for `usesWysiwyg()`:
  - `icms_version.php` only;
  - `xoops_version.php` only, with the deprecation logged;
  - no version file;
  - no right;
  - a guest.
- [ ] 3.2 Unit test that `icms_need_do_br()` for a guest returns a value instead of failing
- [ ] 3.3 Unit tests for automatic dobr:
  - not on the form;
  - set from the decision on form fill;
  - posted value ignored;
  - unchanged when saved without a form;
  - other defaults unchanged.

## 4. Documentation

- [ ] 4.1 Add automatic dobr to the IPF guideline for module authors, including the migration from `need_do_br()`, with the `icms-guideline-draft` skill
- [ ] 4.2 Add an entry to `docs/changelog.md`

## 5. Verification

- [ ] 5.1 Run the unit test suite
- [ ] 5.2 On a local 2.1 site, with a content branch that uses `'auto'`:
  - Save a page with the WYSIWYG editor and check there is no double spacing.
  - Remove the WYSIWYG right, save again with the plain text area, and check the line breaks are kept.
- [ ] 5.3 Check that a page view by a guest no longer fails where `icms_need_do_br()` is called, and that news and downloads keep their `dobr` field
