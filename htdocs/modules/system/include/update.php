<?php
// $Id: update.php 12313 2013-09-15 21:14:35Z skenow $
// ------------------------------------------------------------------------ //
// XOOPS - PHP Content Management System //
// Copyright (c) 2000 XOOPS.org //
// <http://www.xoops.org/> //
// ------------------------------------------------------------------------ //
// This program is free software; you can redistribute it and/or modify //
// it under the terms of the GNU General Public License as published by //
// the Free Software Foundation; either version 2 of the License, or //
// (at your option) any later version. //
// //
// You may not change or alter any portion of this comment or credits //
// of supporting developers from this source code or any supporting //
// source code which is considered copyrighted (c) material of the //
// original comment or credit authors. //
// //
// This program is distributed in the hope that it will be useful, //
// but WITHOUT ANY WARRANTY; without even the implied warranty of //
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the //
// GNU General Public License for more details. //
// //
// You should have received a copy of the GNU General Public License //
// along with this program; if not, write to the Free Software //
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA 02111-1307 USA //
// ------------------------------------------------------------------------ //
// Author: Kazumi Ono (AKA onokazu) //
// URL: http://www.myweb.ne.jp/, http://www.xoops.org/, http://jp.xoops.org/ //
// Project: The XOOPS Project //
// ------------------------------------------------------------------------- //
/**
 * DataBase Update Functions
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		core
 * @since		1.0
 * @author		malanciault <marcan@impresscms.org)
 * @version		$Id: update.php 12313 2013-09-15 21:14:35Z skenow $
 */

use Icms\Db\Legacy\Factory as icms_db_legacy_Factory;

icms_loadLanguageFile("core", "databaseupdater");

// this needs to be the latest db version - and the constant must start with the module's dirname
if (is_object(icms::$module)) {
	define("SYSTEM_DB_VERSION", icms::$module->getDBVersion());
} else {
	define("SYSTEM_DB_VERSION", 52);
}

// 2.1 (dbversion 52): saves the old mimetype settings now, before the automatic IPF upgrade
// of the system tables drops system_mimetype.dirname, and defines the migration functions
include_once __DIR__ . "/update-mimetypes.php";

/**
 * Logs a warning when a file or folder that an update step removed still exists
 *
 * Removing obsolete files is not critical, so this does not stop the update.
 *
 * @param string $path absolute path of the file or folder that should be gone
 */
function system_update_verify_removed($path)
{
	if (file_exists($path)) {
		\Icms\Core\EventLog::audit(\Icms\Core\EventLog::WARNING, "upgrade.cleanup.failed", "upgrade", "failure", [
			"module" => "system",
			"file" => $path,
		]);
	}
}

/**
 * Automatic update of the system module
 *
 * @param object $module reference to the module object
 * @param int $oldversion The old version of the database
 * @param int $dbVersion The database version
 * @return mixed
 */
