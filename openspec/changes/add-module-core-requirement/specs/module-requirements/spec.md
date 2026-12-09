## Purpose

Lets a module declare the minimum ImpressCMS build and PHP version it needs, and keeps a module from being installed or updated on a system that does not meet them.

## ADDED Requirements

### Requirement: Declaring requirements
A module SHALL be able to declare its requirements in its module definition (`icms_version.php`) under the key `requires`, an array with the optional entries `icms_build` (an integer, the minimum value of `ICMS_VERSION_BUILD`) and `php` (a version string, the minimum PHP version). The system SHALL ignore entries in `requires` that it does not know. A module without a `requires` key, or with an empty one, SHALL have no requirements.

#### Scenario: Core build requirement met
- **WHEN** a module declares `'requires' => ['icms_build' => 130]` and `ICMS_VERSION_BUILD` is 130
- **THEN** the module's requirements are met

#### Scenario: Core build requirement not met
- **WHEN** a module declares `'requires' => ['icms_build' => 130]` and `ICMS_VERSION_BUILD` is 122
- **THEN** the requirements are not met, and the unmet requirement names the needed build and the current build

#### Scenario: PHP requirement not met
- **WHEN** a module declares `'requires' => ['php' => '8.1']` and PHP 7.4 runs the site
- **THEN** the requirements are not met, and the unmet requirement names the needed and the current PHP version

#### Scenario: Several requirements not met
- **WHEN** both the `icms_build` and the `php` requirement of a module are not met
- **THEN** both are reported

#### Scenario: Module without requirements
- **WHEN** a module's definition has no `requires` key
- **THEN** the module's requirements are met

#### Scenario: Unknown entry
- **WHEN** a module declares `'requires' => ['icms_build' => 130, 'mysql' => '8.0']` and `ICMS_VERSION_BUILD` is 130
- **THEN** the requirements are met and the `mysql` entry has no effect

### Requirement: Invalid requirement values
The system SHALL treat a `requires` value it cannot interpret as an unmet requirement: a `requires` key that is not an array, an `icms_build` that is not a non-negative integer (or a string of digits), or a `php` value that is not a version string. The reported reason SHALL say that the declaration is invalid.

#### Scenario: Non-numeric build
- **WHEN** a module declares `'requires' => ['icms_build' => '2.1']`
- **THEN** the requirements are not met and the reason says the `icms_build` declaration is invalid

#### Scenario: requires is not an array
- **WHEN** a module declares `'requires' => '2.1'`
- **THEN** the requirements are not met and the reason says the declaration is invalid

### Requirement: Installation is refused when requirements are not met
The system SHALL refuse to install a module whose requirements are not met, before it creates tables, writes the module record, templates, blocks, configuration, permissions or tasks, and before it runs the module's install hook. This SHALL hold in System Admin and in the installation wizard. The administrator SHALL see the module's name and each unmet requirement.

#### Scenario: Install on a core that is too old
- **WHEN** an administrator confirms the installation of a module that requires build 130 on a system with build 122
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
- **WHEN** content 1.4.0 is installed on build 122, the files of content 2.0.0 with `'requires' => ['icms_build' => 130]` are uploaded, and the administrator confirms the update
- **THEN** the update is refused with the unmet requirement
- **AND** the module record still shows version 1.4.0 and the module's tables are unchanged

#### Scenario: Update confirmation screen
- **WHEN** an administrator chooses to update a module whose files declare unmet requirements
- **THEN** the confirmation screen lists the unmet requirements and offers no button to confirm the update

### Requirement: Module list shows unmet requirements
The module list in System Admin SHALL mark a module that is not installed and whose requirements are not met as not installable, with its unmet requirements, and SHALL NOT offer an install action for it. For an installed module whose files on disk declare unmet requirements, the list SHALL show those requirements and SHALL NOT offer an update action.

#### Scenario: Not installable module in the list
- **WHEN** the module list shows a not-installed module that requires build 130 on a system with build 122
- **THEN** the module is shown as not installable with the needed build, and no install action is offered

#### Scenario: Installed module that cannot be updated
- **WHEN** the module list shows an installed module whose files on disk require a newer core
- **THEN** the unmet requirement is shown and no update action is offered for that module
