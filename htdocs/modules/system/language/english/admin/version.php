<?php
// $Id: version.php 12227 2013-07-19 08:07:21Z fiammy $
//%%%%%%	Admin Module Name  Version 	%%%%%
if (!defined('_AM_DBUPDATED')) {define("_AM_DBUPDATED","Database Updated Successfully!");}
define("_AM_VERSION_TITLE", 'ImpressCMS Version Checker');
define("_AM_VERSION_NO_UPDATE", 'You are running the latest version of ImpressCMS !');
define("_AM_VERSION_UPDATE_NEEDED", 'There is a new version of ImpressCMS ! The ImpressCMS Project strongly recommends always using the latest release.');
define("_AM_VERSION_MOREINFO", 'Click on the following link to get more information on the latest release: ');

define("_AM_VERSION_CHECK_RSSDATA_EMPTY", 'No information was available to check for an updated release.');
define("_AM_VERSION_CHANGELOG", 'Changelog');
define("_AM_VERSION_WARNING", 'Warning');
define("_AM_VERSION_WARNING_NOT_A_FINAL", 'Please note that you are currently running a "Final" version of ImpressCMS and the proposed updated release is not a "Final" release. All releases other then "Final" should not be used on a production environment. If your install of ImpressCMS is running on a production environment, we recommend you wait for a final release. More info can be found: <a href="https://www.impresscms.org/modules/simplywiki/index.php?page=Final_release">here</a>.');

define("_AM_VERSION_YOUR_VERSION", 'Your ImpressCMS Version:');
define("_AM_VERSION_LATEST_VERSION", 'Latest ImpressCMS Version:');
// Added in ImpressCMS 1.2
define("_AM_VERSION_OP_SYSTEM", 'Server\'s Operating System:');
define("_AM_VERSION_MYSQL_SYSTEM", 'Your Database Version:');
define("_AM_VERSION_PHP_SYSTEM", 'Your PHP Version:');
define("_AM_VERSION_API_SYSTEM", 'Your API name:');
define("_AM_VERSION_SYSTEM_INFO", 'Click here to view your System information');

