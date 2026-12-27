## Purpose

Gives ImpressCMS one versioned, reviewable source of truth for how code is written today. It is readable by contributors, the wiki and AI tooling alike, it is segmented so that tools can load only what a task needs, and it stays out of distribution packages.

## ADDED Requirements

### Requirement: Guidelines location
The coding guidelines for a branch SHALL live in `docs/guidelines/` at the root of the core repository. Each topic SHALL be one Markdown file inside exactly one area folder: `docs/guidelines/<area>/<topic>.md`. Area names SHALL be kebab-case. There SHALL be no deeper folder levels and no topic files directly in `docs/guidelines/`. The file `docs/guidelines/README.md` SHALL describe the format and the process and SHALL NOT be treated as a topic. Topic names SHALL be unique across all areas. The guidelines on a branch SHALL describe the ImpressCMS version developed on that branch; there SHALL be no version folders.

#### Scenario: Discovering topics
- **WHEN** a reader or tool lists `docs/guidelines/*/*.md` on a branch
- **THEN** every file found is a guideline topic for that branch's version, and the name of its parent folder is its area

#### Scenario: Topic in the wrong place
- **WHEN** a topic file is placed at `docs/guidelines/forms.md` or at `docs/guidelines/ui/admin/forms.md`
- **THEN** the file is invalid

#### Scenario: Duplicate topic name
- **WHEN** `docs/guidelines/ui/forms.md` and `docs/guidelines/security/forms.md` both exist
- **THEN** both files are invalid

#### Scenario: Different branches
- **WHEN** the guidelines on `2.0.x` and on a later development branch differ
- **THEN** each branch's `docs/guidelines/` is authoritative for its own version, and neither refers to the other's files for its rules

### Requirement: Excluded from distribution packages
Guideline files SHALL NOT be part of any distribution or upgrade package built from the repository.

#### Scenario: Full package
- **WHEN** a release package is built with `bin/build-package`
- **THEN** the zip contains no file from `docs/guidelines/`

#### Scenario: Upgrade package
- **WHEN** an upgrade package is built with `bin/build-package --from=<ref>` across a range in which guideline files changed
- **THEN** the zip contains no file from `docs/guidelines/` and `DELETED-FILES.txt` lists none of them

### Requirement: Topic file format
Each topic file SHALL be named `<topic>.md`, where `<topic>` is kebab-case and equals the `topic` value in its frontmatter. Each file SHALL begin with YAML frontmatter containing:
- `topic` (required),
- `status` (required),
- `since` (required): the first ImpressCMS version the rule applies to,
- `summary` (required): one sentence of at most 160 characters that states the rule,
- `applies_to` (optional): a list of glob patterns relative to the ImpressCMS web root (the contents of `htdocs/`), naming the files the topic is relevant for,
- `decisions` (required or optional depending on the status): a list of links to the core-team decisions about the topic, newest first,
- `deprecates` (optional): a list of the legacy symbols that the topic replaces (functions, methods, classes, variables or constants, for example `icms::$xoopsDB` or `xoops_gethandler()`).

After the frontmatter, each file SHALL contain, in this order, the level-2 sections `Rule`, `Do / Don't` and `Why`. The `Rule` section SHALL state the rule for new code in at most three sentences. The `Do / Don't` section SHALL contain at least one preferred pattern marked `✓` and, unless the topic has nothing to avoid, at least one pattern to avoid marked `✗`. The content SHALL be written in English.

#### Scenario: Valid topic file
- **WHEN** `docs/guidelines/data/database-access.md` has the frontmatter `topic: database-access`, `status: decided`, `since: 2.0`, a `summary` of one sentence, `applies_to: ["**/*.php"]`, a `decisions` list with one link and `deprecates: ["icms::$xoopsDB"]`, followed by the sections `Rule`, `Do / Don't` and `Why` in that order
- **THEN** the file is a valid topic

#### Scenario: Name and topic differ
- **WHEN** the file `docs/guidelines/data/db.md` declares `topic: database-access`
- **THEN** the file is invalid

