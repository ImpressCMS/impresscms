## Purpose

Defines upload contexts: named upload purposes within a module (for example `news/attachments`) that carry their own mime type permissions. They can be declared by modules or created by webmasters.

## ADDED Requirements

### Requirement: Context identity
A context SHALL be identified by a module and a name. The name SHALL match `^[a-z0-9_]{1,40}$` and SHALL be unique within its module. Each context SHALL have a translatable title and a source: either declared by the module or created by a webmaster.

#### Scenario: Invalid name
- **WHEN** a module declares or a webmaster creates a context named `Attachments-2024`
- **THEN** that context is refused with an error that names the invalid name

### Requirement: Default context
Every installed module SHALL have a context named `default`. Uploads that do not name a context, or that name a context the module does not have, SHALL use it.

#### Scenario: Upload without context
- **WHEN** module code uploads without naming a context
- **THEN** the permissions of that module's `default` context apply

#### Scenario: Upload with an unknown context
- **WHEN** module code uploads with context `gallery` and the module has no such context
- **THEN** the permissions of that module's `default` context apply, and a debug notice names the unknown context

### Requirement: Module-declared contexts
A module SHALL be able to declare contexts in its module definition. Each declaration has a name, a title, default mime types given as registry extensions, and default groups.

#### Scenario: Install with declared contexts
- **WHEN** a module that declares context `attachments` with default types `pdf, zip` and default groups webmasters and registered users is installed
- **THEN** the context exists, and those two groups hold upload permission for `pdf` and `zip` in it

#### Scenario: Default extension missing from the registry
- **WHEN** a declared default type has no registry entry
- **THEN** installation continues, that type is skipped, and the install log reports it

### Requirement: Default context of a module without declarations
When a module that declares no `default` context is installed, its `default` context SHALL get a copy of the permissions of the system module's `default` context.

#### Scenario: Legacy module install
- **WHEN** a module without context declarations is installed
- **THEN** its `default` context has the same group and mime type permissions as the system module's `default` context at that moment

### Requirement: Synchronising on module update
On a module update, contexts that are newly declared SHALL be created with their defaults. Contexts that already exist SHALL keep their permissions unchanged, and their defaults SHALL NOT be reapplied. Contexts the module declared before but no longer declares SHALL be kept with their permissions and marked orphaned. An orphaned context that is declared again SHALL lose its orphaned mark and keep its permissions.

#### Scenario: Context removed from the declaration
- **WHEN** a module update no longer declares context `attachments`
- **THEN** the context and its permissions remain, and it is shown as orphaned

#### Scenario: Existing context is not reset
- **WHEN** a webmaster has changed the permissions of a declared context and the module is updated
- **THEN** the permissions are unchanged after the update

### Requirement: Webmaster-created contexts
A webmaster SHALL be able to create additional contexts for any installed module, with a name and a title, and to edit and delete them. A webmaster-created context SHALL never be marked orphaned by a module update. It SHALL take effect only when code uploads with its name. The system SHALL make it discoverable to modules through the context listing API.

#### Scenario: Create a context
- **WHEN** a webmaster creates context `press_kit` for module `news`
- **THEN** it appears in the permission matrix for `news` without any permissions, and the context listing for `news` includes it

#### Scenario: Name already declared by the module
- **WHEN** a webmaster creates a context with a name that the module already declares
- **THEN** the creation is refused

### Requirement: Deleting contexts
Webmaster-created contexts and orphaned contexts SHALL be deletable by a webmaster. Deleting a context SHALL delete all of its permissions. Module-declared contexts that are not orphaned and `default` contexts SHALL NOT be deletable.

#### Scenario: Delete a declared context
- **WHEN** a webmaster tries to delete a context that the module currently declares
- **THEN** the deletion is refused

### Requirement: Module uninstall
When a module is uninstalled, all of its contexts and their permissions SHALL be deleted.

#### Scenario: Uninstall
- **WHEN** module `news` is uninstalled
- **THEN** no context and no upload permission for `news` remain
