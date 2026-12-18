## Why

IPF has no notion of a field with a fixed set of values, such as a status or a visibility. Every module builds it by hand, in five places that must stay in sync: constants for the values, a handler method returning value => label, an object method turning the stored value into its label, a `get*Control()` method building a select for the admin table, a `setControl()` call for the form, a filter registration, and an admin `op` that saves the selects posted from the table. The content module spends about 110 lines on this for two fields (`content_status`, `content_visibility`); imblogging and simplecart repeat the same pattern for their status fields.

The hand-made versions also have bugs that a shared implementation would not: the content module's batch save pairs posted values by list position instead of by object id, has no security token check (B3 in the content analysis), and accepts any integer, also one that is not a valid status.

This is the first "slice" of the IPF extensions for a lean content module (P7): one pattern removed from the module end to end, through every IPF layer (entity, form, table, controller), to prove the approach before the other proposals.

## What Changes

- New `initEnumVar()` on IPF entities: declares a persistent field with a fixed map of value => label, a default, and optionally required, caption and description. Integer and string values are supported.
- Reading the field for display (`getVar($key, 's')`, and therefore `toArray()`) returns the label; reading it for editing returns the stored value. The option map is available to module code.
- Saving an object whose enum field holds a value outside its options fails with a validation error, unless the field is empty and not required.
- The IPF form shows an enum field as a select with its options, without a `setControl()` call.
- The IPF table shows the label in a column, offers a filter on an enum field without a handler method, and can show an enum column as an inline select.
- A new controller method saves the inline selects of a table in one request: it checks the security token, matches values to objects by id, ignores unchanged and invalid values, and saves only the changed objects through the normal handler (events included).
- Stored values do not change: existing tables and data work as they are, so a module can switch an existing field to `initEnumVar()` without a migration.
- Existing behaviour stays as it is: `initVar()` with the old pipe-separated `options` string, `setControl()`, handler-method filters and custom column methods keep working. Nothing is removed. Not breaking.

## Capabilities

### New Capabilities
- `ipf-enum-fields`: declaring IPF fields with a fixed set of values, and their display, validation, form control, table filter and inline editing.

### Modified Capabilities
<!-- none: openspec/specs/ has no existing capabilities -->

## Impact

- **Code**: `htdocs/libraries/Icms/Ipf/Entity.php` (declaration, display, validation, default form control), `Ipf/View/Table.php` and `Ipf/View/Column.php` (filter without method, inline select), `Ipf/Controller.php` (inline save), the IPF table template `modules/system/templates/system_persistabletable_display.html`.
- **Language**: new strings in `modules/system/language/*/common.php` (invalid value, inline save result) for all bundled languages.
- **Tests**: unit tests in `htdocs/tests/Unit/Ipf`.
- **Modules**: opt-in. The content module (content 2.0.0, separate repository) replaces its status and visibility constants, arrays, controls, filters and `changedField` branch with two `initEnumVar()` calls and one controller call; imblogging and simplecart can do the same.
- **Compatibility**: PHP 7.4 compatible. No database changes. Requires ImpressCMS 2.1; not backported to `2.0.x`.
