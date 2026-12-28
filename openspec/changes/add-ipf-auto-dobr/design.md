## Context

See proposal.md for the motivation and specs/ipf-auto-dobr/spec.md for the behaviour.

On `main`:

- **The form element:** the `Icms\Form\Elements\Dhtmltextarea` constructor chooses the editor:
  - It takes `$options['editor']`, or else `editor_default`.
  - It looks for `icms_version.php`, then `xoops_version.php`, logging a deprecation for the latter.
  - It checks `use_wysiwygeditor` for `icms::$module` (module 1 for comments), and treats guests as the anonymous group.
  - It loads the editor's class.
- **The helper:** `icms_need_do_br($moduleName = false)` in `include/functions.php` does the same check, without the deprecation and the editor option. It uses `icms::$user->getGroups()` without a null check, so it fails for guests.
- **The `dobr` field:** `Ipf\Entity::initCommonVar('dobr', $displayOnForm = true, $default = 'notdefined')` declares an INT field with the `yesno` control. Its default value is true unless `$default` is given.
  - `getVar()` uses `vars['dobr']['value']` for text areas (lines 903 and 929).
  - `getValueFor()` uses it at line 719.
- **Filling from a form:** `Ipf\Controller::postDataToObject()` fills an object from `$_POST`. It is called by `storeFromDefaultForm()` and the other form-store paths.
- **Modules:** content calls `initCommonVar('dobr', false, true)` and sets `dobr` in `beforeSave()` from its own `need_do_br()`. imblogging does the same with `false, false`. news and downloads show the field.

2.1 must stay PHP 7.4 compatible.

## Goals / Non-Goals

**Goals:**
- No module code to decide `dobr`.
- The decision for `dobr` always matches the editor the form showed.
- Fix the guest crash and the `icms_version.php` gap in the shared logic.

**Non-Goals:**
- Per-field `dobr` (one entity with several text areas edited by different editors). There is one `dobr` per entity, as today.
- Remembering which editor was used. The decision is made at submission, with the same inputs the form used.
- Changing `$options['editor']` overrides per field.

## Decisions

### `'auto'` as the `dobr` default
`initCommonVar('dobr', $displayOnForm, 'auto')` stores the initial value true, hides the field from the form, and records `$this->autoDobr = true`.

The existing parameter is reused because modules already pass their default there (`true`, `false`, `1`), and the string `'auto'` cannot be confused with those values.

*Alternative:* a separate `setAutoDobr()` method. Rejected: it is one more call per entity for what is a property of the same field.

*Alternative:* make it the default for every `initCommonVar('dobr')`. Rejected: news and downloads let authors choose, and switching that silently changes how their content is shown.

### Decide in `postDataToObject()`, not in `beforeSave()`
The editor decision describes how the text was written, so it belongs to the form submission. In `postDataToObject()`:
- `dobr` is not taken from `$_POST`;
- it is set to `!Dhtmltextarea::usesWysiwyg($this->handler->getModuleInfo()->getVar('mid'))`.

Saves without a form keep their value. Counter updates, imports and code would otherwise get the visitor's editor rights. Content now works around this with an `updating_counter` flag.

### One static decision method
`Dhtmltextarea::usesWysiwyg(int $moduleId, ?string $editor = null): bool` holds:
- the version-file lookup, including the deprecation;
- the group check, with guests as the anonymous group.

The constructor calls it for its module id and editor. `icms_need_do_br()` becomes a wrapper: it resolves the module (by name, or `icms::$module`) and returns `!usesWysiwyg($mid)`. This keeps the function's signature for existing callers.

### The module of the decision
The form element checks `icms::$module`, which is the page's module. Automatic dobr uses the handler's module.

On a module's own form pages, where IPF forms are shown, both are the same. A form for module A shown on a page of module B would already show B's editor choice today. That case is documented, not changed.

## Risks / Trade-offs

- **[An editor's own `$options['editor']` differs from the default editor]**
  - IPF forms do not pass that option, so for IPF forms the decision uses the same editor as the form.
  - A module that builds its own form with another editor must not use automatic dobr. This is documented.
- **[Existing rows written before adoption]**
  - Their stored `dobr` is kept until they are saved from a form again, the same as with content's current `beforeSave()` logic.
- **[Rights changed between showing and submitting the form]**
  - The decision uses the rights at submission. The window is negligible and the result is the same as content's current code.

## Migration Plan

- No database changes.
- Module adoption (content 2.0.0, separate repository):
  1. Change `initCommonVar('dobr', false, true)` to `initCommonVar('dobr', false, 'auto')`.
  2. Remove `need_do_br()`.
  3. Remove `$obj->setVar('dobr', $obj->need_do_br())` from `beforeSave()`.
- Rollback: revert the change. Modules that adopted `'auto'` would then get a field with the default value `'auto'`. They declare ImpressCMS 2.1 with this change through `add-module-core-requirement`.
