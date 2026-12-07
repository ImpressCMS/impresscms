# ImpressCMS coding guidelines

This folder holds the authoritative guidelines for writing ImpressCMS code on this branch. They are written for human contributors and for AI coding agents alike. Wiki pages link here instead of keeping their own copy.

This folder is outside `htdocs/`, so it is never part of a distribution package.

## One file per topic, grouped by area

Each topic is a Markdown file named after the topic, inside one area folder:

```
docs/guidelines/
├── data/        database-access, object-model, handlers
├── ui/          template-variables, forms, admin-pages
├── security/    input-filtering, security-tokens
├── modules/     module-metadata, preloads-and-events
├── i18n/        language-constants
└── php/         php-features
```

Only one folder level. Topic names are unique across all areas.

```markdown
---
topic: database-access
status: proposed        # proposed | decided | legacy-allowed
since: 2.0
summary: One sentence (max 160 characters) that states the rule on its own.
applies_to:             # optional; globs relative to the web root (htdocs/); omit = everywhere
  - "**/*.php"
decision: <link to the core-team issue or discussion>
---

## Rule
One or two sentences: what to do in new code.

## Do / Don't
- ✓ the preferred pattern, with a short example
- ✗ the pattern to avoid, with a short example

## Why
The reasoning behind the rule, and the history behind it where that helps.
```

## How AI agents use this

Agents get the guidelines in two layers, to keep their context small:

1. **Always**: the `summary` of every topic, as a one-line index. Write each summary so that it is correct and actionable on its own.
2. **When relevant**: the `Rule` and `Do / Don't` sections, loaded only when the agent works on files that match `applies_to` (or always, if a topic has no `applies_to`).

`Why` is for people and is not given to agents. `proposed` topics are never given to agents.

## Status

| Status | Meaning |
|---|---|
| `proposed` | Under discussion. Not a rule yet, and not given to AI agents. |
| `decided` | Agreed by the core team. Applies to all new code. |
| `legacy-allowed` | Existing code may keep this pattern, but new code must not add it. |

A topic moves to `decided` only after a core-team decision, which the `decision` field links to. Changes to this folder are reviewed by the core team.

## Modules

A module that ships guidelines keeps them in `docs/guidelines/<area>/<topic>.md` at the root of its own repository, outside the folder that is distributed, using the same format. Its `applies_to` patterns are relative to the web root too, usually starting with `modules/<dirname>/`. The system module is part of the core: its rules are topics in this folder.
