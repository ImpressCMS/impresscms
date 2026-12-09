## Purpose

Lets an IPF entity have its line-break conversion (`dobr`) set from the editor that was used to write its text, instead of computing it in module code or asking the author.

## ADDED Requirements

### Requirement: One editor decision
The core SHALL decide whether a WYSIWYG editor is used for a module in one place, `Icms\Form\Elements\Dhtmltextarea::usesWysiwyg($moduleId, $editor = null)`. It SHALL return true when both of these hold:
- The editor (the site's default editor when none is given) has an `icms_version.php` or, as a deprecated fallback, an `xoops_version.php` in its directory.
- One of the current user's groups has the `use_wysiwygeditor` right for the module. A visitor who is not logged in counts as the anonymous group.

Otherwise it SHALL return false. The `Dhtmltextarea` form element and `icms_need_do_br()` SHALL both use this decision.

#### Scenario: Editor with icms_version.php
- **WHEN** the default editor has only an `icms_version.php`, and the user's group has `use_wysiwygeditor` for module 5
- **THEN** `usesWysiwyg(5)` returns true, and `icms_need_do_br()` for that module returns false

#### Scenario: Editor with only xoops_version.php
- **WHEN** the default editor has only an `xoops_version.php` and the right is granted
- **THEN** `usesWysiwyg()` returns true and a deprecation is logged, as the form element does today

#### Scenario: No WYSIWYG right
- **WHEN** the default editor is a WYSIWYG editor and none of the user's groups has `use_wysiwygeditor` for the module
- **THEN** `usesWysiwyg()` returns false

#### Scenario: Visitor not logged in
- **WHEN** `icms_need_do_br('content')` is called for a visitor who is not logged in
- **THEN** it returns a result based on the anonymous group's rights, without an error

#### Scenario: Form element and helper agree
- **WHEN** a `Dhtmltextarea` for module 5 shows a WYSIWYG editor for the current user
- **THEN** `icms_need_do_br()` for module 5 returns false for that user

### Requirement: Automatic dobr for IPF entities
When an IPF entity calls `initCommonVar('dobr', $displayOnForm, 'auto')`:
- The `dobr` field SHALL NOT be shown on IPF forms, whatever `$displayOnForm` is.
- When an object of the entity is filled from a submitted form by the IPF controller, `dobr` SHALL be set to off when a WYSIWYG editor is used for the entity's module (by the handler's module id) and the current user, and to on otherwise.
- A new object SHALL have `dobr` on until it is saved from a form.

#### Scenario: Saved with a WYSIWYG editor
- **WHEN** an author whose group may use the WYSIWYG default editor saves a content page from its form, and content uses automatic dobr
- **THEN** the page's `dobr` is off

#### Scenario: Saved with the plain text area
- **WHEN** an author whose groups have no `use_wysiwygeditor` right for content saves a page from its form
- **THEN** the page's `dobr` is on

#### Scenario: Not on the form
- **WHEN** the form of an entity with automatic dobr is shown
- **THEN** it has no `dobr` field

#### Scenario: Posted value ignored
- **WHEN** a form submission for such an entity includes a `dobr` value
- **THEN** the value is ignored and `dobr` is set from the editor decision

### Requirement: Saves without a form keep dobr
For an entity with automatic dobr, saving an object without filling it from a submitted form SHALL NOT change `dobr`.

#### Scenario: Counter update
- **WHEN** a page view increments the counter of a page whose `dobr` is off
- **THEN** its `dobr` stays off, whatever editor the visitor could use

### Requirement: Other dobr defaults unchanged
An entity that calls `initCommonVar('dobr')` without `'auto'` SHALL behave as before this change: the field keeps its form visibility and its value is only changed by the form or by module code.

#### Scenario: Manual dobr field
- **WHEN** downloads calls `initCommonVar('dobr', TRUE, 1)` and an author unticks the field
- **THEN** the item is saved with `dobr` off, as before
