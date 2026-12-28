## Purpose

Defines how an uploaded file is validated before it is stored: resolving its type, checking its content against its extension, applying context permissions and code limits, and what happens when content detection is unavailable.

## ADDED Requirements

### Requirement: Upload target
Every upload SHALL be evaluated for a module and a context. When the code does not name the module, the current module SHALL be used. When there is no current module, the system module SHALL be used. When the code does not name a context, `default` SHALL be used.

#### Scenario: Upload outside a module page
- **WHEN** a user changes their avatar on the user account page, and the code names `system/avatars`
- **THEN** the permissions of `system/avatars` apply

### Requirement: Validation order and outcomes
An upload SHALL be accepted only when all of these checks pass:
1. The file name, after sanitising multiple extensions, has an extension with a registry entry.
2. The file's content type matches the entry (see the next requirement).
3. The entry's accepted types are not in the denied list.
4. The intersection rule of `uploads/upload-permissions` allows it.
5. The existing size, width, height and image-integrity checks pass.

Each refusal SHALL produce a distinct, translatable error message: unknown type, content mismatch, denied type, not permitted in this context, not supported here, or the existing size and dimension errors.

#### Scenario: Not permitted
- **WHEN** an upload fails only the permission check
- **THEN** the error says that the type is not allowed in this context, and the file is not stored

### Requirement: Content check
When content detection is available, the system SHALL detect the mime type from the file content. The upload SHALL be refused when the detected type is not one of the accepted types of the registry entry for the file's extension.

#### Scenario: Renamed executable
- **WHEN** a Windows executable renamed to `photo.jpg` is uploaded
- **THEN** the upload is refused with a content mismatch error

#### Scenario: Valid file with an alias type
- **WHEN** a valid `.csv` file is detected as `text/plain`, and `text/plain` is an accepted type of the `csv` entry
- **THEN** the content check passes

### Requirement: Behaviour without content detection
A system preference SHALL let the webmaster choose what happens when content detection is unavailable on the server:
- **fallback** (default): validate on extension and the existing image check only.
- **reject**: refuse every upload with an error explaining that content detection is unavailable.

When content detection is unavailable, the admin control panel and the system information page SHALL show a warning, whatever the preference.

#### Scenario: Fallback mode
- **WHEN** content detection is unavailable and the preference is **fallback**
- **THEN** a valid `.pdf` that the user is permitted to upload is accepted, without a content check

#### Scenario: Reject mode
- **WHEN** content detection is unavailable and the preference is **reject**
- **THEN** every upload is refused with the "content detection unavailable" error

#### Scenario: Installer
- **WHEN** the installer checks requirements on a server without content detection
- **THEN** it shows a warning, not a blocking error

### Requirement: Existing protections remain
Sanitising dangerous multiple extensions (for example `.php.jpg`), the denied mime type list, and the check that an image file's real format matches its extension SHALL remain in force, whatever the permissions.

#### Scenario: Denied type despite permission
- **WHEN** a webmaster grants a registry entry whose accepted types include `application/x-httpd-php`
- **THEN** uploads of that entry are still refused as a denied type
