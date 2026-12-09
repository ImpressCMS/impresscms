## Context

- `bin/build-package --from=<ref> --to=<ref>` builds a zip from `git archive` of `htdocs/` with only the added and modified files, plus `DELETED-FILES.txt`. The zip carries no version information, so a site cannot tell whether a patch fits it.
- `ICMS_VERSION_BUILD` only changes at a release; many commits (betas, 2.1-dev) share one build number. Sites have no `.git`, so the installed commit is unknown.
- `htdocs/mainfile.php` is tracked in git as a stub that redirects to the installer; a patch that contains it would wipe a site's configuration. `htdocs/install/` (184 files) is tracked too.
- Composer dependencies live in `<trust path>/vendor/` (moved there by the 2.1 system update); `vendor/` is not in git, so a patch cannot carry dependency changes.
- The system module update already exists: `admin.php` redirects to `modulesadmin&op=update` when the system module's dbversion is below `ICMS_SYSTEM_DBVERSION`, and `icms_module_update('system')` runs the steps in `modules/system/include/update.php`, which are keyed by dbversion and safe to re-run.
- `mainfile.php` (from `install/templates/mainfile.dist.php`) defines the paths and database settings and only boots the CMS when `$xoopsOption['nocommon']` is not set. A script can therefore read `ICMS_TRUST_PATH` without loading possibly broken core code.
- Core has no code that extracts zips today; `ZipArchive` is used only to create archives.
- System Admin > Version (`modules/system/admin/version/`) already checks GitHub for a newer release and shows the PHP upload limits.

## Goals / Non-Goals

**Goals:**
- A site can only be patched when every file the patch touches is exactly in its expected pre-patch state.
- No moment where a failure leaves the site unrecoverable without shell access: either the recovery script or the backup in the trust path always allows getting back.
- The source of a patch (upload now, discovery later) is independent from validating and applying it.

**Non-Goals:**
- Updating Composer dependencies, themes or modules outside what the core patch contains (non-system bundled modules still need their own update in Modules admin).
- Database backup or rollback.
- Signing patches. The manifest format leaves room for a detached signature later.

## Decisions

### Manifest: per-file pre- and post-image hashes

`PATCH-MANIFEST.json` in the zip root:

```json
{
  "format": 1,
  "type": "patch",
  "created": "2026-12-09T14:02:00Z",
  "from": { "version": "ImpressCMS 2.1.0 Beta", "build": 130, "dbversion": 50, "commit": "3714fcbe4" },
  "to":   { "version": "ImpressCMS 2.1.0 Beta", "build": 130, "dbversion": 51, "commit": "50c4c0b31" },
  "files": {
    "include/version.php":       { "sha256": "9f2c…", "from": "41ab…", "text": true },
    "libraries/Icms/Notify.php": { "sha256": "c07e…", "from": null,    "text": true },
    "js/jquery.jgrowl.js":       { "sha256": null,    "from": "88d1…", "text": true }
  }
}
```

`sha256` is the target content (`null`: the file is deleted); `from` is the expected current content (`null`: the file is new). `from`/`to` versions are read from `include/version.php` at both commits.

- *Why per-file hashes over a version check alone:* the build number cannot identify a commit, and per-file hashes also detect local modifications and make re-applying safe (a file already at `sha256` is skipped).
- *Why one map instead of changed + deleted lists:* one lookup per path covers added, modified and deleted. `DELETED-FILES.txt` is still written for people who patch by hand.
- *Alternative considered:* git blob ids from `git ls-tree`. Rejected: SHA-1, and they depend on git's object format rather than the bytes on disk.

### Line endings

