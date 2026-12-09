## Purpose

Lets a webmaster update an ImpressCMS site by uploading a patch package in the admin area, with the patch verified against the site before anything changes, the system module update run automatically, and a way to recover the site when applying fails.

## ADDED Requirements

### Requirement: Only webmasters can update with a patch
The patch upload, plan, apply and finish steps SHALL only be available to users with administration rights for the system module, and every form SHALL be protected with a security token.

#### Scenario: Non-webmaster opens the page
- **WHEN** a user without system module administration rights requests any patch update step
- **THEN** access is denied and nothing is staged or changed

#### Scenario: Missing or invalid security token
- **WHEN** an upload or confirmation is posted without a valid security token
- **THEN** the request is refused and nothing is staged or changed

### Requirement: Patch update availability
The upload form SHALL only be offered when the `zip` extension is available and the trust path is writable. Otherwise the Version page SHALL explain why patch updates are unavailable. The form SHALL show the PHP upload size limits and advise making a database backup first.

#### Scenario: Zip extension missing
- **WHEN** the `zip` extension is not loaded
- **THEN** the Version page shows that patch updates are unavailable and why, and shows no upload form

### Requirement: Uploaded patches are staged outside the web root
An uploaded patch SHALL be stored in a staging area in the trust path, and all later steps SHALL read the patch only from staging. At most one patch run SHALL be in progress at a time.

#### Scenario: Upload is staged
- **WHEN** a webmaster uploads a zip file
- **THEN** the zip is stored in the trust path, not in the web root, and the plan for it is shown

#### Scenario: Run already in progress
- **WHEN** a webmaster uploads a patch while another run has not finished, been discarded or been rolled back
- **THEN** the upload is refused and the unfinished run is shown

### Requirement: Patch package is validated before anything is written
Before showing a plan, the system SHALL refuse the patch, without changing any file outside staging, when any of these hold:
- an entry path is absolute, contains `..`, or is a symbolic link;
- `PATCH-MANIFEST.json` is missing, unreadable, or has an unknown format;
- the manifest type is not `patch` (full packages are refused);
- the zip or the manifest contains a path under `install/`, `mainfile.php`, `composer.json` or `composer.lock`;
- a file in the zip is not in the manifest, or a manifest entry with a target hash has no file in the zip, or a file's hash does not match its target hash;
- the target build is lower than the installed build;
- the source build is not the installed build.

#### Scenario: Full package uploaded
- **WHEN** a zip without `PATCH-MANIFEST.json`, or with a type other than `patch`, is uploaded
- **THEN** it is refused with a message that only patch packages are accepted

#### Scenario: Zip slip attempt
- **WHEN** a zip contains an entry named `../../evil.php`
- **THEN** the patch is refused and no file outside staging is written

#### Scenario: Patch for another version
- **WHEN** the manifest's source build differs from the installed `ICMS_VERSION_BUILD`
- **THEN** the patch is refused, showing the installed version and the version the patch expects

#### Scenario: Downgrade
- **WHEN** the manifest's target build is lower than the installed build
- **THEN** the patch is refused

#### Scenario: Corrupt package
- **WHEN** a file in the zip does not match its target hash in the manifest
- **THEN** the patch is refused as corrupt

### Requirement: Locally modified files block the patch
For every manifest entry, the system SHALL compare the file on disk with the entry's hashes, normalizing line endings for text files. A file matching the source hash, or absent when the source hash is null, SHALL be applied. A file already matching the target hash, or absent when the target hash is null, SHALL be skipped as already applied. Any other file is locally modified, and then the whole patch SHALL be blocked, listing every locally modified file.

#### Scenario: Customized core file
- **WHEN** a file the patch modifies has content matching neither its source nor its target hash
- **THEN** the patch is blocked, the file is listed as locally modified, and no file is changed

#### Scenario: Customized file that the patch deletes
- **WHEN** a file the patch deletes has content not matching its source hash
- **THEN** the patch is blocked and the file is listed as locally modified

#### Scenario: Re-applying a partly applied patch
- **WHEN** some files already have their target content and the others their source content
- **THEN** the already applied files are skipped and the rest are applied

#### Scenario: CRLF line endings on the server
- **WHEN** a text file on disk differs from the source revision only in CRLF versus LF line endings
- **THEN** it is treated as matching the source hash

### Requirement: Writability is checked before applying
The system SHALL check that every file to be replaced or deleted, its directory, and every directory to be created are writable, and SHALL NOT offer to apply the patch when any is not, listing the paths.

