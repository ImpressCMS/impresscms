# ImpressCMS coding guidelines

This folder holds the authoritative guidelines for writing ImpressCMS code on this branch. They are written for human contributors and for AI coding agents alike. Wiki pages link here instead of keeping their own copy.

The guidelines on a branch describe the ImpressCMS version developed on that branch. There are no version folders: the branch is the version.

This folder is outside `htdocs/`, so it is never part of a distribution or upgrade package.

## One file per topic, grouped by area

Each topic is a Markdown file named `<topic>.md`, inside exactly one area folder:

```
docs/guidelines/
├── README.md    this file (not a topic)
├── data/        database-access, object-model, handlers
├── ui/          template-variables, forms, admin-pages
├── security/    input-filtering, security-tokens
├── modules/     module-metadata, preloads-and-events
├── i18n/        language-constants
└── php/         php-features
```

- Exactly one folder level: no topic files directly in `docs/guidelines/`, and no subfolders inside an area.
- Area and topic names are kebab-case.
- Topic names are unique across all areas, so a topic can be referred to by its name alone.
- Topics are written in English.

### Topic file format

```markdown
---
topic: database-access
status: proposed
since: 2.0
summary: One sentence (max 160 characters) that states the rule on its own.
applies_to:
  - "**/*.php"
decisions:
  - https://github.com/ImpressCMS/impresscms/issues/1234
deprecates:
  - icms::$xoopsDB
---

## Rule
What to do in new code, in at most three sentences.

## Do / Don't
- ✓ the preferred pattern, with a short example
- ✗ the pattern to avoid, with a short example

## Why
The reasoning behind the rule, and the history behind it where that helps.
```

| Field | Required | Meaning |
|---|---|---|
| `topic` | yes | Equal to the file name without `.md`. |
| `status` | yes | `proposed`, `decided` or `legacy-allowed` (see below). |
| `since` | yes | The first ImpressCMS version the rule applies to, for example `2.0`. |
| `summary` | yes | One sentence of at most 160 characters that states the rule. It must be correct and actionable on its own, because for most tasks it is all an AI agent sees. |
| `applies_to` | no | A list of glob patterns relative to the web root (the contents of `htdocs/`), naming the files the topic is relevant for, for example `modules/*/admin/**`. Leave it out when the topic applies to all code. |
| `decisions` | for `decided` and `legacy-allowed` | A list of links to the core-team decisions (issues or discussions), newest first. A revision adds its link at the top; earlier links stay. |
| `deprecates` | no | A list of the legacy symbols the topic replaces, for example `icms::$xoopsDB` or `xoops_gethandler()`. Each of them carries a `@deprecated` tag that names the topic (see "Deprecations" below). |

The three sections must appear in this order, as level-2 headings with exactly these names, and there are no other level-2 sections (use `###` for subsections):

- **Rule**: at most three sentences.
- **Do / Don't**: at least one preferred pattern marked `✓` and, unless there is nothing to avoid, at least one pattern to avoid marked `✗`.
- **Why**: for people. It may be as long as needed. Say which legacy patterns still occur in the core, so that readers do not take them as examples.

Run `php bin/check-guidelines` to validate the files. The same check runs on every pull request that changes this folder.

### Counts in Why sections

Several topics describe the current state of the core with numbers. Unless a topic says otherwise, these count the occurrences of a pattern in the git-tracked `.php` files (or `.html` templates) under `htdocs/`, leaving out the bundled third-party libraries in `htdocs/libraries/` (everything except `icms/` and `icms.php`) and `htdocs/editors/`. They show the state of the branch when the topic was written, so they go stale; they are there to show the size of a problem, not to be kept exact.

## How AI agents use this

Agents get the guidelines in two layers, to keep their context small:

1. **Always**: the `summary` of every topic, as a one-line index.
2. **When relevant**: the `Rule` and `Do / Don't` sections, loaded only when the agent works on files that match `applies_to` (or always, if a topic has no `applies_to`), or when the agent asks for the topic.

`Why` is for people and is not given to agents. `proposed` topics are never given to agents. ImpressCMS Slingshot (`fiammybe/slingshot`) turns these files into the instruction files of each agent.

## Status

| Status | Meaning |
|---|---|
| `proposed` | Under discussion. Not a rule yet, and not given to AI agents. |
| `decided` | Agreed by the core team. Applies to all new code. |
| `legacy-allowed` | Existing code may keep this pattern, but new code must not add it. |

## How to propose or change a rule

1. **Open an issue** for the core team that describes the problem or the change, and link to the topic file if it exists.
2. **Draft or update the topic** with `status: proposed` in a pull request. Describe the current state and the options in `Why`, and the proposed rule in `Rule`, `Do / Don't` and `summary`.
3. **Propose the decision in the issue.** A core-team member writes down the rule to be decided and mentions the other members of the core team. They have **7 days** to object in the issue. Without an objection the decision stands; with one, it is discussed in the issue, and a changed proposal starts a new 7-day period.
4. **A pull request records the decision**: it sets `status: decided` (or `legacy-allowed`), adds the link to the issue at the top of `decisions`, and adjusts the text to what was decided. It is merged only after the 7 days, and not while an objection is open.

Changes to this folder are reviewed by the core team. A topic moves to `decided` or `legacy-allowed` only through step 4.

### Revising a decided rule

Decisions are not final: best practices change as PHP and its ecosystem evolve (a new minimum PHP version, a stricter PHPStan level, new OWASP guidance). A decided topic is revised in place, through the same four steps. The pull request adds the new decision link at the top of `decisions` and keeps the earlier links, so the file shows the history of the rule. Fixing wording, examples or counts in `Why` without changing what the rule asks needs no new decision.

### Deprecations

Code and guidelines evolve together. When a decided topic replaces a legacy API:

- the topic lists the legacy symbols in `deprecates`;
- each of those symbols carries a docblock tag in this form, naming the replacement and the topic:

  ```php
  /**
   * @deprecated 2.1 Use icms::$db. Guideline: database-access
   */
  ```

Runtime notices from `icms_core_Debug::setDeprecated()` inside such a symbol need nothing extra: tools find the topic through the docblock around the call. An agent that reads deprecated code can then load the topic by name, and tools can report a symbol in `deprecates` without a matching tag, or a tag that names an unknown topic. Once a topic is decided, the matching wiki page is replaced by a short summary and a link to the file on GitHub.

## Modules

A module that ships guidelines keeps them in `docs/guidelines/<area>/<topic>.md` at the root of its own repository, outside the folder that is distributed, using the same format. Its `applies_to` patterns are relative to the web root too, usually starting with `modules/<dirname>/`. Module topics cannot replace core topics, so choose names that do not clash with the topics here.

The system module is part of the core: its rules are topics in this folder.
