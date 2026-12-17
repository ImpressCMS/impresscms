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


/**
 * Now here is the version checker :-)
 */
global $icmsAdminTpl;
$icmsVersionChecker = icms_core_Versioncheckergithub::getInstance();

/* An upgrade replaces the code of the site, so it is reserved for the webmasters group */
$canUpgrade = in_array(ICMS_GROUP_ADMIN, icms::$user->getGroups());

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['op']) && $_POST['op'] === 'upgrade') {
	if (!$canUpgrade) {
		redirect_header(ICMS_URL . '/', 3, _NOPERM);
	}
	$upgradeResult = array(
		'from' => $icmsVersionChecker->getInstalledVersionNumber(),
		'success' => false,
		'copied' => array(),
		'not_removed' => array(),
		'protector' => icms_core_Coreupgrader::PROTECTOR_NONE,
		'protector_active' => (bool) icms_get_module_status('protector'),
	);
	if (icms::$security->check()) {
		$icmsVersionChecker->check();
		$upgrader = new icms_core_Coreupgrader($icmsVersionChecker);
		$upgradeResult['success'] = $upgrader->upgrade();
		$upgradeResult['errors'] = $upgrader->getErrors();
		$upgradeResult['copied'] = $upgrader->getCopied();
		$upgradeResult['not_removed'] = $upgrader->getNotRemoved();
		$upgradeResult['protector'] = $upgrader->getProtectorStatus();
	} else {
		$upgradeResult['errors'] = array(_AM_VERSION_UPGRADE_ERR_TOKEN);
	}
	$upgradeResult['to'] = $icmsVersionChecker->getLatestVersionNumber();
	$_SESSION['icms_core_upgrade_result'] = $upgradeResult;
	/* Show the result in a new request, that only uses the new code */
	header('Location: ' . ICMS_MODULES_URL . '/system/admin.php?fct=version');
	exit();
}

icms_cp_header();

if (isset($_SESSION['icms_core_upgrade_result'])) {
	$icmsAdminTpl->assign('upgrade_result', $_SESSION['icms_core_upgrade_result']);
	unset($_SESSION['icms_core_upgrade_result']);
}

$icmsVersionChecker->check();
	$icmsAdminTpl->assign('minor_upgrade', $canUpgrade && $icmsVersionChecker->isMinorUpgrade());
	$icmsAdminTpl->assign('upgrade_asset', $icmsVersionChecker->getUpgradeAsset());
	$icmsAdminTpl->assign('upgrade_token', icms::$security->getTokenHTML());
	$icmsAdminTpl->assign('latest', $icmsVersionChecker->latest);
	$icmsAdminTpl->assign('installed', $icmsVersionChecker->installed);
	$icmsAdminTpl->assign('update_available', $icmsVersionChecker->hasUpdate());
	$icmsAdminTpl->assign('latest_installed', $icmsVersionChecker->hasLatest());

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