// Added in ImpressCMS 2.1: updating with a patch package
define("_AM_PATCH_TITLE", 'Update with a patch');
define("_AM_PATCH_INTRO", 'Upload a patch package (made with bin/build-package --from) to update this site. Only the files that changed between the two versions are replaced, after checking that every one of them is unchanged on this site. The system module update runs automatically afterwards.');
define("_AM_PATCH_LINK", 'Update this site with a patch package');
define("_AM_PATCH_INSTALLED", 'Installed version: %s (build %s)');
define("_AM_PATCH_VERSIONS", 'Patch from %s (build %s) to %s (build %s)');
define("_AM_PATCH_UNAVAILABLE", 'Patch updates are not available on this server:');
define("_AM_PATCH_NO_ZIP", 'the PHP zip extension is not loaded.');
define("_AM_PATCH_NO_UPLOADS", 'file uploads are disabled in PHP (file_uploads).');
define("_AM_PATCH_NO_STAGING", 'the folder %s in the trust path cannot be created or is not writable.');
define("_AM_PATCH_BACKUP_ADVICE", 'Make a backup of your database before you apply a patch. The files that are replaced or deleted are backed up automatically, the database is not.');
define("_AM_PATCH_FILE", 'Patch package (.zip):');
define("_AM_PATCH_LIMITS", 'Largest file you can upload: %s (upload_max_filesize) and %s (post_max_size).');
define("_AM_PATCH_UPLOAD", 'Upload and check');
define("_AM_PATCH_UPLOAD_ERROR", 'The upload failed (PHP upload error %s).');
define("_AM_PATCH_UPLOADED", 'The patch was uploaded and checked.');
define("_AM_PATCH_REFUSED", 'This package cannot be used:');
define("_AM_PATCH_BLOCKED", 'The patch cannot be applied:');
define("_AM_PATCH_BACK", 'Back');
define("_AM_PATCH_NO_RUN", 'There is no patch update in progress.');
define("_AM_PATCH_ADD", 'Files to add');
define("_AM_PATCH_MODIFY", 'Files to replace');
define("_AM_PATCH_DELETE", 'Files to delete');
define("_AM_PATCH_SKIP", 'Files that are already up to date');
define("_AM_PATCH_CONFIRM", 'Prepare the update');
define("_AM_PATCH_DISCARD", 'Discard the patch');
define("_AM_PATCH_START", 'Start the update');
define("_AM_PATCH_FINISH", 'Finish the update');
define("_AM_PATCH_RETRY_FINISH", 'Run the system module update again');
define("_AM_PATCH_ROLLBACK", 'Roll back the files');
define("_AM_PATCH_ROLLBACK_CONFIRM", 'Put back the files as they were before the patch?');
define("_AM_PATCH_REAPPLY", 'Apply the rest of the patch');
define("_AM_PATCH_CONTINUE", 'Continue');
define("_AM_PATCH_PREPARED", 'All new files are written and checked, and the files that will be replaced or deleted are backed up. No site file has been changed yet.');
define("_AM_PATCH_RECOVERY_TITLE", 'Keep this recovery link and token');
define("_AM_PATCH_RECOVERY_TEXT", 'If the site stops working during the update, open the link and enter the token to roll back or re-apply the files. They are shown only once and work until %s.');
define("_AM_PATCH_RECOVERY_URL", 'Recovery link');
define("_AM_PATCH_RECOVERY_TOKEN", 'Token');
define("_AM_PATCH_START_TEXT", 'Starting the update closes the site for visitors, replaces the files and then runs the system module update. The site is reopened when the update is finished.');
define("_AM_PATCH_SWAPPED", 'The files have been replaced. The system module update starts now; if it does not, click Continue.');
define("_AM_PATCH_SWAP_FAILED", 'Replacing the files did not complete. Open the recovery link and enter your token to roll back or re-apply the files:');
define("_AM_PATCH_DONE", 'The site is updated to %s.');
define("_AM_PATCH_MODULES", 'These modules have a newer version on disk. Update them in Modules administration:');
define("_AM_PATCH_UPDATE_LOG", 'System module update messages');
define("_AM_PATCH_DISCARDED", 'The patch was discarded. No site file was changed.');
define("_AM_PATCH_ROLLED_BACK", 'The files were rolled back to the version before the patch.');
define("_AM_PATCH_SITE_NOT_RESTORED", 'The site could not be reopened automatically: check "Turn your site off?" in Preferences > General Settings.');
define("_AM_PATCH_LAST_ERROR", 'Last error: %s');
define("_AM_PATCH_STATE_PREPARED", 'A patch is prepared but the update has not started. No site file has been changed yet.');
define("_AM_PATCH_STATE_SWAPPING", 'Replacing the files did not complete. Apply the rest of the patch, or roll back the files.');
define("_AM_PATCH_STATE_FILES_APPLIED", 'The files are replaced, but the system module update has not run yet.');
define("_AM_PATCH_STATE_DB_UPDATING", 'The system module update did not complete. Run it again.');
define("_AM_PATCH_NOTICE", 'A patch update is not finished.');
define("_AM_PATCH_NOTICE_LINK", 'Open the patch update');
define("_AM_PATCH_NOTICE_LEFTOVER", 'The patch recovery script %s could not be deleted. Delete it from the root folder of the site.');
define("_AM_PATCH_ERR_NOT_A_ZIP", 'The file is not a valid zip archive.');
define("_AM_PATCH_ERR_UNSAFE_PATH", 'The package contains an unsafe path: %s');
define("_AM_PATCH_ERR_SYMLINK", 'The package contains a symbolic link: %s');
define("_AM_PATCH_ERR_NOT_A_PATCH", 'Only patch packages (with PATCH-MANIFEST.json) are accepted. Full packages have to be installed by hand.');
define("_AM_PATCH_ERR_BAD_MANIFEST", 'PATCH-MANIFEST.json is invalid: %s');
define("_AM_PATCH_ERR_UNKNOWN_FORMAT", 'PATCH-MANIFEST.json has a format this version does not know: %s');
define("_AM_PATCH_ERR_FORBIDDEN_PATH", 'A patch may not contain %s');
define("_AM_PATCH_ERR_UNLISTED_FILE", 'The package contains a file that is not in the manifest: %s');
define("_AM_PATCH_ERR_MISSING_FILE", 'A file listed in the manifest is missing from the package: %s');
define("_AM_PATCH_ERR_CORRUPT_FILE", 'A file in the package does not match its checksum: %s');
define("_AM_PATCH_ERR_DOWNGRADE", 'The patch would downgrade build %s to build %s.');
define("_AM_PATCH_ERR_WRONG_VERSION", 'This site runs build %s, but the patch is for build %s (%s).');
define("_AM_PATCH_ERR_RUN_ACTIVE", 'Another patch update is in progress (%s).');
define("_AM_PATCH_ERR_LOCALLY_MODIFIED", 'Changed on this site: %s');
define("_AM_PATCH_ERR_NOT_WRITABLE", 'Not writable: %s');
define("_AM_PATCH_ERR_DISK_SPACE", 'Not enough free disk space in %s.');
define("_AM_PATCH_ERR_WRONG_PHASE", 'This is not possible while the update is in phase %s.');
define("_AM_PATCH_ERR_IO_ERROR", 'A file operation failed: %s');
?>