#### Scenario: Missing summary
- **WHEN** a topic file has no `summary`, or a `summary` longer than 160 characters
- **THEN** the file is invalid

#### Scenario: Missing section
- **WHEN** a topic file has no `Do / Don't` section
- **THEN** the file is invalid

#### Scenario: No applies_to
- **WHEN** a topic file has no `applies_to`
- **THEN** the file is valid, and the topic is relevant to all code

### Requirement: Status lifecycle
The `status` of a topic SHALL be one of `proposed`, `decided` or `legacy-allowed`:
- `proposed`: under discussion; not a rule.
- `decided`: agreed by the core team; applies to all new code.
- `legacy-allowed`: existing code may keep the pattern described, but new code must not add it.

A topic with status `decided` or `legacy-allowed` SHALL have a `decisions` field with at least one link to a core-team decision (an issue or a discussion). A topic with status `proposed` MAY have one. The links SHALL be listed newest first and SHALL be unique. The former single-value field `decision` SHALL NOT be used.

#### Scenario: Decided without decision link
- **WHEN** a topic has `status: decided` and no `decisions` field
- **THEN** the file is invalid

#### Scenario: Old decision field
- **WHEN** a topic has a `decision` field
- **THEN** the file is invalid, and the report says that `decision` was replaced by `decisions`

#### Scenario: Proposed topic
- **WHEN** a topic has `status: proposed`
- **THEN** it is valid without a `decision` field, and tools that pass rules to AI agents ignore it

### Requirement: Revising a decided topic
A decision SHALL remain open to revision, because best practices change as the PHP ecosystem evolves. A `decided` or `legacy-allowed` topic SHALL be revised in place: a revision that changes the rule, the `summary`, the `Do / Don't` patterns, `deprecates` or the status SHALL go through the same decision process as the first decision, and its pull request SHALL add the link to the new decision at the top of `decisions`. Earlier links SHALL stay in the list, so that the history of the rule can be read from the file. A revision that only corrects wording, examples or counts in `Why`, without changing what the rule asks, needs no new decision.

#### Scenario: Rule changed after a new PHP version
- **WHEN** the core team decides to change the rule of `php-features` after the minimum PHP version is raised
- **THEN** the pull request changes the topic in place and adds the new decision link at the top of `decisions`, above the earlier link

#### Scenario: Typo fix
- **WHEN** a pull request only fixes a typo in the `Why` section of a decided topic
- **THEN** `decisions` stays unchanged

### Requirement: Deprecations point to their topic
When a decided or legacy-allowed topic replaces a legacy API, the code and the guideline SHALL refer to each other, so that they evolve together:
- the topic SHALL list the legacy symbols in `deprecates`;
- the docblock of each listed symbol in the core SHALL carry a `@deprecated` tag that names the replacement and the topic, in the form `@deprecated <version> Use <replacement>. Guideline: <topic>`.

Runtime notices raised with `icms_core_Debug::setDeprecated()` inside such a symbol need no extra argument: tools find the topic through the docblock of the enclosing function, method or class. Adding the tags to `htdocs/` is done in later changes, topic by topic, when a topic is decided; this change only defines the convention.

#### Scenario: Agent reads deprecated code
- **WHEN** an AI agent or a tool reads `@deprecated 2.1 Use icms::$db. Guideline: database-access` on a method
- **THEN** it can load the topic `database-access` by name and show its `Rule` and `Do / Don't`

#### Scenario: Missing link
- **WHEN** a decided topic lists `xoops_gethandler()` in `deprecates`, and that function's docblock has no `@deprecated` tag naming the topic
- **THEN** a tool such as ImpressCMS Slingshot can report the mismatch, so that the code or the topic is corrected

### Requirement: Layered agent-facing content
The guidelines SHALL support loading in two layers, so that an AI agent needs only a small fixed amount of context and loads details only for the code it works on:
- the index layer: the `summary` of every topic, with the topic's area and file path, is meant to be loaded at all times;
- the detail layer: the `Rule` and `Do / Don't` sections of a topic are meant to be loaded only when the topic is relevant, which is when the files being worked on match its `applies_to` patterns, or always when it has none, or when the agent asks for the topic.