`.gitattributes` forces LF for `*.php` and `*.js`, but other text files fall under `text=auto`, and files uploaded over FTP in ASCII mode may have CRLF. For files marked `"text": true` (git's own text detection, via `git ls-files --eol` or the absence of NUL bytes), both build and server hash the content with CRLF normalized to LF. Binary files are hashed as-is. The applier always writes the exact bytes from the zip.

### Build-time exclusions instead of server-side skipping

`build-package` leaves `install/` and `mainfile.php` out of a patch and refuses to build when `composer.json` or `composer.lock` changed in the range. The server refuses (not skips) a patch whose manifest or zip contains any of these. A patch then never contains more than what gets applied, and the policy has one source of truth with the server as a safety net.

### Building the patches of a release from tags

A site only accepts a patch whose source build equals its installed build, so a release needs one patch per earlier version that sites may run. `bin/build-patches` derives that list from the git tags and calls `bin/build-package` once per source tag, as a subprocess with `PHP_BINARY`. The package format, exclusions and manifest then have a single implementation.

- *Tag parsing:* the repository mixes `v2.0.5`, `v2.0.5_alpha`, `v2.0.0_beta_3`, `1.3.9_rc`, `v1.4.5-alpha` and branch-like tags such as `archive/…`. A tag counts when it matches `[v]MAJOR.MINOR.PATCH` with an optional `alpha`/`beta`/`rc` suffix; separators are normalized to `.` and tags are ordered with `version_compare`, which puts `alpha < beta < rc <` the final release.
- *Same series only:* a new MAJOR.MINOR usually changes the Composer dependencies or moves files in ways only the installer or upgrade handles. 2.0.5 → 2.1 is the concrete case: 2.0.5 has no `composer.json`, 2.1 moves the libraries to `vendor/` in the trust path, and a 2.0.5 site has no patch upload at all. Cross-series patches would always be refused, so they are not attempted.
- *Pre-releases:* final releases are the versions sites are expected to run, so they are the default sources. A pre-release target has no final release before it in its own series, so its earlier pre-releases are sources automatically (beta 1 → beta 2). `--include-prereleases` adds them for a final target too.
- *Skip versus fail:* before calling `build-package`, the script checks with `git diff` whether the Composer files changed or only excluded paths changed in the range, and reports that pair as skipped. Any other failure of `build-package` is an error. Building zero patches (the first tag of a series) is not an error, but the summary says why.
- *Alternative considered:* a `--tags` mode inside `build-package`. Rejected: it would mix selecting ranges with building one package, and the single-range command stays simple to call by hand.
- *PHP version:* both scripts use no functions added in PHP 8 (such as `str_starts_with`), and no polyfill either: they run without the Composer autoloader. Because `build-patches` runs `build-package` with `PHP_BINARY`, both always run on the same PHP version.

### Staging as the seam between source and apply

```
 SOURCES                 STAGING (trust path)              APPLY (source-agnostic)
 UploadSource ──┐        var/patch/<run-id>/               Inspector → plan → confirm
 (later: Github)┴──────▶   patch.zip                ─────▶ Applier → finish (system update)
                           state.json                      Recovery (standalone script)
                           backup/  lib/
```

A source's only job is to put a zip in `var/patch/<run-id>/patch.zip` and create `state.json`. Everything after reads from staging only. Staging is in the trust path so a staged zip or backup is never reachable by URL. Only one run may exist in a non-final phase at a time (lock file in `var/patch/`).

### Run phases

`state.json` holds `format`, run id, manifest summary, phase, timestamps, `expires`, the recovery script's file name, the hash of the recovery token, the list of files added by the run, and the site-closed setting before the run.

```
 staged ──▶ prepared ──▶ swapping ──▶ files-applied ──▶ db-updating ──▶ done
   │  (new files written    (renames)     (redirect)       (system update)
   │   + backup made)
   └──▶ discarded                 rolled-back ◀── (from prepared / swapping / files-applied)
```

The phase is written before and after each step, so a run that dies is always in a known phase.

### Applying: write everything, then rename

1. Preflight: every target file and its directory writable, new directories creatable, enough free disk space; otherwise the apply is not offered.
2. Stream each zip entry to `<target>.icms-new` and verify its hash against the manifest.
3. Copy every file that will be replaced or deleted to `backup/` (same tree as `htdocs/`).
4. Close the site (existing `closesite` setting; admins keep access) and record the previous value.
5. `rename()` each `.icms-new` over its target, delete files marked for deletion, and remove directories left empty. `ignore_user_abort(true)` and `set_time_limit(0)` are set first. Then `opcache_invalidate()` per touched file (or `opcache_reset()`).
6. Redirect to a new request that runs `icms_module_update('system')` without the usual confirmation step, rewrites the admin menu cache, reopens the site, deletes the recovery script and the staged zip, and marks the run `done`.

The system update must run in a new request: the request that swapped files already has the old `ICMS_SYSTEM_DBVERSION` defined and old classes loaded. It always runs, even when the dbversion did not change, because the system update also refreshes templates and blocks.

*Alternative considered:* extract straight over the web root. Rejected: a failure mid-extract leaves a mix of versions for as long as extraction takes; with pre-written files, the swap window is only the renames.

### Recovery script: generated per run, self-contained

When a run enters `prepared`, the applier:
- copies the patch library code (which has no CMS dependencies) to `var/patch/<run-id>/lib/`, freezing the code the run uses even if the patch changes those classes;
- writes `htdocs/patch-recovery-<random>.php` from the template `libraries/Icms/Patch/recovery.php.dist` (a `.dist` file, not executed by the web server);
- generates a random token, stores only its hash in `state.json`, and shows the script URL and token once to the administrator.

The script sets `$xoopsOption['nocommon']`, includes `mainfile.php` for `ICMS_TRUST_PATH` and the database settings, and loads only the frozen `lib/`. The token is entered in a POST form, not in the URL, so it does not end up in access logs. Actions depend on the phase:

| Phase | Actions |
|---|---|
| staged, prepared | Discard (no site file has changed yet) |
| swapping, files-applied | Roll back files (restore `backup/`, delete added files, restore site-closed setting) · Re-apply |
| db-updating | Link to retry the system update; explain manual recovery. No file rollback: old code on a partly updated database is worse |
| done, discarded, rolled-back, expired, or no run | Delete itself and answer 404 |

*Why generated per run over a permanent file:* nothing exists in the web root outside a run; the script always matches the applier that wrote `state.json`, so there is no state-format compatibility between versions; a random name keeps it from being found by probing for known paths.

*Why freeze `lib/`:* after a partial swap, the library files in `htdocs/` may be a mix of versions.

### Expiry

The recovery token and script expire two hours after the run enters `prepared`. After expiry, any request to the script deletes it, and the admin area removes it too. `state.json` and `backup/` stay, so manual recovery over FTP stays possible; an administrator with trust-path access can extend `expires` in `state.json`. There is no web UI to extend it.

### Admin UI

All steps are on System Admin > Version: upload form (with PHP upload limits and a reminder to back up the database) → plan (from/to version, files to add/change/delete, blocking problems) → confirm → recovery URL and token → finish. An unfinished run shows a notice on every admin page, with *Finish* or *Discard/Roll back*. Only webmasters (system module admin rights) can use these pages, and every form posts a security token.

## Risks / Trade-offs

- [Applying a patch runs uploaded PHP] → Webmaster-only, CSRF-protected, hashes checked against the manifest. Signing is the planned next step before any automatic source is added.
- [Hosting where PHP cannot write the web root] → Preflight detects it and the feature says so; manual FTP update stays documented.
- [Process killed during the renames] → Phases and backup make the state known; recovery offers rollback or re-apply, and re-apply skips files that are already done.
- [System update fails halfway] → Its steps are keyed by dbversion and re-runnable; recovery points to retrying it instead of rolling back files.
- [Recovery script left behind when it cannot be deleted] → Admin notice with the exact file name; the script refuses to act outside an active, unexpired run.
- [Administrator loses the recovery link while the site is broken] → File name and expiry are in `state.json` in the trust path; the token can be reset by writing a new hash there over FTP; `backup/` can be copied back by hand.
- [Two-hour expiry passes before a problem is noticed] → Recovery through the trust path stays possible; the short window limits how long an unstable site exposes a recovery entry point.
- [Line-ending normalization hides a real change that only differs in line endings] → Acceptable: such a file behaves identically.
- [Bundled non-system modules changed by the patch] → The finish page lists modules whose version on disk is newer than the installed one, with a link to Modules admin.

## Migration Plan

No data migration. The first patch that can be applied this way is one built from a release that already contains this feature, because applying runs the code of the version installed now. Sites on older versions update once manually (FTP or full package) to a version with this feature.
