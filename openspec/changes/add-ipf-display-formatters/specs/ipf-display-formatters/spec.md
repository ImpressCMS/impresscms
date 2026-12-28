## Purpose

Lets an IPF entity define how a single field is displayed by adding one method, without overriding `getVar()` or listing field names.

## ADDED Requirements

### Requirement: Formatter lookup
When `getVar($key, $format)` is called on an IPF entity with format `s` or `show` (in any letter case) for a declared field, the entity SHALL call the method `format<Key>()` of the entity's class, if that method exists, and return its result. `<Key>` SHALL be the field name with each part between underscores capitalised and the underscores removed. When no such method exists, `getVar()` SHALL behave as before this change.

#### Scenario: Field with formatter
- **WHEN** an entity class defines `formatContentStatus($value)` returning the label for the stored status, and `getVar('content_status')` is called for a stored status of 2
- **THEN** the result is what `formatContentStatus(2)` returns

#### Scenario: Field without formatter
- **WHEN** `getVar('content_title', 's')` is called on an entity without a `formatContentTitle()` method
- **THEN** the result is the same as before this change

#### Scenario: Name conversion
- **WHEN** the field is `post_uid`
- **THEN** the formatter looked up is `formatPostUid()`

#### Scenario: Single-word field
- **WHEN** the field is `counter`
- **THEN** the formatter looked up is `formatCounter()`

### Requirement: Formatter input and output
The formatter SHALL receive the stored value of the field, as `getVar($key, 'n')` returns it, as its only argument. Its return value SHALL be returned by `getVar()` unchanged, without escaping or further formatting.

#### Scenario: Raw value passed
- **WHEN** a text field holds `<b>x</b>` and its formatter returns its argument unchanged
- **THEN** `getVar()` returns `<b>x</b>` without escaping

#### Scenario: Formatter builds a link
- **WHEN** the formatter of `content_pid` returns an HTML link to the parent page for a stored value of 7
- **THEN** `getVar('content_pid')` returns that link

### Requirement: Other formats are not formatted
`getVar()` with any format other than `s` or `show` SHALL NOT call a formatter.

#### Scenario: Edit format
- **WHEN** a formatter exists for `content_status` and `getVar('content_status', 'e')` is called
- **THEN** the formatter is not called and the stored value is returned as before this change

### Requirement: No recursion inside a formatter
While the formatter of a field is running for an object, `getVar()` of that same field with format `s` or `show` on that object SHALL return the default display value, without calling the formatter again. Formatters of other fields SHALL still apply.

#### Scenario: Formatter wraps the default display
- **WHEN** `formatContentTitle($value)` returns `'<em>' . $this->getVar('content_title') . '</em>'`
- **THEN** `getVar('content_title')` returns the default escaped title wrapped in `<em>`, and no infinite recursion occurs

#### Scenario: Formatter uses another formatted field
- **WHEN** `formatContentTitle()` includes `$this->getVar('content_status')` and a `formatContentStatus()` exists
- **THEN** the status part is the result of `formatContentStatus()`

### Requirement: Formatters used throughout IPF display
Every IPF output that obtains a field's display value through `getVar($key)` or `getVar($key, 's')` SHALL show the formatter's result. This SHALL include `toArray()`, table columns without a custom value method, and single views. A column with its own custom value method SHALL keep using that method.

#### Scenario: Templates
- **WHEN** a module assigns `$object->toArray()` to a template and a formatter exists for `content_status`
- **THEN** the template's `content_status` value is the formatter's result

#### Scenario: Admin table
- **WHEN** an IPF table shows a `content_status` column without a custom value method
- **THEN** each row shows the formatter's result

#### Scenario: Column with custom method
- **WHEN** a table column for `content_status` names the custom value method `getContent_statusControl`
- **THEN** the column shows that method's result, not the formatter's

### Requirement: Formatter wins over built-in display
A formatter SHALL take precedence over the built-in display of the field's data type, including enum labels and the owner's name.

#### Scenario: Enum field with formatter
- **WHEN** an enum field `content_status` has the label "Published" for 1 and the entity defines `formatContentStatus()` returning an icon
- **THEN** `getVar('content_status')` returns the icon

### Requirement: Existing getVar overrides keep working
An entity class that overrides `getVar()` SHALL keep its behaviour for the fields its override handles. Formatters SHALL apply when the override calls `parent::getVar()`.

#### Scenario: Override and formatter together
- **WHEN** an entity overrides `getVar()` to handle `post_uid` itself, defines `formatPostStatus()`, and otherwise calls `parent::getVar()`
- **THEN** `getVar('post_uid')` returns the override's result and `getVar('post_status')` returns the formatter's result
