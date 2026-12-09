## Purpose

Lets a module declare in its `composer.json` which ImpressCMS and PHP versions it needs, and keeps a module from being installed or updated on a system that does not meet them.

## ADDED Requirements

### Requirement: Declaring requirements
A module SHALL be able to declare its requirements in a `composer.json` file in the root of its folder. The system SHALL treat the file as module metadata only when its `type` is `impresscms-module`. The system SHALL evaluate these entries of its `require` section: `impresscms/impresscms` (a version constraint on the ImpressCMS core) and `php` (a version constraint on PHP). Constraints SHALL use Composer's version constraint syntax. The system SHALL ignore other entries in `require`. Reading the file SHALL NOT execute any code from the module folder. A module without such a file, or whose `require` section has none of the evaluated entries, SHALL have no requirements.

#### Scenario: Core requirement met
- **WHEN** a module requires `"impresscms/impresscms": "^2.1"` and the core version is 2.1.0
- **THEN** the module's requirements are met

#### Scenario: Pre-release core meets a caret constraint
- **WHEN** a module requires `"impresscms/impresscms": "^2.1"` and the core version is 2.1.0-beta
- **THEN** the module's requirements are met

#### Scenario: Core requirement not met
- **WHEN** a module requires `"impresscms/impresscms": "^2.1"` and the core version is 2.0.5
- **THEN** the requirements are not met, and the unmet requirement names the constraint and the current core version

#### Scenario: Core too new
- **WHEN** a module requires `"impresscms/impresscms": ">=2.0 <3.0"` and the core version is 3.0.0
- **THEN** the requirements are not met

#### Scenario: PHP requirement not met
- **WHEN** a module requires `"php": ">=8.1"` and PHP 7.4 runs the site
- **THEN** the requirements are not met, and the unmet requirement names the constraint and the current PHP version

#### Scenario: Several requirements not met
- **WHEN** both the `impresscms/impresscms` and the `php` requirement of a module are not met
- **THEN** both are reported

#### Scenario: Module without composer.json
- **WHEN** a module folder has no `composer.json`
- **THEN** the module's requirements are met

#### Scenario: composer.json of another type
- **WHEN** a module folder has a `composer.json` whose `type` is not `impresscms-module`
- **THEN** the module's requirements are met and the file is not evaluated

#### Scenario: Other entries in require
- **WHEN** a module requires `"impresscms/impresscms": "^2.1"` and `"ext-intl": "*"`, and the core version is 2.1.0
- **THEN** the requirements are met and the `ext-intl` entry has no effect

### Requirement: Core version
The core SHALL expose its own version as a semantic version (for example `2.1.0-beta` for ImpressCMS 2.1.0 Beta, `2.1.0` for the final release) and SHALL evaluate `impresscms/impresscms` constraints against it.

#### Scenario: Beta release
- **WHEN** the running core is ImpressCMS 2.1.0 Beta
- **THEN** its semantic version is `2.1.0-beta`

### Requirement: Invalid declarations
The system SHALL treat a declaration it cannot interpret as an unmet requirement: a `composer.json` in the module folder that is not valid JSON, a `require` value that is not an object, or an `impresscms/impresscms` or `php` constraint that is not a valid version constraint. The reported reason SHALL say that the declaration is invalid and name the entry.

#### Scenario: Invalid constraint
- **WHEN** a module of type `impresscms-module` requires `"impresscms/impresscms": "two point one"`
- **THEN** the requirements are not met and the reason says the `impresscms/impresscms` constraint is invalid

#### Scenario: Broken composer.json
- **WHEN** a module folder has a `composer.json` that is not valid JSON
- **THEN** the requirements are not met and the reason says the `composer.json` cannot be read

### Requirement: Installation is refused when requirements are not met
The system SHALL refuse to install a module whose requirements are not met, before it creates tables, writes the module record, templates, blocks, configuration, permissions or tasks, and before it runs the module's install hook. This SHALL hold in System Admin and in the installation wizard. The administrator SHALL see the module's name and each unmet requirement.

#### Scenario: Install on a core that is too old
- **WHEN** an administrator confirms the installation of a module that requires `"impresscms/impresscms": "^2.1"` on ImpressCMS 2.0.5
- **THEN** the installation is refused with the unmet requirement
- **AND** no table, module record, template, block, configuration item, permission or task of the module exists afterwards

#### Scenario: Install confirmation screen
- **WHEN** an administrator chooses to install a module whose requirements are not met
- **THEN** the confirmation screen lists the unmet requirements and offers no button to confirm the installation

#### Scenario: Installation wizard
- **WHEN** the installation wizard installs a set of modules and one of them has unmet requirements
- **THEN** that module is not installed, its unmet requirements are shown, and the other modules are installed

#### Scenario: Requirements met
- **WHEN** an administrator installs a module whose requirements are met
- **THEN** the module is installed as before

### Requirement: Update is refused when requirements are not met
The system SHALL refuse to update an installed module when the module files on disk declare requirements that are not met, before it changes the module record, the module's tables, templates, blocks or configuration, and before it runs the module's update hook. The installed module SHALL keep its recorded version and keep working.

#### Scenario: Update to a version that needs a newer core
- **WHEN** content 1.4.0 is installed, the files of content 2.0.0 requiring `"impresscms/impresscms": "^2.1"` are uploaded on a core older than 2.1, and the administrator confirms the update
- **THEN** the update is refused with the unmet requirement
- **AND** the module record still shows version 1.4.0 and the module's tables are unchanged

#### Scenario: Update confirmation screen
- **WHEN** an administrator chooses to update a module whose files declare unmet requirements
- **THEN** the confirmation screen lists the unmet requirements and offers no button to confirm the update

### Requirement: Module list shows unmet requirements
The module list in System Admin SHALL mark a module that is not installed and whose requirements are not met as not installable, with its unmet requirements, and SHALL NOT offer an install action for it. For an installed module whose files on disk declare unmet requirements, the list SHALL show those requirements and SHALL NOT offer an update action.

#### Scenario: Not installable module in the list
- **WHEN** the module list shows a not-installed module that requires a newer core
- **THEN** the module is shown as not installable with the constraint, and no install action is offered

#### Scenario: Installed module that cannot be updated
- **WHEN** the module list shows an installed module whose files on disk require a newer core
- **THEN** the unmet requirement is shown and no update action is offered for that module