function xoops_module_update_system(
	&$module,
	$oldversion = null,
	$dbVersion = null
) {
	global $xoTheme;

	$from_112 = $abortUpdate = false;

	$oldversion = $module->getVar("version");
	if ($oldversion < 120) {
		$result = icms::$xoopsDB->query(
			"SELECT t1.tpl_id FROM " .
				icms::$xoopsDB->prefix("tplfile") .
				" t1, " .
				icms::$xoopsDB->prefix("tplfile") .
				" t2 WHERE t1.tpl_module = t2.tpl_module AND t1.tpl_tplset=t2.tpl_tplset AND t1.tpl_file = t2.tpl_file AND t1.tpl_id > t2.tpl_id",
		);

		$tplids = [];
		while ([$tplid] = icms::$xoopsDB->fetchRow($result)) {
			$tplids[] = $tplid;
		}

		if (count($tplids) > 0) {
			$tplfile_handler = icms::handler("icms_view_template_file");
			$duplicate_files = $tplfile_handler->getObjects(
				new icms_db_criteria_Item(
					"tpl_id",
					"(" . implode(",", $tplids) . ")",
					"IN",
				),
			);

			if (count($duplicate_files) > 0) {
				foreach (array_keys($duplicate_files) as $i) {
					$tplfile_handler->delete($duplicate_files[$i]);
				}
			}
		}
	}

	$icmsDatabaseUpdater = icms_db_legacy_Factory::getDatabaseUpdater();

	ob_start();

	$dbVersion = $module->getDBVersion();
	$newDbVersion = (int) $dbVersion;
	\Icms\Core\EventLog::audit(\Icms\Core\EventLog::INFO, "upgrade.module.started", "upgrade", "info", [
		"module" => "system",
		"from_version" => (int) $dbVersion,
		"to_version" => (int) ICMS_SYSTEM_DBVERSION,
	]);
	echo sprintf(_DATABASEUPDATER_CURRENTVER, icms_conv_nr2local($dbVersion)) .
		"<br />";
	echo "<code>" .
		sprintf(
			_DATABASEUPDATER_UPDATE_TO,
			icms_conv_nr2local(ICMS_SYSTEM_DBVERSION),
		) .
		"<br />";

	/**
	 * DEVELOPER, PLEASE NOTE !!!
	 *
	 * Everytime we add a new upgrade block here, the dbversion of the System Module will get
	 * incremented. It is very important to modify the ICMS_SYSTEM_DBVERSION accordingly
	 * in htdocs/include/version.php
	 *
	 * When we start a new major release, move all the previous version's upgrade scripts to
	 * a separate file, to minimize file size and memory usage. When creating the new file, be sure to
	 * check for the need to include earlier update files. Only check for the previous file here,
	 * cascading the checks in each file.
	 *
	 * Every release should run this once, even if only to make sure the module's version
	 * gets updated. It also clears the templates_c and cache folders.
	 */

	$CleanWritingFolders = false;

	/* check for previous release's upgrades - dbversion < this major release's initial version */
	if ($dbVersion < 46) {
		include "update-14.php";
	}

	/* The old mimetype module lists and use_extension grants were saved when this file was
	 * loaded, before the automatic IPF upgrade dropped system_mimetype.dirname (see update-mimetypes.php)
	 */
	foreach (isset($GLOBALS["icms_mimetype_upgrade_messages"]) ? $GLOBALS["icms_mimetype_upgrade_messages"] : [] as $message) {
		echo $message . "<br />";
	}

	/* Begin automatic upgrades available with IPF-compliant objects
	 * This can be done before any specific upgrade tasks are started
	 */
	$icmsDatabaseUpdater->automaticUpgrade("icms_data", ["file", "urllink"]);
	$icmsDatabaseUpdater->moduleUpgrade($module);
	// a failed table update must not advance the database version, so the next run repeats it
	if ($icmsDatabaseUpdater->hasFailures()) {
		$abortUpdate = true;
	}

	/* Begin upgrade to version 2.0.0 beta 1 */
	if (!$abortUpdate) {
		$newDbVersion = 47;
	}
	try {
		if (!$abortUpdate && $dbVersion < $newDbVersion) {
			// Remove all the legacy files that are were removed in 1.5.0
			// TODO: make a generic file removal function.
			// Remove the 'deprecated' files in the root and all OpenID related files

			$removeFolders_150 = [
				ICMS_ROOT_PATH . "/kernel",
				ICMS_ROOT_PATH . "/class",
			];

			$removeOpenIDfiles = [
				ICMS_ROOT_PATH . "/modules/system/templates/system_openid.html",
				ICMS_ROOT_PATH . "/try_auth.php",
				ICMS_ROOT_PATH . "/finish_auth.php",
				ICMS_ROOT_PATH . "/libraries/icms/auth/Openid.php",
			];
			$removeOpenIDfolders = [ICMS_ROOT_PATH . "/libraries/phpopenid"];

			// Determine if FCKeditor is in use and remove it if it is not
			//$config_handler = icms::handler('icms_config');
			$criteria = new icms_db_criteria_Compo();
			$criteria->add(
				new icms_db_criteria_Item("conf_value", "FCKeditor"),
			);
			$config = icms::$config->getConfigs($criteria);
			$confcount = count($config);

			if ($confcount == 0) {
				icms_core_Filesystem::deleteRecursive(
					ICMS_EDITOR_PATH . "/FCKeditor",
					true,
				);
			}

			// Determine if TinyMCE is in use and remove it if it is not
			$criteria = new icms_db_criteria_Compo();
			$criteria->add(new icms_db_criteria_Item("conf_value", "tinymce"));
			$config = icms::$config->getConfigs($criteria);
			$confcount = count($config);

			if ($confcount == 0) {
				icms_core_Filesystem::deleteRecursive(
					ICMS_EDITOR_PATH . "/tinymce",
					true,
				);
			}

			// first, remove the files and the folders that contain deprecated classes.
			foreach ($removeFolders_150 as $foldertoremove) {
				echo icms_core_Filesystem::deleteRecursive(
					$foldertoremove,
					true,
				) . "</br>";
				system_update_verify_removed($foldertoremove);
			}

			// Third, check if openID is configured as login method. If not, remove.
			if (!defined("ICMS_INCLUDE_OPENID")) {
				foreach ($removeOpenIDfiles as $filetoremove) {
					icms_core_Filesystem::deleteFile($filetoremove);
					system_update_verify_removed($filetoremove);
					echo "Removed " . $filetoremove . "</br>";
				}
				foreach ($removeOpenIDfolders as $foldertoremove) {
					icms_core_Filesystem::deleteRecursive(
						$foldertoremove,
						true,
					);
					system_update_verify_removed($foldertoremove);
					echo "Removed" . $foldertoremove . "</br>";
				}
			}

			/* Finish up this portion of the db update */
			if (!$abortUpdate) {
				$icmsDatabaseUpdater->updateModuleDBVersion(
					$newDbVersion,
					"system",
				);
				echo sprintf(
					_DATABASEUPDATER_UPDATE_OK,
					icms_conv_nr2local($newDbVersion),
				) . "<br />";
			}
		}
	} catch (\Throwable $e) {
		// do not continue with later steps: they would advance the database version past this failed step
		$abortUpdate = true;
		\Icms\Core\EventLog::logThrowable($e, "upgrade.step.failed", "upgrade", \Icms\Core\EventLog::ERROR, [
			"module" => "system",
			"step" => "system_db_update",
			"to_version" => (int) $newDbVersion,
		], true);
		echo $e->getMessage();
	}

	/* Begin upgrade to version 2.0.0 beta 2 */
	if (!$abortUpdate) {
		$newDbVersion = 48;
	}
	try {
		/* things specific to this release */
		if (!$abortUpdate && $dbVersion < $newDbVersion) {
			// remove old banners tables
			$tablestodrop = ["banner", "bannerclient", "bannerfinish"];
			foreach ($tablestodrop as $table) {
				$tableObj = new icms_db_legacy_updater_Table($table);
				if ($tableObj->exists()) {
					$tableObj->dropTable();
				}
			}

			// remove unused config itmes
			$itemstoremove = ["banners", "auth_openid"];
			foreach ($itemstoremove as $item) {
				$criteria = new icms_db_criteria_Compo();
				$criteria->add(new icms_db_criteria_Item("conf_name", $item));
				$config = icms::$config->getConfigs($criteria);
				if (count($config) > 0) {
					icms::$config->deleteConfig($config[0]);
				}
			}

			// remove columns from the users table
			$tabletoupdate = "users";
			$columnstoremove = ["openid", "user_viewoid"];
			$table = new icms_db_legacy_updater_Table($tabletoupdate);
			foreach ($columnstoremove as $column) {
				if ($table->fieldExists($column)) {
					$table->addDropedField($column);
				}
			}
			if ($table->getDropedFields()) {
				$table->dropFields();
			}

			// remove the content.php file if the module is not installed
			$module_handler = icms::handler("icms_module");
			$installed_mods = $module_handler->getList();

			if (!in_array("content", $installed_mods)) {
				$filetoremove = ICMS_ROOT_PATH . "/content.php";
				icms_core_Filesystem::deleteFile($filetoremove);
			}
			/* Finish up this portion of the db update */
			if (!$abortUpdate) {
				$icmsDatabaseUpdater->updateModuleDBVersion(
					$newDbVersion,
					"system",
				);
				echo sprintf(
					_DATABASEUPDATER_UPDATE_OK,
					icms_conv_nr2local($newDbVersion),
				) . "<br />";
			}
		}
	} catch (\Throwable $e) {
		// do not continue with later steps: they would advance the database version past this failed step
		$abortUpdate = true;
		\Icms\Core\EventLog::logThrowable($e, "upgrade.step.failed", "upgrade", \Icms\Core\EventLog::ERROR, [
			"module" => "system",
			"step" => "system_db_update",
			"to_version" => (int) $newDbVersion,
		], true);
		echo $e->getMessage();
	}

	/* Begin upgrade to version 2.0.4 */
	if (!$abortUpdate) $newDbVersion = 49;
	try {
		if (!$abortUpdate && $dbVersion < $newDbVersion) {
			// add the keepalive preference right after the session expiration preference, disabled on upgraded sites
			$criteria = new icms_db_criteria_Compo();
			$criteria->add(new icms_db_criteria_Item('conf_modid', 0));
			$criteria->add(new icms_db_criteria_Item('conf_name', 'session_expire'));
			$sessionExpireConfig = icms::$config->getConfigs($criteria);
			$keepaliveOrder = count($sessionExpireConfig) > 0
				? (int) $sessionExpireConfig[0]->getVar('conf_order')
				: 0;

			$icmsDatabaseUpdater->insertConfig(ICMS_CONF, 'keepalive_enable', '_MD_AM_KEEPALIVE', '0','_MD_AM_KEEPALIVEDSC', 'yesno', 'int', $keepaliveOrder);

			/* Finish up this portion of the db update */
			if (!$abortUpdate) {
				$icmsDatabaseUpdater->updateModuleDBVersion($newDbVersion, 'system');
				echo sprintf(_DATABASEUPDATER_UPDATE_OK, icms_conv_nr2local($newDbVersion)) . '<br />';
			}
		}
	}
	catch (\Throwable $e) {
		// do not continue with later steps: they would advance the database version past this failed step
		$abortUpdate = true;
		\Icms\Core\EventLog::logThrowable($e, "upgrade.step.failed", "upgrade", \Icms\Core\EventLog::ERROR, [
			"module" => "system",
			"step" => "system_db_update",
			"to_version" => (int) $newDbVersion,
		], true);
		echo $e->getMessage();
	}

	// Remember-me token table (2.0.5). Shared by step 50, which 2.0.5 sites have already run,
	// and step 51, for 2.1 betas that used dbversion 50 for the vendor move.
	$createAutologinTable = static function () {
		$table = new icms_db_legacy_updater_Table('autologin_tokens');
		if ($table->exists()) {
			return true;
		}
		$table->setStructure("`selector` char(24) NOT NULL default '',
			`validator_hash` char(64) NOT NULL default '',
			`uid` mediumint(8) unsigned NOT NULL default '0',
			`expires` int(10) unsigned NOT NULL default '0',
			`created` int(10) unsigned NOT NULL default '0',
			PRIMARY KEY (`selector`),
			KEY `uid` (`uid`),
			KEY `expires` (`expires`)");
		return (bool) $table->createTable();
	};

	/* Begin upgrade to version 2.0.5 - secure remember-me tokens */
	if (!$abortUpdate) $newDbVersion = 50;
	try {
		if (!$abortUpdate && $dbVersion < $newDbVersion) {
			if (!$createAutologinTable()) {
				$abortUpdate = TRUE;
			}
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

	// Move the vendor directory of an uploaded release from the web root into the
	// trust path. Same routine as the installer's vendor step
	// (install/page_movevendor.php): copy + verify + delete, then re-base the
	// autoloader and composer.json. A web-root vendor that differs from the
	// trust-path copy replaces it.
	//
	// include/common.php loads the web-root autoloader of this request when the
	// two copies differ, so its removal is deferred to the end of the request;
	// otherwise vendor classes that are autoloaded later on would no longer be
	// found. Returns false when the copy failed.
	$vendorMoved = false;
	$moveVendor = static function () use (&$vendorMoved) {
		$vendorMoved = true;
		$moveResult = icms_core_Filesystem::moveVendorToTrust(
			ICMS_ROOT_PATH,
			ICMS_TRUST_PATH,
			true,
		);

		if (in_array($moveResult["status"], ["ok", "skipped", "novendor"], true)) {
			echo htmlspecialchars($moveResult["message"], ENT_QUOTES) . "<br />";
			if (!empty($moveResult["warning"])) {
				echo '<span style="color:orange;">' .
					htmlspecialchars($moveResult["warning"], ENT_QUOTES) .
					"</span><br />";
			}
			return true;
		}

		// The admin has to fix this (see the manual steps of the installer)
		// and run the update again.
		echo '<span style="color:red;">' .
			"ERROR: Could not move the vendor directory to the trust path. " .
			nl2br(htmlspecialchars($moveResult["message"], ENT_QUOTES)) .
			"</span><br />";
		return false;
	};

	/* Begin upgrade to version 2.1.0 (vendor move to trust path) */
	if (!$abortUpdate) {
		$newDbVersion = 51;
	}
	try {
		if (!$abortUpdate && $dbVersion < $newDbVersion) {
			// A copy failure is fatal for this step
			if (!$moveVendor()) {
				$abortUpdate = true;
			}

			// 2.1 betas reached dbversion 50 without the remember-me token table
			if (!$abortUpdate && !$createAutologinTable()) {
				$abortUpdate = true;
			}

			/* Finish up this portion of the db update */
			if (!$abortUpdate) {
				$icmsDatabaseUpdater->updateModuleDBVersion(
					$newDbVersion,
					"system",
				);
				echo sprintf(
					_DATABASEUPDATER_UPDATE_OK,
					icms_conv_nr2local($newDbVersion),
				) . "<br />";
			}
		}
	} catch (\Throwable $e) {
		// do not continue with later steps: they would advance the database version past this failed step
		$abortUpdate = true;
		\Icms\Core\EventLog::logThrowable($e, "upgrade.step.failed", "upgrade", \Icms\Core\EventLog::ERROR, [
			"module" => "system",
			"step" => "system_db_update",
			"to_version" => (int) $newDbVersion,
		], true);
		echo $e->getMessage();
	}

	/* Begin upgrade to version 2.1.0 beta 2 (dbversion 52, one step for the whole release) */
	// Every database change of 2.1.0 beta 2 goes into this step.
	// - keepalive preference: 2.1 beta 1 used dbversion 49 for its own changes, so those
	//   sites never ran the 2.0.4 step 49 that adds keepalive_enable.
	// - upload permissions per module, context and group.
	// - online module updates: the trusted owners preference.
	if (!$abortUpdate) {
		$newDbVersion = 52;
	}
	try {
		if (!$abortUpdate && $dbVersion < $newDbVersion) {
			$criteria = new icms_db_criteria_Compo();
			$criteria->add(new icms_db_criteria_Item("conf_modid", 0));
			$criteria->add(new icms_db_criteria_Item("conf_name", "keepalive_enable"));
			if (count(icms::$config->getConfigs($criteria)) === 0) {
				// right after the session expiration preference, disabled on upgraded sites
				$criteria = new icms_db_criteria_Compo();
				$criteria->add(new icms_db_criteria_Item("conf_modid", 0));
				$criteria->add(new icms_db_criteria_Item("conf_name", "session_expire"));
				$sessionExpireConfig = icms::$config->getConfigs($criteria);
				$keepaliveOrder = count($sessionExpireConfig) > 0
					? (int) $sessionExpireConfig[0]->getVar("conf_order")
					: 0;

				$icmsDatabaseUpdater->insertConfig(
					ICMS_CONF,
					"keepalive_enable",
					"_MD_AM_KEEPALIVE",
					"0",
					"_MD_AM_KEEPALIVEDSC",
					"yesno",
					"int",
					$keepaliveOrder,
				);
			}

			// upload permissions per module, context and group
			include_once __DIR__ . "/update-mimetypes.php";
			foreach (icms_mimetype_upgrade_migrate($module) as $message) {
				echo $message . "<br />";
			}

			// what to do with uploads when the server cannot detect file contents
			$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item("conf_modid", 0));
			$criteria->add(new icms_db_criteria_Item("conf_name", "upload_contentcheck_missing"));
			if (count(icms::$config->getConfigs($criteria)) === 0) {
				$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item("conf_modid", 0));
				$criteria->add(new icms_db_criteria_Item("conf_name", "module_cache"));
				$moduleCacheConfig = icms::$config->getConfigs($criteria);
				$order = count($moduleCacheConfig) > 0 ? (int) $moduleCacheConfig[0]->getVar("conf_order") + 1 : 0;
				$icmsDatabaseUpdater->insertConfig(ICMS_CONF, "upload_contentcheck_missing", "_MD_AM_UPLOAD_CONTENTCHECK", "fallback",
					"_MD_AM_UPLOAD_CONTENTCHECKDSC", "select", "text", $order);

				$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item("conf_modid", 0));
				$criteria->add(new icms_db_criteria_Item("conf_name", "upload_contentcheck_missing"));
				$config = icms::$config->getConfigs($criteria);
				if (count($config) > 0) {
					$confId = (int) $config[0]->getVar("conf_id");
					icms::$xoopsDB->queryF("INSERT INTO " . icms::$xoopsDB->prefix("configoption")
						. " (confop_id, confop_name, confop_value, conf_id) VALUES"
						. " (NULL, '_MD_AM_UPLOAD_CONTENTCHECK_FALLBACK', 'fallback', " . $confId . "),"
						. " (NULL, '_MD_AM_UPLOAD_CONTENTCHECK_REJECT', 'reject', " . $confId . ")");
				}
			}

			// online module updates: the system_modulecatalog table of the modulecatalog object is
			// created by moduleUpgrade() above; the modules admin fills it from GitHub.
			// Trusted owners of GitHub modules:

			/* Finish up this portion of the db update */
			if (!$abortUpdate) {
				$icmsDatabaseUpdater->updateModuleDBVersion(
					$newDbVersion,
					"system",
				);
				echo sprintf(
					_DATABASEUPDATER_UPDATE_OK,
					icms_conv_nr2local($newDbVersion),
				) . "<br />";
			}
		}
	} catch (Throwable $e) {
		$abortUpdate = true;
		echo $e->getMessage();
	}

	/* Begin upgrade to version 2.1.0 (installed versions of the themes) */
	if (!$abortUpdate) {
		$newDbVersion = 52;
	}
	try {
		if ($dbVersion < $newDbVersion) {
			// the table of the IPF object "themes" is created from its definition, no SQL needed
			$icmsDatabaseUpdater->automaticUpgrade('system', 'themes');
			$themesHandler = icms_getModuleHandler('themes', 'system');
			if (!$themesHandler) {
				$abortUpdate = true;
			}
			// record the version of every theme that is installed now, without running update scripts
			if (!$abortUpdate) {
				(new \Icms\View\Theme\Registry($themesHandler, ICMS_THEME_PATH))->synchronise();
			}

			/* Finish up this portion of the db update */
			if (!$abortUpdate) {
				$icmsDatabaseUpdater->updateModuleDBVersion($newDbVersion, 'system');
				echo sprintf(_DATABASEUPDATER_UPDATE_OK, icms_conv_nr2local($newDbVersion)) . '<br />';
			}
		}
	} catch (Throwable $e) {
		$abortUpdate = true;
		echo $e->getMessage();
	}

	/* Repair the HTML filter's allowed elements and attributes */
	// In 2.0.2 and 2.0.3 icms_core_Object::getVar() read every array value as an
	// empty array. The installer of those releases starts the system module at
	// dbversion 40, and step 42 (update-13.php) appends iframe to these lists: it
	// read them as empty and saved only the iframe entries. 2.0.x itself then
	// also read them as empty (no restriction), but a release that reads them
	// correctly filters out every other tag. The default lists are added back;
	// entries the site added are kept. Runs on every update, changes only lists
	// that miss their basic defaults.
	if (!$abortUpdate) {
		$purifierDefaults = array(
			'purifier_HTML_AllowedElements' => array('a', 'abbr', 'acronym', 'b', 'blockquote', 'br', 'caption', 'cite', 'code', 'dd', 'del', 'dfn', 'div', 'dl',
				'dt', 'em', 'font', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'i', 'img', 'ins', 'kbd', 'li', 'ol', 'p', 'pre', 's',
				'span', 'strike', 'strong', 'sub', 'sup', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr', 'tt', 'u', 'ul', 'var'),
			'purifier_HTML_AllowedAttributes' => array('a.class', 'a.href', 'a.id', 'a.name', 'a.rev', 'a.style', 'a.title', 'a.target', 'a.rel', 'abbr.title', 'acronym.title',
				'blockquote.cite', 'div.align', 'div.style', 'div.class', 'div.id', 'font.size', 'font.color', 'h1.style', 'h2.style', 'h3.style', 'h4.style', 'h5.style', 'h6.style',
				'img.src', 'img.alt', 'img.title', 'img.class', 'img.align', 'img.style', 'img.height', 'img.width', 'li.style', 'ol.style', 'p.style', 'span.style', 'span.class', 'span.id',
				'table.class', 'table.id', 'table.border', 'table.cellpadding', 'table.cellspacing', 'table.style', 'table.width', 'td.abbr', 'td.align', 'td.class', 'td.id', 'td.colspan',
				'td.rowspan', 'td.style', 'td.valign', 'tr.align', 'tr.class', 'tr.id', 'tr.style', 'tr.valign', 'th.abbr', 'th.align', 'th.class', 'th.id', 'th.colspan', 'th.rowspan',
				'th.style', 'th.valign', 'ul.style'),
		);
		$configTable = icms::$xoopsDB->prefix('config');
		foreach ($purifierDefaults as $confName => $defaults) {
			$result = icms::$xoopsDB->query("SELECT conf_value FROM `" . $configTable . "` WHERE conf_modid = 0 AND conf_name = '" . $confName . "'");
			$row = $result ? icms::$xoopsDB->fetchRow($result) : false;
			if (!$row) {
				continue;
			}
			$current = @unserialize((string) $row[0], array('allowed_classes' => false));
			$current = is_array($current) ? $current : array();
			// a site that removed the basic defaults on purpose keeps at least one of them
			if (array_intersect(array_slice($defaults, 0, 2), $current)) {
				continue;
			}
			$repaired = array_values(array_unique(array_merge($defaults, $current)));
			$icmsDatabaseUpdater->runQuery(
				$sql = "UPDATE `" . $configTable . "` SET conf_value = " . icms::$xoopsDB->quoteString(serialize($repaired))
					. " WHERE conf_modid = 0 AND conf_name = '" . $confName . "'",
				sprintf(_DATABASEUPDATER_MSG_QUERY_SUCCESSFUL, $confName),
				sprintf(_DATABASEUPDATER_MSG_QUERY_FAILED, $confName)
			);
		}
		unset($purifierDefaults, $configTable, $confName, $defaults, $result, $row, $current, $repaired);
		if ($icmsDatabaseUpdater->hasFailures()) {
			$abortUpdate = true;
		}
	}

	/* Remove the parts of bundled libraries that now come from Composer */
	// Uploading a new release leaves files of the old bundled copy behind. Runs on
	// every update; only removes what still exists. The ImpressCMS files that stay
	// (settings, shims that keep old includes working, a site's own fonts) are kept.
	if (!$abortUpdate) {
		$tcpdfDir = ICMS_LIBRARIES_PATH . "/tcpdf";
		$replacedByComposer = [
			ICMS_LIBRARIES_PATH . "/phpmailer/language", // phpmailer/phpmailer
			// tecnickcom/tcpdf
			"$tcpdfDir/include",
			"$tcpdfDir/tools",
			"$tcpdfDir/CHANGELOG.TXT",
			"$tcpdfDir/LICENSE.TXT",
			"$tcpdfDir/README.md",
			"$tcpdfDir/composer.json",
			"$tcpdfDir/tcpdf_autoconfig.php",
			"$tcpdfDir/tcpdf_import.php",
			"$tcpdfDir/tcpdf_parser.php",
			"$tcpdfDir/fonts/ae_fonts_2.0",
			"$tcpdfDir/fonts/dejavu-fonts-ttf-2.33",
			"$tcpdfDir/fonts/dejavu-fonts-ttf-2.34",
			"$tcpdfDir/fonts/freefont-20100919",
			"$tcpdfDir/fonts/freefont-20120503",
		];
		// The fonts that came with the bundled copy are the fonts of the package
		if (\Composer\InstalledVersions::isInstalled("tecnickcom/tcpdf")) {
			$packageFonts = \Composer\InstalledVersions::getInstallPath("tecnickcom/tcpdf") . "/fonts";
			foreach (glob("$packageFonts/*", GLOB_NOSORT) ?: [] as $packageFont) {
				if (is_file($packageFont) && !in_array(basename($packageFont), ["index.html", "README.md"], true)) {
					$replacedByComposer[] = "$tcpdfDir/fonts/" . basename($packageFont);
				}
			}
		}
		$removedCount = 0;
		foreach ($replacedByComposer as $obsoletePath) {
			if (is_dir($obsoletePath)) {
				icms_core_Filesystem::deleteRecursive($obsoletePath, true);
			} elseif (is_file($obsoletePath)) {
				@unlink($obsoletePath);
			} else {
				continue;
			}
			if (file_exists($obsoletePath)) {
				echo '<span style="color:orange;">Could not remove ' . htmlspecialchars($obsoletePath, ENT_QUOTES) . ", please delete it manually.</span><br />";
			} else {
				$removedCount++;
			}
		}
		if ($removedCount > 0) {
			echo sprintf("Removed %d files and folders of bundled libraries that are now installed with Composer.", $removedCount) . "<br />";
		}
		unset($tcpdfDir, $replacedByComposer, $packageFonts, $packageFont, $obsoletePath, $removedCount);
	}

	/* Move the vendor directory of an uploaded release into the trust path */
	// Every release package carries vendor/ in the web root; step 51 moves it only
	// once. Runs on every update, and only when the web root holds a vendor
	// directory. When the copy fails the site keeps running on the web-root vendor
	// and the move is retried on the next update.
	if (!$abortUpdate && !$vendorMoved && is_dir(ICMS_ROOT_PATH . "/vendor")) {
		try {
			$moveVendor();
		} catch (Throwable $e) {
			echo '<span style="color:red;">' . htmlspecialchars($e->getMessage(), ENT_QUOTES) . "</span><br />";
		}
	}

	/**
	 * This portion of the upgrade must remain as the last section of code to execute
	 * Place all release upgrade steps above this point
	 */

	echo "</code>";
	if ($abortUpdate) {
		\Icms\Core\EventLog::audit(\Icms\Core\EventLog::ERROR, "upgrade.module.failed", "upgrade", "failure", [
			"module" => "system",
			"from_version" => (int) $dbVersion,
			"to_version" => (int) ICMS_SYSTEM_DBVERSION,
		]);
		icms_core_Message::error(
			sprintf(
				_DATABASEUPDATER_UPDATE_ERR,
				icms_conv_nr2local($newDbVersion),
			),
			_DATABASEUPDATER_UPDATE_DB,
			true,
		);
	} else {
		\Icms\Core\EventLog::audit(\Icms\Core\EventLog::INFO, "upgrade.module.completed", "upgrade", "success", [
			"module" => "system",
			"from_version" => (int) $dbVersion,
			"to_version" => (int) ICMS_SYSTEM_DBVERSION,
		]);
	}
	if ($from_112 && !$abortUpdate) {
		/* will this work anymore? It depends on having the content module as part of the release */
		echo _DATABASEUPDATER_MSG_FROM_112;
		echo '<script>setTimeout("window.location.href=\'' .
			ICMS_MODULES_URL .
			'/system/admin.php?fct=modulesadmin&op=install&module=content&from_112=1\'",20000);</script>';
	}

	$feedback = ob_get_clean();
	if (method_exists($module, "setMessage")) {
		$module->messages = $module->setMessage($feedback);
	} else {
		echo $feedback;
	}

	$foldersCleaned = icms_core_Filesystem::cleanFolders(
		[
			"templates_c" => ICMS_COMPILE_PATH . "/",
			"cache" => ICMS_CACHE_PATH . "/",
		],
		$CleanWritingFolders,
	);

	// report a failed update to the caller instead of success
	return $foldersCleaned && !$abortUpdate;
}
