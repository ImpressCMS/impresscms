## Why

The IPF table can already show row checkboxes and a "With selected" list, but nothing handles the submitted selection. Every module has to write its own token check, confirmation, loop and result message, so the feature is hardly used. With one shared implementation, a developer can offer safe bulk actions by declaring them.

## What Changes

- Developers can turn on multi-select per table and declare the bulk actions it offers. It is off by default.
- Each action declares its label, whether it asks for confirmation, and its reach: only the rows selected on the page, or also all rows matching the current filter and quick search.
- Two actions are built in: delete, and set a field to a value (for example online or offline). Modules can add their own actions, either run per object or handled by a page of the module.
- The IPF controller handles the request: administrator check, security token, declared actions only, confirmation, execution per object, and a result message with the number of processed and failed objects.
- Large selections are processed in batches.
- The "select all" checkbox works per table, so two tables on one page no longer interfere.
- The submit button of the "With selected" list no longer uses an undefined template variable as its name.
- The Users page is the first consumer: its bulk delete and "mail selected" move to the new mechanism, with unchanged behaviour.
- `addWithSelectedActions()` keeps working for existing modules. Nothing is breaking.

Not included: rights per object (an administrator of the module can apply every declared action to every row), a site preference to configure bulk actions, the user side, and tree tables (`View\Tree`).

## Capabilities

### New Capabilities
- `ipf-table-bulk-actions`: selecting rows in an IPF admin table and applying developer-declared actions to them, including confirmation, reach, batching and result reporting.

### Modified Capabilities

None. The Users page keeps the behaviour described in `admin-user-management` (change `simplify-user-management`).

## Impact

- **Code**: `htdocs/libraries/Icms/Ipf/View/Table.php`, `Controller.php` and `Handler.php`, a new class for the bulk action definition and job, `modules/system/templates/system_persistabletable_display.html`, common language constants, and `modules/system/admin/users/`.
- **API**: new public methods only. `addWithSelectedActions()`, the `with_selected_actions` operation and the existing field names stay.
- **Themes**: themes with their own copy of the table template keep working, but show the "all matching rows" option only after they update their copy.
- **Database**: no changes.
- **Dependency**: builds on `simplify-user-management` (ImpressCMS/impresscms#1841), which must be merged first. Target is `main` (2.1).
