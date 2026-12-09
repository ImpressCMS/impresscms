## Purpose

Lets themes in `htdocs/themes/` declare their version and metadata, lets the system record which theme version is installed, and lets administrators detect and run theme updates.

## ADDED Requirements

### Requirement: Theme discovery
The system SHALL treat a folder in `htdocs/themes/` that contains at least one of `theme.html`, `theme.html.tpl`, `theme_admin.html` or `theme_admin.html.tpl` as a theme for versioning. Folders elsewhere, including `htdocs/modules/system/themes/`, SHALL NOT be versioned.

#### Scenario: Theme with a .tpl template
- **WHEN** a folder in `htdocs/themes/` contains only `theme.html.tpl`
- **THEN** the folder is recognised as a theme and appears in the themes overview

#### Scenario: Admin-only theme
- **WHEN** a folder in `htdocs/themes/` contains only `theme_admin.html` or `theme_admin.html.tpl`
- **THEN** the folder is recognised as a theme

#### Scenario: Folder without template
- **WHEN** a folder in `htdocs/themes/` contains none of the four template files
- **THEN** the folder is not recognised as a theme and gets no record

#### Scenario: System module admin theme
- **WHEN** a theme folder exists in `htdocs/modules/system/themes/`
- **THEN** it is not listed in the themes overview and gets no record

### Requirement: Theme metadata file
A theme SHALL be able to declare its metadata in a `composer.json` file in the root of its folder. The system SHALL recognise the file as theme metadata only when its `type` is `impresscms-theme`. The system SHALL read the following fields: `version` (the theme version), `description`, `authors`, `license`, `name` (the Composer package name), and from `extra.impresscms`: `name` (the display name) and `screenshot` (a path relative to the theme folder). Reading the metadata SHALL NOT execute any code from the theme folder.

#### Scenario: Theme with valid metadata
- **WHEN** a theme folder contains a `composer.json` with `"type": "impresscms-theme"` and `"version": "1.2.0"`
- **THEN** the system reports version `1.2.0` for that theme, together with the other declared fields

#### Scenario: Theme without metadata file
- **WHEN** a theme folder contains a theme template but no `composer.json`
- **THEN** the theme remains selectable and usable as before
- **AND** the system reports it as having no version information

#### Scenario: composer.json of another type
- **WHEN** a theme folder contains a `composer.json` whose `type` is not `impresscms-theme`
- **THEN** the system treats the theme as having no version information

#### Scenario: Invalid metadata file
- **WHEN** a theme's `composer.json` is not valid JSON, or its `version` is not a valid version string
- **THEN** the theme remains usable
- **AND** the admin area shows that the theme's metadata is invalid, with the reason

### Requirement: Recording the installed theme version
The system SHALL keep a record per theme folder of the installed version and the time of the last install or update. A theme found on disk that has no record SHALL be registered automatically at the version it declares, without running its update script. When a theme folder is removed from disk, its record SHALL be kept until an administrator removes it.

#### Scenario: New theme folder is registered
- **WHEN** an administrator opens the themes overview and a theme folder with metadata version `1.0.0` has no record yet
- **THEN** the system records version `1.0.0` for that theme, with the current time

#### Scenario: Themes present at upgrade time
- **WHEN** a site is upgraded to the release that introduces theme versioning
- **THEN** every theme present on disk is registered at its declared version, or with no version when it has no metadata

#### Scenario: Theme folder removed
- **WHEN** a recorded theme's folder no longer exists
- **THEN** the themes overview lists the theme as missing and offers to remove its record

### Requirement: Detecting a pending theme update
The system SHALL compare the version declared on disk with the recorded version using semantic version comparison. When the declared version is higher, the theme SHALL be reported as needing an update. When the declared version is lower than the recorded version, the system SHALL report a downgrade and SHALL NOT offer an update. When a theme without a recorded version now declares one, the theme SHALL be reported as needing an update.

#### Scenario: Newer files uploaded
- **WHEN** the recorded version of a theme is `1.0.0` and the theme's `composer.json` now declares `1.1.0`
- **THEN** the themes overview marks the theme as "update available" and offers an update action

#### Scenario: Same version
- **WHEN** the declared and recorded versions are equal
- **THEN** the theme is marked as up to date and no update action is offered

#### Scenario: Older files uploaded
- **WHEN** the recorded version is `2.0.0` and the declared version is `1.5.0`
- **THEN** the theme is marked as downgraded and no update action is offered

### Requirement: Running a theme update
An administrator SHALL be able to run the update of a theme that needs one from the admin area. If the theme provides an update script, the system SHALL run it with the previously recorded version. After a successful update the system SHALL record the declared version and the current time, and SHALL clear the compiled templates and caches. If the update script reports failure or throws an error, the system SHALL keep the previous record and SHALL show the error. The update action SHALL require an administrator of the system module and a valid security token.

#### Scenario: Update without update script
- **WHEN** an administrator runs the update of a theme that has no update script
- **THEN** the system records the declared version and reports success

#### Scenario: Update with update script
- **WHEN** an administrator runs the update of a theme whose update script succeeds
- **THEN** the script receives the previously recorded version
- **AND** the system records the new version and reports the script's messages

#### Scenario: Failing update script
- **WHEN** the theme's update script reports failure
- **THEN** the recorded version stays unchanged
- **AND** the admin area shows the failure and still offers the update action

#### Scenario: Request without valid token
- **WHEN** an update request arrives without a valid security token
- **THEN** no update script runs and no record changes

### Requirement: Checking for newer published releases
For a theme whose metadata declares a Composer package `name`, the system SHALL look up the latest stable release of that package on Packagist and show it in the themes overview when it is higher than the version on disk. The lookup result SHALL be cached for at least 24 hours per package. A failing or slow lookup SHALL NOT break or noticeably delay the admin page, and SHALL NOT be shown as an error to the administrator. No lookup SHALL be made for themes without a package name.

#### Scenario: Newer release published
- **WHEN** a theme declares package `vendor/fancy-theme` with version `1.0.0` and Packagist lists stable release `1.2.0`
- **THEN** the themes overview shows that version `1.2.0` is available

#### Scenario: Lookup fails
- **WHEN** Packagist cannot be reached
- **THEN** the themes overview loads normally without a "newer release" indication

#### Scenario: Cached result
- **WHEN** the themes overview is opened twice within 24 hours
- **THEN** Packagist is queried at most once for each package

### Requirement: Themes overview in the admin area
The system admin area SHALL provide a themes overview listing, for every theme folder found and every recorded theme: display name, folder name, declared version, recorded version, last update time, status (up to date, update available, downgraded, no version information, invalid metadata, missing), any newer published release, and whether the theme is the default or an allowed theme. The overview SHALL be accessible only to administrators of the system module.

#### Scenario: Administrator opens the overview
- **WHEN** a system administrator opens the themes overview
- **THEN** every theme is listed with the fields above

#### Scenario: Non-administrator
- **WHEN** a user without system admin rights requests the themes overview
- **THEN** access is denied
