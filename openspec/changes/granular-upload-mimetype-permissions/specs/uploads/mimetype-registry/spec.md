## Purpose

Defines the mimetype registry: the single, admin-managed list that maps a file extension to the mime types accepted for it, grouped by category, and used by every upload to resolve a file's type.

## ADDED Requirements

### Requirement: Registry is the single source of truth for type resolution
The system SHALL resolve an uploaded file's type exclusively from the mimetype registry, by its extension, case-insensitively. The hardcoded extension map in the core library SHALL NOT be used for resolving uploads.

#### Scenario: Known extension
- **WHEN** a file named `Report.PDF` is uploaded and the registry has an entry for extension `pdf`
- **THEN** the file resolves to that registry entry

#### Scenario: Extension only in the registry
- **WHEN** a webmaster adds a registry entry for extension `webp` that the core library's hardcoded map does not know
- **THEN** a `.webp` upload resolves to that entry and is not rejected as unknown

#### Scenario: Unknown extension
- **WHEN** a file is uploaded whose extension has no registry entry
- **THEN** the upload is rejected with an "unknown file type" error

### Requirement: Registry entry contents
Each registry entry SHALL have a unique extension, a display name, a category, and one or more accepted mime types. The first accepted mime type SHALL be the canonical type of the entry. The other accepted types are aliases that content detection may produce for a valid file of that extension.

#### Scenario: Duplicate extension
- **WHEN** a webmaster saves an entry with an extension that another entry already uses
- **THEN** the save is refused with an error and the existing entry is unchanged

#### Scenario: Entry without accepted types
- **WHEN** a webmaster saves an entry without any accepted mime type
- **THEN** the save is refused with an error

### Requirement: Categories
Each entry SHALL belong to exactly one category: images, documents, archives, audio, video, text, or other. Categories SHALL be used to group entries in the admin UI.

#### Scenario: Category grouping
- **WHEN** a webmaster opens a permission matrix
- **THEN** mime types are shown grouped under their category

### Requirement: Default registry contents
A fresh installation SHALL contain registry entries that cover at least every type the core upload sites accept today. The accepted types SHALL include the aliases that content detection commonly reports, for example `application/zip` for Office Open XML and OpenDocument files, and `text/plain` for CSV.

#### Scenario: Office document with an older detection library
- **WHEN** a valid `.docx` file is detected as `application/zip`
- **THEN** that type is among the accepted types of the `docx` entry

### Requirement: Deleting an entry removes its permissions
When a registry entry is deleted, the system SHALL delete every upload permission that refers to it, in every module and context.

#### Scenario: Delete entry
- **WHEN** a webmaster deletes the `zip` entry
- **THEN** no upload permission refers to it anymore, and `.zip` uploads are rejected as unknown
