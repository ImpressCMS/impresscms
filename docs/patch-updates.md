# Updating a site with a patch package

From ImpressCMS 2.1 a site can be updated from the admin area with a *patch package*: a zip that holds only the files that changed between two versions. The site checks the package, replaces the files and runs the system module update. You don't have to copy files by FTP or open the upgrade wizard.

A patch only works on the exact version it was built from. For a larger jump, or for a site that has been changed by hand, use the full package and the steps in `upgrade/UPGRADE.md`.

## For maintainers: building a patch

```bash
php bin/build-package --from=<old ref> --to=<new ref>
```

For example `php bin/build-package --from=v2.1.0 --to=v2.1.1`. The zip contains:

- every file added or modified between the two revisions, with the contents of `htdocs/` in the root of the zip;
- `DELETED-FILES.txt`, the files deleted in that range;
- `PATCH-MANIFEST.json`, which the site uses to check the patch.

The manifest records the version, build, database version and commit of both revisions. For every file it records the SHA-256 hash of the new content and of the old content. A new file has no old hash, and a deleted file has no new hash. Text files are hashed with Windows line endings (CRLF) turned into LF, so a site that was uploaded by FTP in text mode still matches. A file counts as text when its first 8000 bytes contain no NUL byte.

What the script leaves out or refuses:

- `mainfile.php` and the `install/` folder are never part of a patch. The `tests/` folder is left out of every package.
- When `htdocs/composer.json` or `htdocs/composer.lock` changed in the range, the script stops. The libraries in `vendor/` live in the trust path and are not updated by a patch, so such a release needs the full package.
- A patch that only deletes files is allowed.

The site refuses a patch whose *from* build differs from its own installed build, so build one patch per supported starting version. A release that changes the build number (`ICMS_VERSION_BUILD` in `htdocs/include/version.php`) makes the previous patches unusable for sites already on the new build, which is what you want.

### All patches of a release from the git tags

`bin/build-patches` builds that set of patches in one go:

```bash
php bin/build-patches [--to=<tag>] [--include-prereleases] [--output-dir=<dir>]
```

For the target tag it builds one patch from every earlier tag in the same MAJOR.MINOR series, with `bin/build-package --from=<tag> --to=<target>`. For example, `php bin/build-patches --to=v2.0.5` writes `impresscms-v2.0.0-to-v2.0.5.zip` up to `impresscms-v2.0.4-to-v2.0.5.zip` to `var/dist/patches/v2.0.5/`.

- Version tags are named `[v]MAJOR.MINOR.PATCH`, optionally followed by `alpha`, `beta` or `rc` (separated by `-`, `_` or `.`, optionally numbered), such as `v2.0.5`, `v2.0.5_alpha` or `v2.1.0_beta_2`. Other tags are ignored.
- Without `--to`, the target is the highest final release tag. `--to` may also name a pre-release.
- By default only final releases are used as the starting version. `--include-prereleases` adds the pre-releases of the series. When the target itself is a pre-release, the earlier pre-releases of its series are always included, so `--to=v2.1.0_beta_2` builds the patch from `v2.1.0_beta_1`.
- A range in which `composer.json` or `composer.lock` changed, or in which only `install/`, `mainfile.php` or `tests/` changed, is skipped with the reason. The other patches are still built.
- The script prints which patches it built and which it skipped, and exits with an error only for an unknown target or a failed build.

Tags of another series are never used. The first tag of a series, such as the first 2.1 beta, gets no patch, and the script says so: sites on 2.0.x need the full package to reach 2.1. That jump cannot be a patch anyway. ImpressCMS 2.0 has no `composer.json`, 2.1 moves the libraries to `vendor/` in the trust path, and a 2.0 site has no patch upload.

## For administrators: applying a patch

Only webmasters (members of the Webmasters group) can apply a patch. Open **System Admin > Version** and follow the link *Update this site with a patch package*. You need the PHP `zip` extension, file uploads enabled, and a trust path the web server can write to. The page shows the upload limits of the server.

**Make a backup of your database first.** The files that are replaced or deleted are backed up automatically; the database is not.

1. **Upload.** The package is stored in `<trust path>/var/patch/<run>/` and checked. A full package, a package for another build, a package that would downgrade the site, or a damaged package is refused with the reason, and removed again.
2. **Review the plan.** The page lists the files that will be added, replaced and deleted, and the files that are already up to date. The patch is blocked when a file on the site differs from both the old and the new version (*changed on this site*), or when a file or folder cannot be written. Undo the local change, fix the permissions, or discard the patch.
3. **Prepare.** All new files are written next to their targets under temporary names and checked, and the files that will be replaced or deleted are copied to `backup/`. No site file has changed yet. A recovery link and token are shown, **once**. Write them down.
4. **Start the update.** The site is closed for visitors, the files are swapped in, and in a new request the system module update runs. When it succeeds, the site is reopened (unless it was already closed before), the recovery script and the staged zip are removed, and the page lists modules that have a newer version on disk and still need their own update.

If the system module update fails, the page offers to run it again. The site stays closed until it completes.

As long as a patch is not finished, every admin page shows a notice with a link back to it. Only one patch can be in progress at a time.

## Recovery when the site breaks

Preparing a patch writes a recovery script `patch-recovery-<random>.php` in the web root. It does not need the rest of ImpressCMS to work, so it keeps working when a patched file breaks the site. Open the recovery link, enter the token, and choose:

- **Roll back the files**: put the backed-up files back, remove the added files and the folders the patch created, and reopen the site if the patch closed it.
- **Re-apply the patch**: write the patch files again, for example after an interrupted swap.
- **Discard the patch**: only before the swap started; removes the temporary files.

When the files are in place and only the system module update is left, the script links to the admin page to finish it. A rollback does not undo database changes; restore your database backup for that.

The recovery link and token **expire two hours** after the patch was prepared. An update normally takes a few minutes, and the short window limits how long a partly updated site can stay that way. The script also removes itself when the patch is finished, rolled back or discarded, or when it has expired. If it cannot remove itself, the admin pages show a notice; delete the file by hand.

## Manual recovery by FTP

If the recovery link has expired or cannot be used:

1. In `<trust path>/var/patch/`, open the folder of the latest run (the names start with the date and time).
2. `state.json` lists the files the patch added (`added`) and the folders it created (`createdDirs`).
3. Copy everything in `backup/` back over the web root, keeping the folder structure.
4. Delete the added files and, if they are empty, the created folders.
5. Delete any leftover `.icms-patch-*.tmp` files and the `patch-recovery-*.php` file in the web root.
6. If the patch closed the site, reopen it in **System Admin > Preferences > General Settings**.

The run folder can be removed afterwards.

## Notes

- The update pages post to the admin area. Like every ImpressCMS form that writes to the database, the browser has to send the `Referer` header of the site when `XOOPS_DB_CHKREF` is on; if a browser or proxy strips it, the system module update cannot save and the page stays on *run it again*.
- The temporary files never end in `.php`, so a web server cannot run them while a patch is in progress. The staging folder in the trust path gets a `.htaccess` that denies web access.
