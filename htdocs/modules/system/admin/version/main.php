<?php
/**
 * ImpressCMS Version Checker
 *
 * This page checks if the ImpressCMS install runs the latest released version
 *
 * @copyright The ImpressCMS Project http://www.impresscms.org/
 * @license http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package System
 * @subpackage Version
 * @since 1.0
 * @author malanciault <marcan@impresscms.org)
 * @version SVN: $Id: main.php 12403 2014-01-26 21:35:08Z skenow $
 */

if (!is_object(icms::$user) || !is_object(icms::$module) || !icms::$user->isAdmin()) {
	exit("Access Denied");
}

/*
 * If an mid is defined in the GET params then this file is called by clicking on a module Info button in
 * System Admin > Modules, so we need to display the module information pop up
 *
 * @todo this has nothing to do in the version checker system module, but it is there as a
 * reminiscence of XOOPS. It needs to be moved elsewhere in 1.1
 */
if (isset($_GET['mid'])) {
	include_once ICMS_MODULES_PATH . '/system/admin/version/module_info.php';
	exit();
}

/*
 * Updating the site with an uploaded patch package
 */
if (isset($_REQUEST['op']) && strpos((string) $_REQUEST['op'], 'patch') === 0) {
	include ICMS_MODULES_PATH . '/system/admin/version/patch.php';
	exit();
}
include_once ICMS_MODULES_PATH . '/system/admin/version/patch_functions.php';


/**
 * Now here is the version checker :-)
 */
global $icmsAdminTpl;
$icmsVersionChecker = icms_core_Versioncheckergithub::getInstance();
icms_cp_header();

$icmsVersionChecker->check();
	$icmsAdminTpl->assign('latest', $icmsVersionChecker->latest);
	$icmsAdminTpl->assign('installed', $icmsVersionChecker->installed);
	$icmsAdminTpl->assign('update_available', $icmsVersionChecker->hasUpdate());
	$icmsAdminTpl->assign('latest_installed', $icmsVersionChecker->hasLatest());

	if (icms_patch_is_webmaster()) {
		$icmsAdminTpl->assign('patch_url', icms_patch_url());
	}

	$checkerErrors = $icmsVersionChecker->getErrors(TRUE);
	if ($checkerErrors) {
		$icmsAdminTpl->assign('errors', $checkerErrors);
	}


/* retrieve the PHP and OS information*/
$sysinfo = array();
$sysinfo['php']['version'] = PHP_VERSION;
$sysinfo['mysql']['version'] = icms::$xoopsDB->getServerVersion();
$sysinfo['php']['api'] = PHP_SAPI;
$sysinfo['os']['version'] = PHP_OS;
$sysinfo['php']['register_globals'] = ini_get('register_globals') ? _CO_ICMS_ON : _CO_ICMS_OFF;
$sysinfo['php']['allow_url_fopen'] = ini_get('allow_url_fopen') ? _CO_ICMS_ON : _CO_ICMS_OFF;
$sysinfo['php']['fsockopen'] = function_exists('fsockopen') ? _CO_ICMS_ON : _CO_ICMS_OFF;
$sysinfo['php']['allow_call_time_pass_reference'] = ini_get('allow_call_time_pass_reference') ? _CO_ICMS_ON : _CO_ICMS_OFF;
$sysinfo['php']['file_uploads'] = ini_get('file_uploads') ? _CO_ICMS_ON : _CO_ICMS_OFF;
$sysinfo['php']['post_max_size'] = icms_conv_nr2local(ini_get('post_max_size'));
$sysinfo['php']['max_input_time'] = icms_conv_nr2local(ini_get('max_input_time'));
$sysinfo['php']['output_buffering'] = icms_conv_nr2local(ini_get('output_buffering'));
$sysinfo['php']['max_execution_time'] = icms_conv_nr2local(ini_get('max_execution_time'));
$sysinfo['php']['memory_limit'] = icms_conv_nr2local(ini_get('memory_limit'));
$sysinfo['php']['upload_max_filesize'] = icms_conv_nr2local(ini_get('upload_max_filesize'));
$icmsAdminTpl->assign('sysinfo', $sysinfo);
$icmsAdminTpl->display('db:system_adm_version.html');
icms_cp_footer();
