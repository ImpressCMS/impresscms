## Purpose

Lets an IPF module declare a field with a fixed set of values (such as a status or a visibility) once, and get its label display, validation, form select, table filter and inline editing from IPF instead of writing them by hand.

## ADDED Requirements

### Requirement: Declaring an enum field
An IPF entity SHALL be able to declare a persistent field with a fixed set of options by calling `initEnumVar()` with the field name, an ordered map of stored value => label, and a default value. It SHALL optionally accept whether the field is required, a form caption and a form description. The stored values SHALL be integers or strings; all values of one field SHALL be of the same kind. A default that is not one of the options SHALL be rejected when the field is declared. The options of a declared field SHALL be available to module code in their declared order.

#### Scenario: New object gets the default
- **WHEN** an entity declares `content_status` with options `1 => "Published"`, `2 => "Pending review"`, `3 => "Draft"` and default `1`, and a new object is created
- **THEN** the object's `content_status` holds `1`

#### Scenario: Options available to module code
- **WHEN** module code asks an object for the options of `content_status`
- **THEN** it receives the map `1 => "Published"`, `2 => "Pending review"`, `3 => "Draft"` in that order

#### Scenario: String values
- **WHEN** an entity declares a field with options `"open" => "Open"`, `"closed" => "Closed"` and default `"open"`
- **THEN** the field stores and returns the string values

#### Scenario: Invalid default
- **WHEN** an entity declares an enum field whose default is not one of its options
- **THEN** the declaration fails with an error that names the field

### Requirement: Stored values are unchanged
An enum field SHALL store exactly the option's value in the database column, with the same column type that an integer or text field of the same values would use, so that an existing field can be declared as an enum field without changing its table or data.

#### Scenario: Existing integer field becomes an enum
- **WHEN** a module whose `content_status` column holds the integers 1 to 5 declares `content_status` with `initEnumVar()` and options 1 to 5
- **THEN** the existing rows load with their current values and no table change is made

### Requirement: Display and edit values
Reading an enum field in the display format (`getVar($key, 's')`, and the value returned by `toArray()`) SHALL return the label of the stored value as declared; labels come from module code and language files, which may already contain HTML entities, so they are not escaped again. Reading it in the edit or raw format (`'e'`, `'n'`) SHALL return the stored value. When the stored value is not one of the options, the display format SHALL return the stored value itself, escaped for HTML.

#### Scenario: Label for display
- **WHEN** an object's `content_status` holds `3` and its options map `3` to "Draft"
- **THEN** `getVar('content_status', 's')` returns "Draft" and `getVar('content_status', 'e')` returns `3`

#### Scenario: toArray uses the label
- **WHEN** `toArray()` is called on that object
- **THEN** the `content_status` entry is "Draft"

#### Scenario: Unknown stored value
- **WHEN** an object's `content_status` holds `9`, which is not an option
- **THEN** `getVar('content_status', 's')` returns "9"

### Requirement: Validation on save
Saving an object SHALL fail when an enum field holds a value that is not one of its options, with an error that names the field. An empty value SHALL be accepted when the field is not required and rejected when it is required.

#### Scenario: Invalid value
- **WHEN** module code sets `content_status` to `9` and saves the object
- **THEN** the save fails, nothing is written, and the object's errors name `content_status`

#### Scenario: Empty value on an optional field
- **WHEN** an enum field that is not required is empty and the object is saved
- **THEN** the save succeeds

#### Scenario: Value from a form post as string
- **WHEN** the integer enum field `content_status` receives the posted string "2"
- **THEN** it is accepted as the option `2`

### Requirement: Form control
The IPF form SHALL render an enum field as a single select listing its options in declared order, with the current value selected, unless the module has set another control for that field with `setControl()`.

#### Scenario: Default select
- **WHEN** the form of an object with the enum field `content_status` is rendered and no control is set for it
- **THEN** the field is a select with the options Published, Pending review and Draft, and the current value is selected

#### Scenario: Module overrides the control
- **WHEN** a module calls `setControl('content_status', 'radio')` before rendering the form
- **THEN** the field is rendered with the radio control the module chose

### Requirement: Table column and filter
An IPF table column for an enum field SHALL show the label of each object's value. A table SHALL accept a filter on an enum field without a handler method; the filter SHALL offer the field's options and limit the list to objects with the selected value. Filters with a handler method SHALL keep working as before.

#### Scenario: Column shows the label
- **WHEN** a table has a column `content_status` and an object holds `2`
- **THEN** the cell shows "Pending review"

#### Scenario: Filter without a method
- **WHEN** a module adds a filter on `content_status` without naming a handler method, and the administrator picks "Draft"
- **THEN** the filter lists the options of `content_status` and the table shows only objects whose `content_status` is `3`

### Requirement: Inline editing in the table
A module SHALL be able to mark an enum column of an IPF table as inline editable. For such a column the table SHALL render, for each listed object, a select with the field's options and the object's value selected, and SHALL show a single save button for the list. The posted form SHALL identify each value by the object's id and carry a security token.

#### Scenario: Editable column
- **WHEN** a table marks `content_status` and `content_visibility` as inline editable and lists 20 objects
- **THEN** each row shows two selects with the row's current values, and the list has one save button

### Requirement: Saving inline edits
The IPF controller SHALL provide one operation that saves the inline edits of a table. It SHALL reject the request without changing anything when the security token is missing or invalid. For each posted object id and inline editable field it SHALL load the object, ignore the value when it is unchanged or not one of the field's options, and otherwise set it. It SHALL save each changed object once through the handler, so that the handler's events run, and SHALL leave unchanged objects untouched. It SHALL report how many objects were saved and which values were rejected.

#### Scenario: Two objects changed
- **WHEN** the administrator changes the status of two of the 20 listed objects and saves
- **THEN** exactly those two objects are saved with their new status, and the result reports 2 saved objects

#### Scenario: Values are matched by id
- **WHEN** the posted values arrive in a different order than the objects were listed
- **THEN** each value is still applied to the object whose id it carries

#### Scenario: Missing token
- **WHEN** an inline save request arrives without a valid security token
- **THEN** no object is changed and the request is rejected with the usual token error

#### Scenario: Invalid posted value
- **WHEN** an inline save request sets `content_status` of an object to `9`
- **THEN** that object is not changed and the result names the rejected value

#### Scenario: Unknown id
- **WHEN** an inline save request contains an id for which no object exists
- **THEN** that entry is ignored and the other entries are saved

### Requirement: Existing behaviour is kept
Fields declared with `initVar()` or `quickInitVar()`, including the pipe-separated `options` string, controls set with `setControl()`, filters with a handler method and columns with a custom method SHALL behave as before.

#### Scenario: Module without enum fields
- **WHEN** a module that does not use `initEnumVar()` lists, filters, edits and saves its objects
- **THEN** the results are the same as before this change
