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
// Added in ImpressCMS 2.0.7
define('_AM_VERSION_UPGRADE_BUTTON', 'Upgrade now');
define('_AM_VERSION_UPGRADE_CONFIRM', 'This replaces the core files of your site. Did you make a backup of your files and database?');
define('_AM_VERSION_UPGRADE_BACKUP', 'Make a backup of your files and database first.');
define('_AM_VERSION_UPGRADE_NO_PACKAGE', 'There is no automatic upgrade package for your version. Please upgrade manually.');
define('_AM_VERSION_UPGRADE_SUCCESS', 'ImpressCMS is upgraded:');
define('_AM_VERSION_UPGRADE_NEXT', 'Update the System module now to finish the upgrade. This also clears the cache of the site. Clear the cache of your browser afterwards.');
define('_AM_VERSION_UPGRADE_UPDATE_SYSTEM', 'Update the System module');
define('_AM_VERSION_UPGRADE_PROTECTOR_UPDATED', 'The files of Protector were updated too.');
define('_AM_VERSION_UPGRADE_UPDATE_PROTECTOR', 'Update the Protector module');
define('_AM_VERSION_UPGRADE_PROTECTOR_SKIPPED', 'Protector was NOT updated. The new release contains an update for it, but the Protector on this site is not the version that belongs to your previous ImpressCMS version, or that could not be checked. Please update it manually with the full package: copy install/modules/protector/root/ to your web root and install/modules/protector/trust_path/ to your trust path.');
define('_AM_VERSION_UPGRADE_NOT_REMOVED', 'These files are no longer used, but could not be deleted. Please delete them manually:');
define('_AM_VERSION_UPGRADE_FAILED', 'The upgrade failed.');
define('_AM_VERSION_UPGRADE_COPIED', 'These files were already replaced:');
define('_AM_VERSION_UPGRADE_ERR_TOKEN', 'The security token is missing or expired. Please try again.');
define('_AM_VERSION_UPGRADE_ERR_EXTENSION', 'The PHP extensions zip and curl are required for the upgrade.');
define('_AM_VERSION_UPGRADE_ERR_WORKPATH', 'This folder or file in the trust path is not writable:');
define('_AM_VERSION_UPGRADE_ERR_DOWNLOAD', 'The upgrade package could not be downloaded:');
define('_AM_VERSION_UPGRADE_ERR_CHECKSUM', 'The downloaded package is incomplete or damaged.');
define('_AM_VERSION_UPGRADE_ERR_ZIP', 'The upgrade package could not be opened or extracted.');
define('_AM_VERSION_UPGRADE_ERR_UNSAFE', 'The upgrade package contains an unsafe path:');
define('_AM_VERSION_UPGRADE_ERR_CONTENT', 'The upgrade package does not contain the expected version.');
define('_AM_VERSION_UPGRADE_ERR_WRITE', 'Not writable:');
?>