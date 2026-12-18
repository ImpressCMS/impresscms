## Context

See proposal.md for the motivation and specs/ipf-enum-fields/spec.md for the behaviour.

The IPF layers this change touches, as they are on `main`:

- **Entity** (`Ipf/Entity.php`): `initVar()` stores per-field metadata in `$this->vars[$key]`, including a legacy `options` string (pipe-separated labels, matched by 1-based position, used as a multi-value list in the `getVar()` default branch). `setControl()` stores a control definition per field; `getVar($key, 's')` formats values by data type. Validation happens in `Core\Entity::cleanVars()`, which `Ipf\Handler::insert()` calls before writing.
- **Form** (`Ipf/Form/Base.php`): picks an element per field from the control set with `setControl()` or from the data type. When a field has a control, it is passed to `getControl()`; the select element (`Ipf/Form/Elements/Select.php`) already accepts `'options' => [value => label]` in the control definition.
- **Table** (`Ipf/View/Table.php`, `View/Column.php`): a column shows `getVar($key)` or the result of a custom object method. `addFilter($key, $method)` calls the handler method to get the filter options and adds a criterion `key = value`. The list template `system_persistabletable_display.html` already wraps the rows in a form with hidden `<id>_objects[]` fields and action buttons.
- **Controller** (`Ipf/Controller.php`): `storeFromDefaultForm()`, `handleObjectDeletion()`, no batch saving, no token checks (B7).
- In system pages, the `op` name `changedField` already means "reload the form because a field changed" (`Form/Base.php`). The content module uses the same name for its batch save from the table.

2.1 must stay PHP 7.4 compatible.

## Goals / Non-Goals

**Goals:**
- A module declares an enum field in one call and writes no other code for display, validation, form, filter or inline editing.
- Existing fields and data are reusable without migration.
- Every addition is opt-in; existing modules behave the same.

**Non-Goals:**
- Multi-value enums (sets). The legacy pipe `options` string keeps that role.
- Options loaded from the database or another handler at runtime (categories, users). Those stay handler-method filters and `setControl()` selects.
- Inline editing of other field types (text, dates).
- The general opt-in token check for `storeFromDefaultForm()` and `handleObjectDeletion()` (P2). The new inline save checks the token because it is new code with no callers to keep compatible.

## Decisions

### Enum metadata in its own key, not in the legacy `options`
`initEnumVar($key, array $options, $default, $required = false, $form_caption = '', $form_dsc = '')` calls `initVar()` with data type `XOBJ_DTYPE_INT` when all option keys are integers, else `XOBJ_DTYPE_TXTBOX` with `maxlength` set to the longest key, and stores the map in `$this->vars[$key]['enum']`. A helper `getEnumOptions($key)` returns it (empty array for other fields).
*Alternative:* reuse the `options` string. Rejected: it is positional (1-based), multi-valued and labels-only; content's values 1 to 5 would only match by accident, and string values would not work.
*Alternative:* a new data type constant (`XOBJ_DTYPE_ENUM`). Rejected: the data type drives the column type in the IPF updater and the cleaning in `cleanVars()`; keeping INT/TXTBOX guarantees the stored values and columns stay exactly as they are (spec: Stored values are unchanged).

### Display through `getVar()`
`Ipf\Entity::getVar()` checks for `enum` metadata first: format `s`/`show` returns the label, or the escaped raw value when it is not an option; other formats fall through to the existing data-type handling. `toArray()` uses `getVar($key, 's')` already, so it follows. Labels are not escaped: they come from module code and language files, and translations contain entities such as `&egrave;`.
*Trade-off:* a module that switches a field to `initEnumVar()` and compared `toArray()` values to its constants in templates must compare against `getVar($key, 'e')` instead. Documented in the migration guide.

