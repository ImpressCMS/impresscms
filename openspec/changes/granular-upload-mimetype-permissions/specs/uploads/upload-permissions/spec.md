## Purpose

Defines who may upload which mime types where: permissions per module, per context, per group and per registry entry, how they combine with type lists that code supplies, how webmasters manage them, and how modules can query them.

## ADDED Requirements

### Requirement: Permission granularity
An upload permission SHALL grant one group the right to upload files of one registry entry in one context of one module. A user SHALL hold a permission if any of their groups holds it. Anonymous visitors SHALL be evaluated as the anonymous group.

#### Scenario: Different rights per module
- **WHEN** registered users hold `pdf` in `news/attachments` but not in `forum/attachments`
- **THEN** a registered user can upload a PDF in news attachments, and is refused in forum attachments

#### Scenario: Anonymous visitor
- **WHEN** the anonymous group holds no permission in a context
- **THEN** an anonymous upload in that context is refused

### Requirement: No webmaster bypass
Members of the webmasters group SHALL be subject to the same permissions as any other group.

#### Scenario: Webmaster without permission
- **WHEN** the webmasters group does not hold `exe` in `system/images`
- **THEN** a webmaster uploading an `.exe` there is refused

### Requirement: Intersection with code-supplied types
When the uploading code supplies a list of allowed mime types, an upload SHALL be allowed only if the user holds permission for the file's registry entry **and** at least one accepted type of that entry is in the code-supplied list. When no list is supplied, the permissions alone SHALL decide.

#### Scenario: Permitted but not supported by the code
- **WHEN** a user holds `pdf` in `system/avatars`, and the avatar code supplies only image types
- **THEN** a PDF avatar upload is refused

#### Scenario: Supported by the code but not permitted
- **WHEN** the avatar code allows `image/png`, and none of the user's groups holds `png` in `system/avatars`
- **THEN** a PNG avatar upload is refused

### Requirement: Permission matrix in the admin
The mimetype administration SHALL offer, per module and per context, a matrix with registry entries grouped by category as rows and groups as columns. Saving the matrix SHALL replace all permissions of that module and context. Orphaned contexts SHALL be visibly marked. The matrix SHALL also allow granting or revoking a whole category for a group at once.

#### Scenario: Save matrix
- **WHEN** a webmaster unticks `zip` for registered users in `news/attachments` and saves
- **THEN** registered users can no longer upload ZIP files there, and other contexts are unaffected

### Requirement: Query API for modules
The system SHALL provide modules with the following, for a given module and context:
- the allowed registry entries and their accepted types for given groups (by default, the current user's groups);
- a yes/no check for one extension or mime type;
- a value usable as an HTML file input `accept` attribute;
- the list of contexts of a module, including webmaster-created and orphaned ones, with their titles.

The results SHALL apply the same context fallback as uploads do.

#### Scenario: Accept attribute
- **WHEN** a module asks for the accept value for `news/attachments` and the current user may upload `pdf` and `zip` there
- **THEN** it receives a value that contains `.pdf` and `.zip` and no other extensions

#### Scenario: Unknown context in a query
- **WHEN** a module queries context `gallery`, which does not exist
- **THEN** the result is that of the module's `default` context
