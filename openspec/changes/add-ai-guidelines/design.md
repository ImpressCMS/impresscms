## Context

See proposal.md for the motivation. Constraints that shape the approach:

- `bin/build-package` archives only `htdocs/` (full package via `git archive … htdocs`, upgrade package via `git diff … -- htdocs`). Anything outside `htdocs/` is out of distributions by construction.
- The repository has no CODEOWNERS file yet. Its workflows are `apigen.yml`, `generate-diff-zip.yml`, `ziprelease.yml` and `copilot-setup-steps.yml`.
- `.github/copilot-instructions.md` already exists, hand-written, with repository facts and some conventions. The OpenSpec, Claude and Cline configuration is also present.
- The core mixes legacy and current APIs (for example `icms::$xoopsDB` in about 525 places against `icms::$db` in 4, `$xoopsTpl` in 111 against `$icmsTpl` in 235). Existing code is therefore not a reliable example, and the guidelines must say so explicitly per topic.
- A downstream tool, ImpressCMS Slingshot, will parse these files. The format is a contract between two repositories.

## Goals / Non-Goals

**Goals:**
- A format that is pleasant for people to read on GitHub and that a tool can parse without heuristics.
- A process in which no rule reaches agents without a core-team decision.
- Starting material for every initial topic, so that decisions can be taken on concrete drafts instead of blank pages.

**Non-Goals:**
- Enforcing the rules on code (linting, static analysis).
- Rewriting existing core code to follow the rules.
- Migrating all wiki content. Only the best-practice pages are replaced by links.

## Decisions

### 1. One level of area folders, one file per topic, the branch is the version
`docs/guidelines/<area>/<topic>.md`. Area folders (`data`, `ui`, `security`, `modules`, `i18n`, `php`) make the set easy to browse and to link from the wiki, and they map naturally onto one agent skill per area. Only one level is allowed, because deeper trees force every cross-cutting topic into one arbitrary branch. The branch (`2.0.x`, later branches) already carries the version, so there are no version folders, which would duplicate it and drift. Topic names are unique across areas, so that a topic can be addressed by name alone (for overrides and references), independent of the folder it is in.
*Alternatives:* a flat folder, which is fine for 12 topics but gets hard to browse once modules and more topics arrive; a deep hierarchy, where a topic such as `security-tokens` (forms, admin pages, AJAX) has no single natural place; version subfolders, which duplicate per branch; a single large file, which is hard to review per topic and to link to.

### 2. Frontmatter plus three fixed sections
The frontmatter (`topic`, `status`, `since`, `summary`, `applies_to`, `decisions`, `deprecates`) is machine-readable. The sections `Rule`, `Do / Don't` and `Why` give a fixed split: the first two are short and meant for agents, the last one is for people. A tool extracts sections by their level-2 headings, which is why the heading names and their order are fixed in the spec.
*Alternatives:* a pure YAML or JSON file per topic, which is easy to parse but poor to read and to link from the wiki; free-form Markdown, which a tool cannot cut into an agent part and a human part.

### 2a. Segmentation by metadata, not by folder
Folders do not save context. What saves context is how an agent *loads* the information. If everything is merged into one always-loaded file, the source layout makes no difference. So the format supports two layers:

```
 ALWAYS LOADED (small)                     ON DEMAND (larger)
 ─────────────────────                     ──────────────────
 index: one line per topic                 Rule + Do / Don't of one topic
 = summary + area + path                   loaded when the files being worked on
 ≈ 12 lines, a few hundred tokens          match applies_to, or when the agent
                                           asks for the topic
```

- `summary` (required, one sentence of at most 160 characters) is the index line. It must stand on its own as the rule, because for most tasks it is all the agent sees.
- `applies_to` (optional globs) says when the detail is relevant. A topic can name several unrelated paths, which a folder cannot express.

Every major agent has a way to load by path or on demand: Copilot `.github/instructions/*.instructions.md` with `applyTo`, Cursor `.cursor/rules/*.mdc` with `globs` or `description`, Claude Code skills and path-scoped rules, `AGENTS.md` per directory for Codex and others. Translating to each of these is Slingshot's job. The core only supplies the metadata. The cost per agent then stays roughly constant (the index) as topics and modules are added.
*Alternatives:* relying on folders for scope (no cross-cutting topics); a separate index file (one more thing to keep in sync, when it can be generated from `summary`).

### 2b. `applies_to` is relative to the ImpressCMS web root
The globs are relative to the contents of `htdocs/` (for example `modules/*/admin/**`, `**/*.php`, `themes/**/*.html`), not to the repository root. The same rule then applies unchanged to the core repository (where the web root is `htdocs/`), to an installed site (where it is the document root) and to a module repository (where the module is mounted at `modules/<dirname>/`). The tool that consumes the guidelines maps the globs onto the layout of the project it works in.
*Alternative:* globs relative to the repository that holds the guidelines, which would make core rules useless inside a module repository and vice versa.

### 3. Status lives in the file, and decisions are links
The status is part of the file, so that the branch history shows when a rule became binding. The decision itself stays where the core team discusses things (a GitHub issue or discussion). The file only links to it, so there are no meeting notes in the repository.
*Alternative:* a separate index file with the statuses, which is one more place to keep in sync.

