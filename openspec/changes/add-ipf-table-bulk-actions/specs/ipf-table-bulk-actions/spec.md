## Purpose

Lets administrators select several rows in an IPF admin table and apply one action to all of them, using actions that the module developer declares per table.

## ADDED Requirements

### Requirement: Bulk actions are declared per table
Multi-select SHALL be off by default and SHALL be available only on admin tables for which the developer declares at least one bulk action. An invalid declaration SHALL be rejected with an error that names the action.

#### Scenario: Table without bulk actions
- **WHEN** a table declares no bulk actions
- **THEN** it shows no checkboxes and no "With selected" list

#### Scenario: Table with bulk actions
- **WHEN** a table declares the actions "delete" and "set online"
- **THEN** every row has a checkbox, the header has a "select all" checkbox, and the "With selected" list offers exactly those two actions with their labels

#### Scenario: Invalid declaration
- **WHEN** a developer declares an action that sets a field the object does not have
- **THEN** an error naming that action is raised when the table is defined

#### Scenario: Unsupported tables
- **WHEN** bulk actions are declared on a user-side table, a tree table or a table whose objects have a composite key
- **THEN** an error is raised that states bulk actions are not supported there

### Requirement: Row selection
The "select all" checkbox SHALL select or clear only the rows of its own table on the current page.

#### Scenario: Two tables on one page
- **WHEN** an administrator uses "select all" in one of two tables on the same page
- **THEN** only the rows of that table change

#### Scenario: Nothing selected
- **WHEN** an administrator submits an action without selecting a row and without choosing all matching rows
- **THEN** nothing is changed and a message says that nothing was selected

#### Scenario: No action chosen
- **WHEN** an administrator submits a selection without choosing an action
- **THEN** nothing is changed and a message says that no action was chosen

### Requirement: Reach per action
An action SHALL apply to the rows selected on the page. It SHALL apply to all rows matching the current filter and quick search only when the developer allows that for the action and the administrator chooses it.

#### Scenario: Page selection
- **WHEN** an administrator selects 3 of 40 rows and applies an action
- **THEN** the action is applied to those 3 objects only

#### Scenario: All matching rows
- **WHEN** an action allows all matching rows, the active filter and quick search match 120 objects over several pages, and the administrator chooses all matching rows
- **THEN** the action is applied to those 120 objects and to no others

#### Scenario: Action that does not allow all matching rows
- **WHEN** a request asks for all matching rows for an action that does not allow it
- **THEN** nothing is changed and an error is shown

#### Scenario: Objects outside the table
- **WHEN** a request contains the id of an object that the table's own fixed criteria exclude
- **THEN** that object is not changed

### Requirement: Confirmation
An action SHALL ask for confirmation when the developer declares it so. Delete, and any action applied to all matching rows, SHALL always ask for confirmation. The confirmation SHALL state the action and the number of objects.

#### Scenario: Confirm a delete
- **WHEN** an administrator applies delete to 5 selected rows
- **THEN** a confirmation page names the action, the number 5 and the selected objects, and nothing is deleted yet

#### Scenario: Cancel
- **WHEN** the administrator cancels the confirmation
- **THEN** nothing is changed and the list is shown again

#### Scenario: Data changes after the confirmation page
- **WHEN** new objects start matching the filter between the confirmation page and the confirmation
- **THEN** only the objects counted on the confirmation page are processed

#### Scenario: Action without confirmation
- **WHEN** an action is declared without confirmation and is applied to selected rows with a valid security token
- **THEN** it is executed immediately

### Requirement: Protected execution
Bulk actions SHALL be executed only for an administrator of the module that owns the objects, only for actions declared on the table, and only with a valid security token. An administrator of the module SHALL be able to apply every declared action to every row of the table; the component applies no rights per object.

#### Scenario: Not an administrator
- **WHEN** someone without admin rights for the module submits a bulk action
- **THEN** access is denied and nothing is changed

#### Scenario: Undeclared action
- **WHEN** a request names an action that the table does not declare
- **THEN** nothing is changed and an error is shown

#### Scenario: Missing token on the list
- **WHEN** an action without confirmation is submitted without a valid security token
- **THEN** it is not executed, and the confirmation page is shown instead

#### Scenario: Missing token on the confirmation
- **WHEN** a confirmation is submitted without a valid security token
- **THEN** nothing is changed and an error is shown

### Requirement: Execution per object
Built-in actions SHALL process each object separately, so the same events and clean-up run as for a single delete or save. A failure of one object SHALL NOT stop the others.

#### Scenario: Events run
- **WHEN** 4 objects are deleted in bulk
- **THEN** the before-delete and after-delete events run for each of the 4 objects

#### Scenario: Set a field
- **WHEN** the "set online" action is applied to 4 objects
- **THEN** the field has the declared value on all 4, their other fields are unchanged, and the save events run for each object that changed

#### Scenario: One object fails
- **WHEN** 1 of 10 objects refuses to be deleted
- **THEN** the other 9 are deleted

#### Scenario: Object no longer exists
- **WHEN** a selected object was deleted by someone else in the meantime
- **THEN** it is reported as failed and the others are processed

### Requirement: Result report
After execution the administrator SHALL return to the list, with a message that states how many objects were processed and how many failed, including the reason for each reported failure. The filter, quick search, sorting and page size SHALL be kept.

#### Scenario: Everything succeeds
- **WHEN** 8 objects are processed without errors
- **THEN** the message states that 8 objects were processed

#### Scenario: Partial failure
- **WHEN** 8 objects are processed and 2 fail
- **THEN** the message states 8 processed and 2 failed, with the reasons

### Requirement: Large selections
A bulk action SHALL be processed in batches, so the number of objects is not limited by the maximum duration of one request. An interrupted action SHALL NOT process the same object twice when it is continued.

#### Scenario: More than one batch
- **WHEN** an action applies to more objects than fit in one batch
- **THEN** progress is shown, the following batches run one after another, and one combined result is reported at the end

#### Scenario: JavaScript is off
- **WHEN** the browser does not run JavaScript
- **THEN** the administrator can start each following batch with a button

#### Scenario: Submitting a finished action again
- **WHEN** a confirmation that was already executed is submitted again
- **THEN** nothing is executed and a message says the action is no longer available

### Requirement: Module-specific actions
A module SHALL be able to declare its own action, either executed per object with success or a failure reason as result, or handled by a page of the module that receives the validated selection.

#### Scenario: Own action per object
- **WHEN** a module's own action returns a reason for one object
- **THEN** that object is counted as failed and the reason is shown in the result

#### Scenario: Own page
- **WHEN** an administrator applies "mail selected" to 3 users
- **THEN** the mail form of the module opens for those 3 users

### Requirement: Backward compatibility
Modules that use the existing "with selected" declaration and handle the request themselves SHALL keep working unchanged. Themes with their own copy of the table template SHALL still offer bulk actions on selected rows.

#### Scenario: Existing module
- **WHEN** a module declares its actions the old way
- **THEN** the same operation, action name and list of ids are submitted to the module as before, and the component executes nothing itself

#### Scenario: Older template copy
- **WHEN** a theme's template copy lacks the security token and the "all matching rows" option
- **THEN** actions on selected rows work through the confirmation page, and all matching rows is not offered

### Requirement: Users page uses the shared mechanism
The Users page SHALL offer its bulk delete and "mail selected" through this mechanism. Members of the Administrators group SHALL NOT be deleted in bulk.

#### Scenario: Selection with an administrator account
- **WHEN** 3 users are deleted in bulk and one of them is a member of the Administrators group
- **THEN** the other 2 are deleted, and the result states that the administrator account cannot be deleted
