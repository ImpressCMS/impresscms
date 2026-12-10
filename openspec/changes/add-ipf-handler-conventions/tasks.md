## 1. Handler

- [ ] 1.1 Make all arguments after `$db` of `Icms\Ipf\Handler::__construct()` optional (`null` = derive) and update its docblock
- [ ] 1.2 Add a protected resolver for the module directory: class file below `ICMS_MODULES_PATH` first, then the `mod_<module>_` class-name prefix
- [ ] 1.3 Add a protected resolver for the item: class name without namespace, `mod_<module>_` prefix (case-insensitive) and `Handler` suffix, lower-cased
- [ ] 1.4 Fill `keyName`, `identifierName` and `summaryName` in the order passed argument > declared property > convention (`{item}_id`, `{item}_title`, none)
- [ ] 1.5 Throw `\InvalidArgumentException` naming the class and the missing value when the module or item cannot be determined
- [ ] 1.6 Keep table, object class, page, module path and URL, and upload path and URL computed from the resolved values exactly as today

## 2. Tests

- [ ] 2.1 Fixtures under `htdocs/tests/Support/` with a fake `modules/<dir>/class/` layout: a handler with only `$db`, one with declared properties, one with a composite key, one with all six arguments, one in a directory whose name differs from its class prefix, and one outside the conventions
- [ ] 2.2 Unit tests in `htdocs/tests/Unit/Ipf/HandlerConventionsTest.php` for every scenario in the spec, including that the all-arguments handler matches the values computed before the change

## 3. Documentation

- [ ] 3.1 Write a guideline topic on IPF handler conventions for module authors (short constructor, declared properties with matching types, no hard-coded module name) with the `icms-guideline-draft` skill
- [ ] 3.2 Add an entry to `docs/changelog.md`

## 4. Verification

- [ ] 4.1 Run the unit test suite
- [ ] 4.2 On a local 2.1 site: switch the content module's handler to `parent::__construct($db)` with `summaryName` declared, and check the admin list, a page view, search and the blocks
- [ ] 4.3 Check that the system module's IPF pages and a module with the full constructor (downloads) behave as before
