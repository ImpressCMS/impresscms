## Purpose

Defines what a patch package built with `bin/build-package --from` contains, so that a site can verify whether the patch fits it before applying it.

## ADDED Requirements

### Requirement: Patch package contains a manifest
A package built with `--from` SHALL contain a `PATCH-MANIFEST.json` file in the root of the zip. The manifest SHALL contain a format number, the type `patch`, the creation time, and for both the source and the target revision the version name, build number, system dbversion and commit, as defined in `include/version.php` of that revision.

#### Scenario: Patch between two revisions
- **WHEN** a maintainer runs `bin/build-package --from=<A> --to=<B>` and files changed between A and B
- **THEN** the zip contains `PATCH-MANIFEST.json` with `"type": "patch"`, the version name, build, dbversion and commit of A under `from`, and those of B under `to`

#### Scenario: Full package
- **WHEN** a maintainer runs `bin/build-package` without `--from`
- **THEN** the zip contains no `PATCH-MANIFEST.json`

### Requirement: Manifest lists every touched file with its hashes
The manifest SHALL list every file the patch adds, modifies or deletes, relative to `htdocs/`. Each entry SHALL contain the SHA-256 of the file in the target revision (null when the file is deleted), the SHA-256 of the file in the source revision (null when the file is added), and whether the file is a text file. For text files, both hashes SHALL be computed over the content with CRLF line endings replaced by LF.

#### Scenario: Modified file
- **WHEN** a file exists in both revisions with different content
- **THEN** its entry has both hashes and the file is in the zip with the target content

#### Scenario: Added file
- **WHEN** a file exists only in the target revision
- **THEN** its entry has a target hash, a null source hash, and the file is in the zip

#### Scenario: Deleted file
- **WHEN** a file exists only in the source revision
- **THEN** its entry has a null target hash and a source hash, the file is not in the zip, and its path is listed in `DELETED-FILES.txt`

#### Scenario: Hash matches the packaged bytes
- **WHEN** the SHA-256 of a packaged file is computed (with line endings normalized for text files)
- **THEN** it equals the target hash in the manifest

### Requirement: Patch excludes installer and site configuration
A patch package SHALL NOT contain or list any path under `install/` or the file `mainfile.php`, whether changed, added or deleted in the range.

#### Scenario: Installer changed in the range
- **WHEN** files under `htdocs/install/` changed between the source and target revision
- **THEN** none of them are in the zip, the manifest or `DELETED-FILES.txt`, and the other changes are packaged

#### Scenario: Only excluded files changed
- **WHEN** the only changes in the range are under `install/` or to `mainfile.php`
- **THEN** no package is written and the command exits with an error saying no files changed

### Requirement: Patch refuses dependency changes
The build SHALL fail without writing a package when `htdocs/composer.json` or `htdocs/composer.lock` differs between the source and target revision.

#### Scenario: Composer lock file changed
- **WHEN** `htdocs/composer.lock` changed between the source and target revision
- **THEN** the command exits with an error that dependency changes need a full release, and no zip is written

### Requirement: Patches for a release built from git tags
`bin/build-patches` SHALL build, for a target tag, one patch package from every earlier tag in the same MAJOR.MINOR series, by running `bin/build-package --from=<source tag> --to=<target tag>` with the same PHP binary. A version tag SHALL be a tag named `[v]MAJOR.MINOR.PATCH`, optionally followed by a pre-release suffix `alpha`, `beta` or `rc` (separated by `-`, `_` or `.`, optionally numbered); a tag with such a suffix is a pre-release, any other version tag is a final release. Tags that are not version tags SHALL be ignored. Tags SHALL be ordered by version, with a pre-release before the final release of the same version.

Without `--to`, the target SHALL be the highest final release tag. An explicit `--to` MAY name a pre-release. Source tags SHALL be the final release tags of the target's series below the target; pre-release tags of that series below the target SHALL also be sources when `--include-prereleases` is given or when the target is a pre-release. Tags of another series SHALL never be sources.

Each patch SHALL be written to `var/dist/patches/<target tag>/impresscms-<source tag>-to-<target tag>.zip`, or to the directory given with `--output-dir`. The command SHALL print a summary of the patches built and skipped, with the reason for each skipped one, in English. It SHALL exit with an error when the target is not a version tag or when a build fails for another reason than a skip.

#### Scenario: Final release with earlier releases in its series
- **WHEN** the tags `v2.0.0` to `v2.0.5` exist with pre-releases between them, and a maintainer runs `bin/build-patches --to=v2.0.5`
- **THEN** five patches are written to `var/dist/patches/v2.0.5/`, from `v2.0.0`, `v2.0.1`, `v2.0.2`, `v2.0.3` and `v2.0.4`, and none from `1.x` or pre-release tags

#### Scenario: Default target
- **WHEN** a maintainer runs `bin/build-patches` without `--to`
- **THEN** the target is the highest final release tag, even when a higher pre-release tag exists

#### Scenario: Pre-releases included on request
- **WHEN** a maintainer runs `bin/build-patches --to=v2.0.5 --include-prereleases`
- **THEN** patches are also built from the pre-release tags of the 2.0 series below `v2.0.5`, such as `v2.0.5_alpha`

#### Scenario: Pre-release target
- **WHEN** the tags `v2.1.0_beta_1` and `v2.1.0_beta_2` exist and a maintainer runs `bin/build-patches --to=v2.1.0_beta_2`
- **THEN** one patch is built, from `v2.1.0_beta_1`, without needing `--include-prereleases`

#### Scenario: First tag of a series
- **WHEN** the target is the first tag of its series, for example `v2.1.0_beta_1` after `v2.0.5`
- **THEN** no patch is built, the command explains that there is no earlier tag in the 2.1 series and that sites on another series need the full package, and it exits successfully

#### Scenario: Dependency change in one range
- **WHEN** `htdocs/composer.json` or `htdocs/composer.lock` differs between one source tag and the target
- **THEN** that patch is skipped with the reason that dependency changes need the full package, the other patches are built, and the command exits successfully

#### Scenario: Unknown target
- **WHEN** a maintainer runs `bin/build-patches --to=<name>` and `<name>` is not a version tag
- **THEN** the command exits with an error and writes no patch

### Requirement: Build scripts run on the supported PHP versions
`bin/build-package` and `bin/build-patches` SHALL run on PHP 7.4 and later, and SHALL build the same package on every supported PHP version.

#### Scenario: Building on PHP 7.4
- **WHEN** a maintainer runs `bin/build-package --from=<ref> --to=<ref>` or `bin/build-patches` with PHP 7.4
- **THEN** the packages have the same files and the same manifest as when built with PHP 8, apart from the creation time
