## 1. Patch package build

- [x] 1.1 In `bin/build-package`, drop `install/` paths and `mainfile.php` from the `--from` diff (changed and deleted) before packaging; keep the "no files changed" error when nothing is left
- [x] 1.2 Fail without writing a zip when `htdocs/composer.json` or `htdocs/composer.lock` differs between `--from` and `--to`
- [x] 1.3 Read version name, build and dbversion from `include/version.php` at both revisions (`git show <rev>:htdocs/include/version.php`)
- [x] 1.4 Detect text files (git's text detection or no NUL bytes) and compute SHA-256 with CRLF normalized to LF for text files, raw for binary files; source hashes from `git show <from>:<path>`, target hashes from the packaged bytes
- [x] 1.5 Write `PATCH-MANIFEST.json` (`format` 1, `type` patch, `created`, `from`, `to`, `files`) to the zip root; keep `DELETED-FILES.txt`
- [x] 1.6 Verify by building a patch between two known commits: manifest contents, exclusions, Composer refusal, and that every packaged file matches its target hash

## 2. Patch library (no CMS dependencies)

- [x] 2.1 Add `libraries/Icms/Patch/` with a hasher shared with the build rules (text normalization) and a manifest reader that validates format, type and entries
- [x] 2.2 Add the staging store: `<trust path>/var/patch/<run-id>/` with `patch.zip`, `state.json` (with its own `format`), `backup/`, `lib/`; a lock so only one non-final run exists; discard and cleanup
- [x] 2.3 Add the package validator: safe entry paths (no absolute, `..` or symlinks), forbidden paths, zip entries versus manifest, target hashes of zip entries, build rules against `ICMS_VERSION_BUILD`
- [x] 2.4 Add the inspector that classifies each manifest entry as apply / already applied / locally modified, and the writability and free-space preflight; produce a plan object
- [x] 2.5 Add the applier: write and verify `.icms-new` files, back up originals, record added files, swap with `rename()`, delete files and empty directories, invalidate opcache, update the phase in `state.json` before and after each step
- [x] 2.6 Add rollback (restore `backup/`, delete added files) and re-apply (inspector + applier, skipping already applied files)
- [x] 2.7 Unit tests in `htdocs/tests/Unit/` for manifest reading, path safety, each validation refusal, entry classification (incl. CRLF), apply, re-apply after a partial swap, and rollback, using temporary directories

## 3. Recovery script

- [x] 3.1 Add the template `libraries/Icms/Patch/recovery-script.txt` (not `.php.dist`: multi-extension handlers could execute it): sets `$xoopsOption['nocommon']`, includes `mainfile.php`, loads only `var/patch/<run-id>/lib/`, POST token form, actions per phase, self-delete and 404 when expired or no active run
- [x] 3.2 On entering `prepared`: copy the patch library to `lib/`, generate the random file name and token, store the token hash, file name and `expires` (start + 2 h) in `state.json`, write the script into the web root
- [x] 3.3 Site closed setting: store the previous `closesite` value, close the site before the swap, restore it on finish and on rollback (the recovery script restores it through a direct database query)
- [x] 3.4 Tests for token check, phase-dependent actions, expiry and self-deletion

## 4. Admin UI on System Admin > Version

- [x] 4.1 Availability check (zip extension, writable trust path) and upload form with PHP upload limits and the database backup advice; webmaster-only and security token on every form
- [x] 4.2 Upload source: move the uploaded zip into staging and create the run (the only source-specific code)
- [x] 4.3 Plan page: versions, files to add/modify/delete/skip, blocking problems (refusal reasons, locally modified files, unwritable paths), confirm and discard buttons
- [x] 4.4 Apply step: run the applier, show the recovery URL and token once, then redirect to the finish step
- [x] 4.5 Finish step (new request): run `icms_module_update('system')` without confirmation, rebuild the admin menu cache, restore the site setting, delete the recovery script and staged zip, mark the run done; list bundled modules with a newer version on disk
- [x] 4.6 Admin notice on every admin page for an unfinished run or a recovery script that could not be deleted
- [x] 4.7 Templates and language constants (English) for all new pages and messages

## 5. Documentation and verification

- [x] 5.1 Document building patches (maintainers) and applying them, recovery, expiry and manual FTP recovery from `backup/` (administrators) in `docs/` and `upgrade/UPGRADE.md`
- [x] 5.2 End-to-end check on a local install: build a patch between two commits, upload, apply, confirm the system update ran; then simulate a failure after the swap and roll back with the recovery script
- [x] 5.3 Check refusals end to end: full package, patch for another build, locally modified file, read-only file

## 6. Patches from git tags

- [x] 6.1 Add `bin/build-patches` with `--to`, `--include-prereleases` and `--output-dir`: list the tags, parse version tags (final and pre-release), order them with `version_compare`, pick the target (default: highest final release) and the source tags of its series
- [x] 6.2 Per source tag: skip with an English reason when the Composer files changed or only excluded paths changed (`git diff`), otherwise run `bin/build-package --from --to --output` with `PHP_BINARY`; print an English summary of built and skipped patches, explain when there is no earlier tag in the series, and exit with an error for an unknown target or a failed build
- [x] 6.3 Verify against the repository's tags: default target, `--to=v2.0.5` with and without `--include-prereleases`, a pre-release target and the first tag of a series (with temporary tags), an unknown tag, and that each manifest's `from` and `to` commits match the tags
- [x] 6.4 Document `bin/build-patches` in English in `README.md` and `docs/patch-updates.md`, including why 2.0.x sites need the full package to reach 2.1

## 7. PHP 7.4 compatibility

- [x] 7.1 Replace the PHP 8 functions in `bin/build-package` (`str_starts_with`) with PHP 7.4 equivalents
- [x] 7.2 Verify on PHP 7.4 and PHP 8: lint both scripts, build v2.0.4 → v2.0.5 with each version and compare file lists and manifests (apart from `created`), and run `bin/build-patches` on PHP 7.4
- [x] 7.3 Change "both scripts need PHP 8" in `README.md` to PHP 7.4 or later