### Validation in `cleanVars()`
`Ipf\Entity` overrides `cleanVars()`: for each enum field it normalises a numeric string to an integer for integer enums, rejects a value that is not an option (and an empty value when the field is required) with `setErrors()`, and then calls the parent. `Ipf\Handler::insert()` already stops when `cleanVars()` fails, so nothing is written.
*Alternative:* check in `Handler::insert()`. Rejected: `cleanVars()` is the existing validation point and also covers handlers that override `insert()`.

### Default form control derived from the metadata
In `Ipf\Entity::getControl($key)`, when no control is set and the field has `enum` metadata, return `['name' => 'select', 'options' => $enum]`. The form then uses the existing select element with its existing `options` support. A control set with `setControl()` wins.

### Filter without a method
`Table::addFilter($key, $method = false, $default = false)`: when `$method` is empty and the handler's entity (a fresh object from `$handler->create(false)`, created once per table) declares `$key` as an enum, the filter options are the enum options. The criterion stays `key = value`. Handler-method and criteria-array filters keep their current path.

### Inline editing marked on the column
`Column::setInlineEdit(true)` (a setter, because the constructor already has seven positional parameters). For such a column the table renders a select element named `inline[<key>][<id>]` with the field's options, adds `icms::$security->getTokenHTML()` once and an action button with the operation name `inlinesave` (overridable through `Table::setInlineSaveOp()`). Ids in the field names make the controller independent of the row order.
*Alternative:* keep the content module's `<key>[]` arrays paired with `<id>_objects[]` by position. Rejected: fragile, and the source of the pairing bug.
*Alternative:* the operation name `changedField`. Rejected: it already means "form field changed" in system pages.

### One controller method for the save
`Controller::storeInlineEdits(): array` checks `icms::$security->check()`; on failure it returns `['error' => <token error>]` without changes. It then reads `$_POST['inline']`, accepts only keys that are enum fields of the entity, loads each object once by id (unknown ids are skipped), applies values that differ and are options, and calls `$handler->insert($obj)` once per changed object. It returns `['saved' => int, 'rejected' => [[id, key, value], ...]]`. The module decides how to report it; a helper message constant formats the usual "n items updated".
*Trade-off:* any enum field of the entity can be posted, not only the columns marked editable, because the controller does not know the table configuration. The page is an admin page with the same rights as the edit form, which can change every field anyway.

### Language
New constants in `modules/system/language/<lang>/common.php` for the invalid-value error and the save summary, in all five bundled languages (English text where no translation exists yet). On PHP 8 a missing constant is a fatal error.

## Risks / Trade-offs

- [The list template is stored in the database and refreshed only on a system module update] → Bump the system module version in the same change. Until the update, inline columns render as read-only labels because the template lacks the select block; nothing breaks.
- [`getVar()` is a hot path] → The enum check is one `isset()` on the field's metadata; no measurable cost.
- [Modules with a `getVar()` override (content, imblogging) bypass the new display for their own fields] → Expected: those overrides go away when the module adopts `initEnumVar()`; until then nothing changes for them.
- [Loading each object separately in the inline save] → The number of rows is the table's page size (at most a few hundred); one `getObjects()` with an `IN` criterion is used instead of `get()` per id.

## Migration Plan

- Core: no database changes; bump the system module version for the template.
- Module adoption (content 2.0.0, separate repository), for each status-like field:
  1. Replace `quickInitVar('content_status', XOBJ_DTYPE_INT, ...)` and `setControl(...)` with `initEnumVar('content_status', [...], CONTENT_CONTENT_STATUS_PUBLISHED, true)`; the value constants stay, because other code compares against them.
  2. Remove `getContent_statusArray()` / `getContent_visibleArray()`, `content_status()` / `content_visibility()`, `getContent_*Control()`, and the enum branches of the `getVar()` override.
  3. In the admin page: `addFilter('content_status')` without a method, `$column->setInlineEdit(true)` for both columns, and replace the `changedField` branch with `storeInlineEdits()`.
  4. Check templates that compare `toArray()` values with the constants.
- Rollback: revert the change; modules that adopted `initEnumVar()` need ImpressCMS 2.1 with this change (declared through `add-module-core-requirement`).
