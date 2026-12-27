## Why

There is no single, authoritative description of how ImpressCMS code should be written today. Best practices live on hand-maintained wiki pages, and the core itself mixes legacy and current APIs (for example `icms::$xoopsDB` in about 525 places against `icms::$db` in 4). As a result, human contributors and AI coding agents both copy whichever pattern they find first, often XOOPS or ImpressCMS 1.x code, and new code is inconsistent. A versioned set of guidelines in the core repository, decided and reviewed by the core team, gives one source of truth. The wiki can link to it, and ImpressCMS Slingshot can feed it to AI agents.

## What Changes

- New folder `docs/guidelines/` in the core repository. It holds the coding guidelines for the version of the branch it is on. Because it lives outside `htdocs/`, it is never part of a distribution package.
- A fixed format for guideline files: one Markdown file per topic, with frontmatter (`topic`, `status`, `since`, `summary`, `applies_to`, `decisions`, `deprecates`) and the sections *Rule*, *Do / Don't* and *Why*. The format serves human readers (including wiki links) and tools alike.
- A status lifecycle per topic: `proposed` → `decided`, plus `legacy-allowed` for patterns that may stay but must not spread. Only `decided` and `legacy-allowed` rules are meant for agents.
- Governance: changes to `docs/guidelines/` are reviewed by the core team (CODEOWNERS). Each topic moves to `decided` only after a core-team decision that the file links to, taken by lazy consensus with a 7-day objection period.
- Decisions can be revised as the PHP ecosystem evolves: a topic is changed in place and keeps the links to all its decisions, newest first.
- Code and guidelines point to each other: a topic lists the legacy symbols it replaces, and their `@deprecated` tags name the topic.
- A list of initial topics to decide: database access, object model (IPF), handlers, template variables, input filtering, security tokens, forms, admin pages, module metadata (`icms_version.php`), language constants, preloads and events, PHP 8 features.
- The first guideline content, for topics as they are decided.

Non-goals: generating a deprecation map from `icms_core_Debug::setDeprecated()` and `@deprecated` tags (a later change), any tooling that consumes the guidelines or checks the links between `deprecates` and `@deprecated` tags (this lives in ImpressCMS Slingshot), and changes to `htdocs/` (the `@deprecated` tags are added topic by topic, when each topic is decided).

## Capabilities

### New Capabilities
- `coding-guidelines`: the location of the guidelines and their exclusion from distribution packages, the file format, the status lifecycle, and the governance and review rules.

### Modified Capabilities
<!-- None: no existing specs in this repository. -->

## Impact

- New: `docs/guidelines/` (including a README that describes the format, the process and the convention for modules), a CODEOWNERS entry, a validation script `bin/check-guidelines` and a workflow that runs it on pull requests.
- Modules follow the same convention: `docs/guidelines/` in their own repository, outside the distributed module folder.
- `bin/build-package`: no change needed. It archives only `htdocs/`. A spec requirement makes sure the guidelines stay out of distributions.
- The wiki: best-practice pages link to the files in `docs/guidelines/` on the matching branch.
- ImpressCMS Slingshot (separate repository) reads `docs/guidelines/` from a core checkout. For installed sites, which do not contain `docs/`, it ships snapshots taken from release tags.