### 3a. Decisions can be revised, so `decisions` is a list
The core evolves with the PHP ecosystem, and a best practice decided today can be wrong after the next PHP version or PHPStan level. A revised rule is changed in place (one topic, one file, one name that agents and the wiki keep using), and its new decision link goes at the top of `decisions`. The list keeps the history readable in the file itself, without digging through git. The field replaces the single-value `decision`, which could only hold the latest decision; the format is not released yet, so there are no files to migrate.
*Alternatives:* a status `superseded` with a pointer to a new topic, which would change topic names that agents, the wiki and `@deprecated` tags refer to; relying on git history alone, which a tool reading a release snapshot cannot see.

### 3b. Lazy consensus with a 7-day objection period
The core team has three members, and in practice one of them drives most decisions. Requiring an explicit vote from everyone would stall the 12 initial topics. Instead, a member proposes the decision in the issue and the others have 7 days to object. The recording pull request waits for that period. This keeps decisions fast while every member keeps a veto.
*Alternative:* explicit approval by every member, which is slower and gives the same result when nobody disagrees.

### 3c. `deprecates` and `@deprecated` tags tie code and guidelines together
Deprecation notices are what steer existing code towards the decided pattern, so they should point to the rule. The topic lists the legacy symbols in `deprecates`, and each symbol's `@deprecated` tag names the topic (`Guideline: <topic>`). Both directions can then be checked by a tool. The runtime call `icms_core_Debug::setDeprecated()` keeps its signature: its second parameter already carries the removal version, and a tool finds the topic through the docblock around the call. Adding the tags to `htdocs/` happens topic by topic, when each topic is decided, outside this change.
*Alternatives:* a third parameter on `setDeprecated()` (a change to `htdocs/` and to every call site, for information a tool can already find in the docblock); a separate deprecation map file (one more place to keep in sync).

### 4. Every initial topic starts as a `proposed` draft
For each initial topic we write a draft with: the current state in the core (which patterns occur, with numbers), the options, and a proposed rule. The core team decides per topic in an issue. Then a pull request sets `status: decided` (or `legacy-allowed`) with the link. Agents get nothing until that happens.

```
 draft (proposed) ──▶ core-team issue ──▶ 7 days, no objection ──▶ PR: status=decided + link in decisions ──▶ Slingshot
       ▲                    │                       (CODEOWNERS review)
       └── revise ◀─────────┘
```

### 5. A validation script in `bin/`, run by a workflow
`bin/check-guidelines` is a PHP CLI script in the style of `bin/build-package`, with no dependencies. The repository has no Composer, and ext-yaml is rarely installed, so the script contains a minimal frontmatter parser that supports only what the format uses: scalars and lists of strings. Fixtures with one valid set and one invalid case per rule serve as its tests. It checks the spec's format and lifecycle rules. A workflow `guidelines.yml` runs it on pull requests that touch `docs/guidelines/**`. Because the format is a contract with Slingshot, breakage must be caught in the core repository, not discovered downstream. Validation is not "tooling that consumes the guidelines", so it stays in scope.
*Alternatives:* a Markdown linter (it cannot check the frontmatter-to-section rules); validating only in Slingshot (too late, after the merge).

### 6. CODEOWNERS for `docs/guidelines/`
A new `.github/CODEOWNERS` with a single entry, `docs/guidelines/ @<core-team>`. Branch protection must require code-owner review for the rule to have effect. That is a repository setting, outside this change.

### 7. The existing `copilot-instructions.md` stays, rules move out
Repository facts (structure, build, workflows) remain in `.github/copilot-instructions.md`. Coding conventions in that file that overlap with a topic are replaced by a reference to `docs/guidelines/` once the topic is `decided`. Later, Slingshot manages a marked block in that file. Until then, nothing in it is generated.

### 8. Modules follow the same convention in their own repository
Modules use `docs/guidelines/<area>/<topic>.md` in their own repository, outside the folder they distribute, with the same format. Their `applies_to` patterns usually start with `modules/<dirname>/`, so their details load only when an agent works in that module. The core repository describes this in the README and has nothing to implement for it. The system module's rules are ordinary core topics, because the system module ships with the core.

## Risks / Trade-offs

- [Decisions take a long time, and agents meanwhile get nothing] → The drafts are useful to people right away. Slingshot can show `proposed` topics to people (never to agents). Prioritise the topics with the most inconsistency: database access, template variables, object model.
- [The guidelines diverge from the code: a rule says X, the core does Y] → Each `Why` section states explicitly which legacy patterns still occur in the core and that they are not examples to follow. A later change can add a generated deprecation map and checks.
- [The format changes and breaks Slingshot] → The format is fixed in this spec. A change to it is a spec change, with validation in CI. Slingshot pins to the format through tests on the snapshots it bundles.
- [Summaries that are too vague, so that the index alone misleads the agent] → The summary is reviewed as the rule itself: it must be correct and actionable on its own. The 160-character limit keeps it to one rule.
- [`applies_to` globs that are too narrow, so that a rule is missing where it matters] → Leaving out `applies_to` means "everywhere", which is the safe default. Narrow globs are only for topics that are clearly local (templates, admin pages, module metadata).
- [CODEOWNERS has no effect without branch protection] → Mentioned in the tasks as a repository setting for a maintainer to make.
- [The wiki keeps old content next to the links] → For each `decided` topic, its wiki page is replaced by a short summary plus a link, as part of the follow-up for that topic (not of this change).

## Migration Plan

Additive only: new files and a new workflow, with no change to `htdocs/` or to `bin/build-package`. Rollback means removing the folder, the workflow and the CODEOWNERS entry. Nothing depends on them at runtime.

## Open Questions

- The GitHub handle of the core team for CODEOWNERS (for example `@ImpressCMS/core`). It only fills in decision 6.
- Whether decisions go in GitHub Issues or in Discussions. Either works with the links in `decisions`.
