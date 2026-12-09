## 1. Entity

- [ ] 1.1 Add `initEnumVar()` and `getEnumOptions()` to `htdocs/libraries/Icms/Ipf/Entity.php`: data type INT for integer keys, TXTBOX with `maxlength` for string keys, map stored in `vars[$key]['enum']`, error for a default that is not an option or mixed key kinds
- [ ] 1.2 Handle enum fields at the start of `Ipf\Entity::getVar()`: label for `s`/`show`, escaped raw value when not an option, existing handling for other formats
- [ ] 1.3 Override `cleanVars()` in `Ipf\Entity`: normalise numeric strings for integer enums, reject values that are not options and empty required values with `setErrors()`, then call the parent
- [ ] 1.4 Return a select control with the enum options from `getControl()` when no control is set

## 2. Table and form

- [ ] 2.1 Make the `$method` argument of `Table::addFilter()` optional and use the enum options of the handler's entity when it is empty
- [ ] 2.2 Add `Column::setInlineEdit()` / `isInlineEdit()`
- [ ] 2.3 Render inline-editable enum columns in `Table` as select elements named `inline[<key>][<id>]`, add the security token and an `inlinesave` action button once, and add `Table::setInlineSaveOp()`
- [ ] 2.4 Update `modules/system/templates/system_persistabletable_display.html` for the inline selects and the token
- [ ] 2.5 Check that `Ipf/Form/Base.php` renders an enum field as a select through the default control, and that a `setControl()` override wins

## 3. Controller

- [ ] 3.1 Add `Controller::storeInlineEdits()`: token check, enum fields only, objects loaded with one `getObjects()` on the posted ids, unchanged and invalid values skipped, one `insert()` per changed object, result with saved count and rejected entries

## 4. Language and system module

- [ ] 4.1 Add the invalid-value and save-summary constants to `modules/system/language/english/common.php`
- [ ] 4.2 Add the same constants to `francais`, `italiano`, `nederlands` and `schinese`, and note them in `docs/language_changelog.md`
- [ ] 4.3 Bump the system module version so the changed table template is reloaded

## 5. Tests

- [ ] 5.1 Unit tests in `htdocs/tests/Unit/Ipf/` for declaration (defaults, string values, invalid default), display and edit values, `toArray()`, and validation (invalid, empty optional, empty required, numeric string)
- [ ] 5.2 Unit tests for the default form control and the filter options without a method
- [ ] 5.3 Unit tests for `storeInlineEdits()` with a stub handler: missing token, changes matched by id in any order, unchanged values not saved, invalid values rejected, unknown ids ignored, non-enum keys ignored
- [ ] 5.4 A test that an entity without enum fields gives the same `getVar()`, `toArray()` and form controls as before

## 6. Documentation

- [ ] 6.1 Write a guideline topic on enum fields for module authors, including the migration steps from hand-made status arrays (with the `icms-guideline-draft` skill)
- [ ] 6.2 Add an entry to `docs/changelog.md`

## 7. Verification

- [ ] 7.1 Run the unit test suite
- [ ] 7.2 On a local 2.1 site, with a content branch that adopts `initEnumVar()` for `content_status` and `content_visibility`: existing pages keep their status, the admin list shows labels, filters work without handler methods, the edit form shows both selects
- [ ] 7.3 On the same site: change the status of two pages inline and save; only those two are saved, a request without token is rejected, a posted invalid value is reported and ignored
- [ ] 7.4 Confirm that a module without enum fields (for example the system custom tags page) lists, filters, edits and saves as before
