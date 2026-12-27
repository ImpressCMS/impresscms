## 1. Structure and README

- [x] 1.1 Create the area folders `data/`, `ui/`, `security/`, `modules/`, `i18n/` and `php/` under `docs/guidelines/`
- [x] 1.2 Bring `docs/guidelines/README.md` in line with the spec: location and areas, frontmatter fields (`summary`, `applies_to` relative to the web root), sections, status lifecycle, the two agent layers, the decision process, and the module convention
- [x] 1.3 Add a "How to propose or change a rule" section to the README: open an issue for the core team, draft or update the topic as `proposed`, then a pull request sets `decided` or `legacy-allowed` with the `decision` link

## 2. Validation script

- [x] 2.1 Add `bin/check-guidelines` (a PHP CLI with no dependencies, in the style of `bin/build-package`) with a minimal frontmatter parser for scalars and lists of strings, and an optional `--path=<dir>` argument (default `docs/guidelines`)
- [x] 2.2 Check the location rules: only `README.md` at the top level, topics exactly one area folder deep, kebab-case area and topic names, topic names unique across areas
- [x] 2.3 Check the format rules: the frontmatter fields `topic` (equal to the file name), `status`, `since` and `summary` (one sentence, at most 160 characters) are present; `applies_to` is a list of strings if present; the sections `Rule`, `Do / Don't` and `Why` are in order; `Rule` has at most three sentences; `Do / Don't` has at least one `✓`
- [x] 2.4 Check the status rules: `status` is one of the three values, and `decided` and `legacy-allowed` have a `decision` link
- [x] 2.5 Report every invalid file with the rule it breaks, and exit non-zero when any file is invalid
- [x] 2.6 Add fixtures under `bin/fixtures/guidelines/` (one valid set, and one invalid case per rule) and confirm that the script passes the valid set and reports each invalid case with the expected message

## 3. CI and review

- [x] 3.1 Add the workflow `.github/workflows/guidelines.yml`, triggered by pull requests that change `docs/guidelines/**` or `bin/check-guidelines`. It runs the script on `docs/guidelines/` and on the fixtures (valid must pass, each invalid must fail)
- [x] 3.2 Add `.github/CODEOWNERS` with `docs/guidelines/ <core-team handle>` (confirm the handle with the core team)
- [ ] 3.3 Ask a maintainer to require code-owner review in the branch protection of `2.0.x` (a repository setting, not part of the diff)

## 4. Initial topic drafts

For each topic: status `proposed`, a `summary` with the proposed rule, `applies_to` where the topic is local, and a `Why` that describes the current state in the core (which patterns occur, with counts) and the options.

- [x] 4.1 `data/database-access`: `icms::$xoopsDB` against `icms::$db` (PDO), and the query API
- [x] 4.2 `data/object-model`: `icms_core_Object` against `icms_ipf_Object`
- [x] 4.3 `data/handlers`: `icms::handler()` against `icms_getModuleHandler()`, and `xoops_*` remnants
- [x] 4.4 `ui/template-variables`: `$icmsTpl` against `$xoopsTpl` (`applies_to` PHP files that assign templates, and `*.html` templates)
- [x] 4.5 `ui/forms`: `icms_form_*` and the IPF forms
- [x] 4.6 `ui/admin-pages`: admin page structure (`applies_to: modules/*/admin/**`)
- [x] 4.7 `security/input-filtering`: `icms_core_DataFilter`
- [x] 4.8 `security/security-tokens`: `icms::$security` token creation and verification
- [x] 4.9 `modules/module-metadata`: `icms_version.php` against `xoops_version.php` (`applies_to: modules/*/*_version.php`)
- [x] 4.10 `modules/preloads-and-events`: preloads against `icms_Event`
- [x] 4.11 `i18n/language-constants`: naming, placement, no hardcoded text (`applies_to: language/**`, `modules/*/language/**`, plus PHP and templates)
- [x] 4.12 `php/php-features`: the minimum PHP version and which modern features are allowed
- [x] 4.13 Run `bin/check-guidelines` on all drafts and fix every finding

## 5. Verification and follow-up

- [x] 5.1 Build a full package and an upgrade package (`--from` across the commits that add the guidelines) with `bin/build-package`, and confirm that neither zip nor `DELETED-FILES.txt` mentions `docs/guidelines/`
- [x] 5.2 Open one core-team issue per topic (or one tracking issue), linking to its draft, so that decisions can start (tracking issue: https://github.com/ImpressCMS/impresscms/issues/1803)
- [x] 5.3 In `.github/copilot-instructions.md`, add a pointer to `docs/guidelines/` for coding conventions, without removing anything yet
- [x] 5.4 Remove the outdated `docs/impresscms-boost-plan.md`, or move it out of the repository (it is superseded by this change and the Slingshot change)

## 6. Revisable decisions and deprecation links

- [x] 6.1 Replace the single-value `decision` field by the list `decisions` (links, newest first, unique) in the spec, the README and the design
- [x] 6.2 Add the optional field `deprecates` (legacy symbols the topic replaces) and the `@deprecated <version> Use <replacement>. Guideline: <topic>` convention to the spec and the README
- [x] 6.3 Describe revising a decided topic in place, and the lazy-consensus decision with a 7-day objection period, in the spec and the README
- [x] 6.4 Update `bin/check-guidelines`: accept `decisions` and `deprecates`, require `decisions` for `decided` and `legacy-allowed`, report the old `decision` field with a pointer to `decisions`
- [x] 6.5 Update the fixtures (valid set with two decisions and `deprecates`; invalid cases `decision-field-renamed`, `decisions-not-list`, `decisions-duplicate`, `deprecates-not-list`) and run `bin/fixtures/guidelines/run.sh`
