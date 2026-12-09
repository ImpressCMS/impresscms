## 1. Entity

- [ ] 1.1 Add a protected helper to `htdocs/libraries/Icms/Ipf/Entity.php` that returns the formatter method name for a field (`'format' . str_replace('_', '', ucwords($key, '_'))`) or null when the class has no such method, cached per class and field in a static array
- [ ] 1.2 At the start of `Ipf\Entity::getVar()`, for format `s`/`show` (any case) and a declared field without a running formatter, call the formatter with the raw value and return its result
- [ ] 1.3 Add the per-object re-entrancy guard (`$formatting[$key]`), set around the formatter call and cleared in `finally`
- [ ] 1.4 Document the convention in the `getVar()` docblock (naming, raw input, no escaping, other formats unaffected)

## 2. Tests

- [ ] 2.1 Unit tests in `htdocs/tests/Unit/Ipf/DisplayFormatterTest.php` with a fixture entity: formatter used for `s` and `show`, not used for `e`/`n`/`p`/`f`, name conversion (multi-part and single-word fields), raw value passed, return value not escaped, field without formatter unchanged
- [ ] 2.2 Tests for the re-entrancy guard (formatter wrapping its own default display) and a formatter that uses another formatted field
- [ ] 2.3 Tests that `toArray()`, a table column without a custom method and a single view show the formatter result, and that a column with a custom value method keeps it
- [ ] 2.4 Test that a subclass `getVar()` override and formatters work together

## 3. Documentation

- [ ] 3.1 Write a guideline topic on IPF display formatters for module authors, including the migration from `getVar()` overrides and escaping advice (with the `icms-guideline-draft` skill)
- [ ] 3.2 Add an entry to `docs/changelog.md`

## 4. Verification

- [ ] 4.1 Run the unit test suite
- [ ] 4.2 On a local 2.1 site, with a content branch that uses formatters instead of its `getVar()` override: check the admin list, the page view, the sub-page list and the blocks show the same values as before
- [ ] 4.3 Check that imblogging and news, which still override `getVar()`, behave as before