#### Scenario: Read-only file
- **WHEN** a file the patch modifies is not writable by PHP
- **THEN** the plan lists it and no apply button is shown

### Requirement: Plan is confirmed before applying
After validation, the system SHALL show the source and target version and the files that will be added, modified, deleted and skipped, and SHALL only apply the patch after the webmaster confirms. A webmaster SHALL be able to discard a staged patch.

#### Scenario: Webmaster discards the patch
- **WHEN** the webmaster discards a staged patch
- **THEN** the staged files are removed and no site file was changed

### Requirement: Files are replaced only after all new content is in place
On confirmation, the system SHALL write and verify the new content of every file and back up every file that will be replaced or deleted in the trust path before replacing or deleting any site file. Replacements SHALL be atomic per file. The site SHALL be closed to non-admin visitors from the moment files are replaced until the run is finished or rolled back, and then returned to its previous open or closed state. Directories left empty by deletions SHALL be removed.

#### Scenario: Writing new content fails
- **WHEN** writing or verifying the new content of any file fails
- **THEN** no site file has been replaced or deleted, temporary files are removed, and the error is shown

#### Scenario: Visitors during the update
- **WHEN** a non-admin visitor opens the site while the run is between replacing files and finishing
- **THEN** the site-closed page is shown

### Requirement: System module update runs automatically
After the files are replaced, the system SHALL run the system module update in a new request, without asking for another confirmation, and then finish the run. The finish page SHALL list bundled modules whose version on disk is newer than the installed version, with a link to update them.

#### Scenario: Successful update
- **WHEN** all files are replaced
- **THEN** the system module update runs, the admin menu cache is rebuilt, the site is returned to its previous open or closed state, the staged patch and recovery script are removed, and the new version is shown

#### Scenario: Patch without database changes
- **WHEN** the manifest's source and target dbversion are equal
- **THEN** the system module update still runs

### Requirement: Each run provides a temporary recovery script
Before replacing any file, the system SHALL create a recovery script in the web root with a random, unguessable file name, protected by a random token that is shown once to the webmaster and stored only as a hash. The script SHALL work without loading the CMS core. It SHALL accept the token only in a POST request.

#### Scenario: Recovery link shown
- **WHEN** the webmaster confirms the plan
- **THEN** the recovery URL and token are shown, with the advice to keep them until the update is finished

#### Scenario: Wrong token
- **WHEN** the recovery script receives a wrong or missing token
- **THEN** it takes no action

### Requirement: Recovery actions depend on the run phase
While files are being replaced or have been replaced and the system update has not started, the recovery script SHALL offer to roll back the files and to re-apply the patch. Once the system update has started, it SHALL NOT offer a file rollback, and SHALL instead offer to retry the system update and explain manual recovery. A rollback SHALL restore every backed-up file, delete every file the run added, and restore the site's previous open or closed state.

#### Scenario: Site broken after the swap
- **WHEN** the run's files are replaced, the system update has not started, and the site no longer loads
- **THEN** the webmaster can roll back with the recovery script and the site has its previous files again

#### Scenario: Process killed during the swap
- **WHEN** the run stopped while replacing files
- **THEN** the recovery script offers rollback and re-apply, and re-apply completes the remaining files

#### Scenario: System update failed halfway
- **WHEN** the system update started but did not finish
- **THEN** the recovery script offers no file rollback and links to retrying the system update

### Requirement: Recovery script expires and is removed
The recovery script and token SHALL expire two hours after the run starts replacing files. When the run is finished, discarded or rolled back, the recovery script SHALL be deleted. A request to an expired script, or to a script without an active run, SHALL delete the script and return a not-found response. The backups and run state in the trust path SHALL be kept after expiry.

#### Scenario: Expired script
- **WHEN** the recovery script is requested more than two hours after the run started replacing files
- **THEN** the script deletes itself and returns not found, and the backup remains in the trust path

#### Scenario: Finished run
- **WHEN** the run is finished
- **THEN** the recovery script no longer exists in the web root

### Requirement: Unfinished runs are shown in the admin area
While a run is staged, in progress, or left with a recovery script that could not be deleted, every admin page SHALL show a notice for webmasters with the actions available for that run.

#### Scenario: Webmaster left after the swap
- **WHEN** a run's files were replaced but the run was not finished
- **THEN** admin pages show a notice with a link to finish the update

#### Scenario: Recovery script could not be deleted
- **WHEN** deleting the recovery script failed
- **THEN** admin pages show its file name and ask the webmaster to delete it
