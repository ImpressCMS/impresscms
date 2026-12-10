---
name: icms-version-bump
description: Bump the ImpressCMS core version (alpha, beta, RC or final) on main or a maintenance branch such as 2.0.x, including the database version (ICMS_SYSTEM_DBVERSION) and any system-module upgrade step in modules/system/include/update.php, and open the pull request. Use whenever someone asks to raise, bump, set or "open" a version number, start a new development cycle, prepare a release (2.0.6 alpha, 2.1.0 RC, 2.0.6 final, ...), add a database upgrade step for a release, or check that the version and dbversion are consistent, even if they only say "versie verhogen", "nieuwe alpha" or "release klaarzetten".
argument-hint: <branch> <version> <stage> (e.g. "2.0.x 2.0.6 alpha", "main 2.1.0 rc")
---

# Bump the ImpressCMS version

Input: `$ARGUMENTS`: the target branch, the version number and the stage (alpha, beta, rc or final). If one of them is missing and cannot be read from the request, ask before you start. The chat report follows the user's language. Code, commit messages and PR texts are in English.

The core version lives in two files that must agree, and the database version is a separate number that only moves when an upgrade step is added. Most bumps touch only the two version files. The database part is where mistakes are expensive, because a wrong number silently skips upgrade steps on real sites. So read the database section even when you expect no database change.

## Step 1: Read the current state (never from the working tree)

Work from the remote branch, not from whatever is checked out: the worktree may be on an unrelated fix branch.

```bash
git fetch -q upstream main <branch>
for b in main <branch>; do
  echo "== $b"
  git show upstream/$b:htdocs/include/version.php | grep -E "ICMS_VERSION_(NAME|STATUS|BUILD)|ICMS_SYSTEM_DBVERSION|^// "
  git show upstream/$b:htdocs/modules/system/icms_version.php | grep -E "'version'|\"version\"|status|'date'|\"date\"|author_word|warning"
  git show upstream/$b:htdocs/modules/system/include/update.php | grep -nE "newDbVersion = [0-9]+|Begin upgrade"
done
```

Write down for **both** branches: version name, status, build number, `ICMS_SYSTEM_DBVERSION` and the highest `$newDbVersion` in `update.php`. You need the other branch too, because build numbers and dbversions are shared across branches (see step 4).

If the highest `$newDbVersion` in `update.php` does not equal `ICMS_SYSTEM_DBVERSION` on a branch, stop and report it: that is a bug on its own, and bumping on top of it hides it.

Also look at the previous bump of the same kind on that branch as a template, for example:

```bash
git log upstream/<branch> --format='%h %s' -- htdocs/include/version.php | head
```

## Step 2: Version files

Match the quoting and array style of the file on the target branch: 2.0.x uses single quotes and `array()`, main uses double quotes and `[]` (Prettier). Change only these lines.

**`htdocs/include/version.php`**

