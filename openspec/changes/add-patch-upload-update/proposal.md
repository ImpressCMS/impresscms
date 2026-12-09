## Why

Updating an ImpressCMS site today means copying files over FTP, deleting obsolete files by hand from a list, and then running the system module update from the admin area. This is slow and error-prone, and a site that was patched halfway or on top of locally modified files ends up with a mix of versions that is hard to diagnose. `bin/build-package --from` already produces a zip with only the files that changed between two versions; administrators should be able to apply such a patch from the admin area, safely and with a way back when something goes wrong.

## What Changes

- `bin/build-package --from` adds a `PATCH-MANIFEST.json` to the patch zip. It records the source and target version (name, build, dbversion, commit) and, per file, the SHA-256 of the file before and after the patch. `DELETED-FILES.txt` stays for manual updates; the manifest is authoritative.
- `bin/build-package --from` leaves `install/` and `mainfile.php` out of the patch, and refuses to build a patch when `composer.json` or `composer.lock` changed in the range (dependency changes need a full release).
- A new `bin/build-patches` builds the patches for a release from git tags. For a target tag it builds one patch from every earlier tag in the same MAJOR.MINOR series, by calling `bin/build-package --from=<tag> --to=<target>`. Without `--to` the target is the highest final release tag. Pre-release tags (alpha, beta, rc) are used as sources only with `--include-prereleases`, or automatically when the target itself is a pre-release. A series never gets patches from the previous series (2.0.x → 2.1 needs the full package); the script says why when it builds no patch.
- A new form on the System Admin > Version page lets a webmaster upload a patch zip. The upload is stored in a staging area in the trust path; applying the patch only reads from staging, so other sources (such as automatic discovery of published patches) can be added later without changing how patches are applied.
- Before anything is written, the patch is validated: safe paths, a valid manifest, only patches (full packages are refused), no `install/`, `mainfile.php` or Composer files, no downgrade, a matching installed build, and every file on disk must match its expected pre-patch hash. Any locally modified file blocks the whole patch. The administrator sees the plan and confirms.
- Applying writes all new files next to the originals first, backs up the originals in the trust path, and then swaps them in with `rename()`. Re-applying the same patch is safe: files that already have their target content are skipped.
- After the files are in place, the system module update runs automatically in a new request.
- Each run creates a temporary, token-protected recovery script in the web root with a random file name. It works without loading the CMS and can roll back the files, re-apply the patch, or re-run the system update. It expires two hours after the run starts and is removed when the update is done. The backup in the trust path stays available for manual recovery over FTP.

## Capabilities

### New Capabilities
- `patch-package-build`: building a patch package with `bin/build-package`, including the patch manifest and the files and changes a patch may not contain.
- `patch-update`: uploading, staging, validating and applying a patch package from the admin area, running the system update afterwards, and recovering a site when applying fails.

### Modified Capabilities
<!-- none: openspec/specs/ has no existing capabilities -->

## Impact

- **Tooling**: `bin/build-package` (manifest, exclusions, Composer check); new `bin/build-patches` (patches for a release from git tags). Both scripts run on PHP 7.4 or later, the same minimum as ImpressCMS 2.1.
- **Code**: new patch classes under `libraries/Icms/Patch/` (manifest reader, staging, inspector, applier, recovery script template); changes to `modules/system/admin/version/` (upload form, plan and confirm steps) and its template and language files; a notice in the admin area for an unfinished patch run.
- **Filesystem**: new `var/patch/` directory in the trust path for staging, backups and run state. The web root and the files a patch touches must be writable by PHP for the update to be offered.
- **Security**: webmaster-only, CSRF-protected upload; applying a patch executes uploaded PHP by design. The recovery script is the only file a run adds to the web root, and only for the duration of the run (at most two hours).
- **Database**: none beyond what the system module update of the target version does. No database backup is made; administrators are told to make one first.
- **Out of scope**: automatic discovery or download of patches, signed patches, full-package uploads, database rollback, and attaching the built patches to GitHub releases automatically.