Only topics with status `decided` or `legacy-allowed` SHALL be presented to AI agents, in either layer. The `Why` section SHALL be written for human readers and is not meant for agents.

#### Scenario: Index for all relevant topics
- **WHEN** a tool such as ImpressCMS Slingshot builds the always-loaded instructions from `docs/guidelines/`
- **THEN** they contain one line per `decided` or `legacy-allowed` topic with its summary and path, and nothing from `proposed` topics or from `README.md`

#### Scenario: Details scoped by applies_to
- **WHEN** a tool builds scoped instructions for an agent that supports loading by path
- **THEN** the `Rule` and `Do / Don't` sections of a topic with `applies_to: ["modules/*/templates/**"]` are scoped to those paths, and the `Why` section is left out

### Requirement: Format validation
The repository SHALL contain a check that validates every file in `docs/guidelines/` against the location, the topic file format and the status lifecycle requirements. The check SHALL run automatically on pull requests that change `docs/guidelines/`. It SHALL report each invalid file with the rule it breaks and SHALL fail when any file is invalid.

#### Scenario: Invalid file in a pull request
- **WHEN** a pull request adds a topic file with `status: decided` and no `decisions` field
- **THEN** the check fails and names that file and the missing `decisions` field

#### Scenario: Only valid files
- **WHEN** a pull request changes topic files that are all valid
- **THEN** the check passes

### Requirement: Core-team review
Changes to `docs/guidelines/` SHALL require review by the ImpressCMS core team. A topic SHALL move to `decided` or `legacy-allowed`, or be revised, only in a pull request whose `decisions` field links to the core-team decision.

A decision SHALL be taken by lazy consensus: a core-team member records the proposed decision in the decision issue and mentions the other core-team members, who have 7 days to object in that issue. The pull request that records the decision SHALL NOT be merged before those 7 days have passed, and SHALL NOT be merged while an objection is open. An objection is resolved by discussion in the issue, after which a new 7-day period starts if the proposed decision changed.

#### Scenario: Pull request touching guidelines
- **WHEN** a pull request changes any file in `docs/guidelines/`
- **THEN** the core team is requested as reviewer automatically

#### Scenario: No objection
- **WHEN** a decision was proposed in an issue on 1 March and nobody objected by 8 March
- **THEN** the pull request that sets the topic to `decided` with a link to that issue may be merged from 8 March

#### Scenario: Objection
- **WHEN** a core-team member objects in the decision issue within the 7 days
- **THEN** the pull request is not merged until the objection is resolved in the issue

### Requirement: Module guidelines convention
The README SHALL describe the convention for modules: a module that ships guidelines keeps them in `docs/guidelines/<area>/<topic>.md` at the root of its own repository, outside the folder that is distributed, in the same format as the core, with `applies_to` patterns relative to the ImpressCMS web root (for example `modules/<dirname>/**`). The system module is part of the core; its rules are core topics.

#### Scenario: Third-party module
- **WHEN** a module author wants to provide guidelines for their module
- **THEN** the README tells them to add `docs/guidelines/<area>/<topic>.md` files in the module's repository, outside the distributed module folder, using the core format

### Requirement: Initial areas and topics
The guidelines SHALL contain the following areas and topic files, each at least with status `proposed`:
- `data/`: `database-access`, `object-model`, `handlers`
- `ui/`: `template-variables`, `forms`, `admin-pages`
- `security/`: `input-filtering`, `security-tokens`
- `modules/`: `module-metadata`, `preloads-and-events`
- `i18n/`: `language-constants`
- `php/`: `php-features`

#### Scenario: Topic not yet decided
- **WHEN** the core team has not decided on `forms`
- **THEN** `docs/guidelines/ui/forms.md` exists with `status: proposed`, describing the current state and the options, so that the decision can be taken on it