| Constant | Value |
|---|---|
| `ICMS_VERSION_NAME` | `ImpressCMS <x.y.z> <Stage>`: `Alpha`, `Beta`, `RC` or `Final` (add a number for a second alpha, beta or RC: `Beta 2`) |
| `ICMS_VERSION_STATUS` | 1 = Alpha, 2 = Beta, 3 = RC, 10 = Final |
| `ICMS_VERSION_BUILD` | previous build + 1 |
| build comment (`// new 2.0.1 final = 113, ...`) | append `, <x.y.z> <stage> = <build>` on branches that keep this list up to date (2.0.x does; main's list is stale, leave it) |
| `ICMS_SYSTEM_DBVERSION` | only changes in step 3 |

The version checker (`libraries/icms/core/Versioncheckergithub.php`) parses the version name, so keep the `ImpressCMS <number> <Stage>` form; it understands alpha, beta, rc and final with an optional number.

**`htdocs/modules/system/icms_version.php`**

| Key | Value |
|---|---|
| `version` | the version number (2.0.x: `2.0.6`; main uses `2.1.0 beta` style, follow what is there) |
| `status_version` | the version number |
| `status` | `Alpha`, `Beta`, `RC` or `Final` |
| `warning` | `_CO_ICMS_WARNING_ALPHA`, `_BETA`, `_RC` or `_FINAL` |
| `date` | today, e.g. `9 December 2026` |
| `author_word` | for an alpha that opens a cycle: `Development preview of the next <major.minor> release`; for a beta, RC or final: one short line about what the release brings (ask if unclear) |

## Step 3: Database changes

First decide whether this release changes the database. Check what changed since the previous release on the target branch:

```bash
# the last commit that changed the version name = the previous bump
prev=$(git log upstream/<branch> --format=%h -1 -G"define\(.ICMS_VERSION_NAME" -- htdocs/include/version.php)
git log -1 --format='%h %s' $prev
git diff --stat $prev upstream/<branch> -- htdocs/install/sql htdocs/install/makedata.php \
  htdocs/modules/system/include/update.php htdocs/install/modulesadmin.php
git log --format='%h %s' $prev..upstream/<branch> | grep -iE "table|column|config|dbversion|schema|preference"
```

(Use `-G` on the `define` line, not `-S`: `-S` also matches commits that only touched comments.)

Most database changes arrive during the cycle, in the PR that needs them, with their own step and `ICMS_SYSTEM_DBVERSION` bump (2.0.5 got its remember-me table that way, between the alpha and the final). In that case there is nothing to add: check that the step follows the rules below, mention its number in the release documents, and move on.

Something needs an upgrade step when existing sites need a database change that new installs get from the installer: a new or changed table or column, a new config option (preference), changed default data, or a data repair. Code-only changes need no step. A step is also needed when a change already merged added it for new installs (`mysql.structure.sql`, `makedata.php`) but nobody wrote the upgrade for existing sites: report that as a gap.

If there is no database change, leave `ICMS_SYSTEM_DBVERSION` alone and go to step 5. Do not add an empty step "just to bump": the system module update already runs on every release and updates the module version.

### Writing an upgrade step

Add the block in `htdocs/modules/system/include/update.php` **after the last numbered block and before** the unnumbered repair code and the "must remain as the last section" comment. Copy the shape of the latest block on that branch:

```php
	/* Begin upgrade to version 2.0.6 - <what it does> */
	if (!$abortUpdate) $newDbVersion = <N>;
	try {
		if ($dbVersion < $newDbVersion) {
			// the change, written so that running it twice does no harm
			...
			/* Finish up this portion of the db update */
			if (!$abortUpdate) {
				$icmsDatabaseUpdater->updateModuleDBVersion($newDbVersion, 'system');
				echo sprintf(_DATABASEUPDATER_UPDATE_OK, icms_conv_nr2local($newDbVersion)) . '<br />';
			}
		}
	}
	catch (Exception $e) {
		echo $e->getMessage();
	}
```

Rules, and why they matter:

- **Idempotent.** Check before you change: `icms_db_legacy_updater_Table('x')->exists()`, `fieldExists()`, look the config up before `insertConfig()`. Sites can run the update more than once, and a branch merge can make a site run a step whose effect it already has (step 4).
- **Set `$abortUpdate = TRUE` on failure** instead of throwing on, so the version is not raised past a step that did not complete and the admin sees the error.
- **Bump `ICMS_SYSTEM_DBVERSION`** in `include/version.php` to `<N>` in the same commit. The comment above that constant says so; forgetting it means the installer and the module admin think nothing needs updating.
- **New installs get it too.** The installer creates the system module at dbversion 40 and then runs this same update function, so a step also runs on fresh installs; still, keep the install files complete so a fresh site does not depend on old upgrade code:
  - new table: add it to `htdocs/install/sql/mysql.structure.sql`, and to the reserved-tables lists in `htdocs/install/modulesadmin.php` (`xoops_module_install`) and `htdocs/modules/system/admin/modulesadmin/modulesadmin.php` (both `xoops_module_install` and `xoops_module_uninstall`), so no module can claim or drop it;
  - new preference: add it in `htdocs/install/makedata.php` beside its neighbours, with the same name, default and order as in the upgrade step; add its language constants in `modules/system/language/english/` (and the other bundled languages with the English text if no translation is available);
  - changed default data: change `makedata.php` too.
- Keep large migrations in a helper (a static closure at the top of the function, as main does with `$createAutologinTable`) when the same work must be callable from more than one step.

## Step 4: Numbers shared across branches

Build numbers and dbversions are single counters for the whole project, but main and the maintenance branch each move them on their own. A dbversion is "done" on a site once reached: a site at dbversion 52 skips every step numbered 52 or lower when it later upgrades to another branch. A collision therefore skips real upgrade work, without an error.

Before you choose `<N>` for a maintenance-branch step, compare with main from step 1:

- **The next number is still free on main** (main's highest step < `<N>`): use it, and port the same step with the same number to main in a follow-up PR, so both branches agree.
- **Main already uses that number** (as now: 2.0.x is at 50, main's 2.1 step is 51): do not reuse it. Stop and present the options to the user, because this is a project decision:
  1. take a number above main's highest step on the maintenance branch, and on main re-run the maintenance step idempotently inside main's next step (main did this for the 2.0.5 remember-me table: "2.1 betas reached dbversion 50 without the remember-me token table"), or
  2. if main's colliding steps are not released yet, renumber them on main above the new step.
  Explain that a site that upgrades maintenance → main must end up with both changes, whatever path it takes.

For **build numbers** take the highest build on the target branch + 1. If that would reach or pass main's build (main is at 130 while 2.0.x is at 123), say so in the report instead of choosing silently.

## Step 5: Release documents (final releases only)

For an alpha, beta or RC the version files (and any database step) are enough. For a **final** release also update:

- `docs/changelog.md`: a new `## ImpressCMS <x.y.z>` section on top with `* Date :`, `* DB Version :` and `* Build Version :`, followed by the changes since the previous final, grouped like the existing entries (Security, Fixes, ...). Build the list from the merged PRs: `gh pr list --repo ImpressCMS/impresscms --base <branch> --state merged --search "merged:>=<date of previous final>"`.
- `release_notes.md`: the title, the summary paragraph and the "Update" paragraph with "update the System module to bring the database to version <N>", plus any action users must take (a forced re-login, deprecated APIs).

## Step 6: Verify

```bash
git diff upstream/<branch> --stat          # only the files you meant to change
git diff upstream/<branch>
php -l htdocs/include/version.php
php -l htdocs/modules/system/icms_version.php
php -l htdocs/modules/system/include/update.php   # if changed
```

If `php` is not on the PATH (Windows with Herd), use the newest `~/.config/herd/bin/php*/php.exe` directly; `herd php` itself may fail.

Check by reading the diff:
- name, status constant, `status`, `warning` and `status_version` all say the same stage and number;
- highest `$newDbVersion` in `update.php` == `ICMS_SYSTEM_DBVERSION`;
- no stray old version left in these files: `git grep -n "<old x.y.z>" -- htdocs/include/version.php htdocs/modules/system/icms_version.php` should only show history comments after your change.

A database step deserves a real run: offer to test it with the `impresscms-local-install` skill (install the previous release, apply the branch, run the system module update, then run it a second time to prove it is idempotent).

## Step 7: Branch, commit, pull request

Leave the current checkout's branch as it was when you are done; switch back if you had to move.

```bash
git checkout -b chore/version-<x.y.z>-<stage> upstream/<branch>
# ... edits ...
git add <files>
git commit -m "chore: bump version to ImpressCMS <x.y.z> <Stage>"
git push -u origin chore/version-<x.y.z>-<stage>
gh pr create --repo ImpressCMS/impresscms --base <branch> \
  --head <fork-owner>:chore/version-<x.y.z>-<stage> \
  --title "[<branch>] chore: bump version to ImpressCMS <x.y.z> <Stage>"
```

`origin` is the contributor's fork and `upstream` is ImpressCMS/impresscms; check with `git remote -v`. Leave the `[<branch>]` prefix out for main. With a database step, put it in the title (`... and add DB step <N>`) and describe in the PR body what the step does, why it is idempotent and, for a maintenance branch, how main handles the same number (step 4).

The PR body lists the changed constants and keys, the old → new dbversion (or "unchanged"), the checks from step 6 that were run, and what was not tested.

## Report

Tell the user, in their language: the PR link, old → new for version name, build and dbversion, whether a database step was added (and its number), any cross-branch numbering issue from step 4, and any check you could not do.
