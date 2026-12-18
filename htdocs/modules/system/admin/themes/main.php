<?php
/**
 * Administration of the installed theme versions
 *
 * Lists the themes in the themes folder with the version they declare and the
 * version that is installed, and runs the update of a theme after newer files
 * were uploaded.
 *
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license		LICENSE.txt
 * @package		System
 * @subpackage	Themes
 */
if (!is_object(icms::$user) || !is_object(icms::$module) || !icms::$user->isAdmin(icms::$module->getVar('mid'))) {
	exit("Access Denied");
}

use Icms\Core\Message;
use Icms\View\Theme\Registry;
use Icms\View\Theme\ReleaseChecker;
use Icms\View\Theme\Status;

/**
 * Escape a value for output
 *
 * @param string $value
 * @return string
 */
function icms_themes_admin_h($value) {
	return htmlspecialchars((string) $value, ENT_QUOTES, _CHARSET);
}

$themes_handler = icms_getModuleHandler('themes', 'system');
$registry = new Registry(
	$themes_handler,
	ICMS_THEME_PATH,
	function () {
		// compiled templates are stale after an update
		$tpl = new icms_view_Tpl();
		$tpl->clear_compiled_tpl();
		$tpl->clear_all_cache();
	}
);

$filter = array('op' => 'str', 'theme' => 'str');
$input = icms_core_DataFilter::checkVarArray(array_merge($_GET, $_POST), $filter, false);
$op = isset($input['op']) ? $input['op'] : 'list';
$theme = isset($input['theme']) ? $input['theme'] : '';

if ($op === 'del') {
	$themes_handler->setEntries($registry->synchronise());
	$controller = new icms_ipf_Controller($themes_handler);
	$controller->handleObjectDeletion();
	icms_cp_footer();
	exit;
}

// icms_cp_header() creates the admin template object, so it has to run before anything is shown
icms_cp_header();

echo '<div class="CPbigTitle" style="background-image: url(' . ICMS_URL . '/modules/system/admin/themes/images/themes_big.png)">'
	. icms_themes_admin_h(_MD_THEMES_TITLE) . '</div><br />';

if ($op === 'update') {
	if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !icms::$security->check()) {
		Message::error(icms_themes_admin_h(_MD_THEMES_TOKEN_ERROR));
	} else {
		$result = $registry->update($theme);
		$text = array_map('icms_themes_admin_h', $result->getMessages());
		if ($result->isSuccess()) {
			$updated = $registry->synchronise();
			$version = isset($updated[$theme]) ? $updated[$theme]->recordedVersion : '';
			Message::result(array_merge(
				array(sprintf(icms_themes_admin_h(_MD_THEMES_UPDATED), icms_themes_admin_h($theme), icms_themes_admin_h($version))),
				$text
			));
		} else {
			Message::error(array_merge(
				array(sprintf(icms_themes_admin_h(_MD_THEMES_UPDATE_FAILED), icms_themes_admin_h($theme))),
				$text
			));
		}
	}
}

$entries = $registry->synchronise();

// newer releases published on Packagist (cached, silent on failure)
$releaseChecker = new ReleaseChecker(ICMS_CACHE_PATH);
foreach ($entries as $entry) {
	$meta = $entry->metadata;
	if ($entry->status !== Status::MISSING && $meta !== null && $meta->isValid() && $meta->getPackageName() !== '') {
		$latest = $releaseChecker->latestStable($meta->getPackageName());
		if ($latest !== null && \Composer\Semver\Comparator::greaterThan($latest, $meta->getVersion())) {
			$entry->newerRelease = $latest;
		}
	}
}
$themes_handler->setEntries($entries);

echo '<p>' . icms_themes_admin_h(_MD_THEMES_INTRO) . '</p>';

$objectTable = new icms_ipf_view_Table($themes_handler, false, array());
$objectTable->addColumn(new icms_ipf_view_Column('name', _GLOBAL_LEFT, false, 'getDisplayName', false, _MD_THEMES_NAME, false));
$objectTable->addColumn(new icms_ipf_view_Column('dirname', _GLOBAL_LEFT, 120, 'getFolderName'));
$objectTable->addColumn(new icms_ipf_view_Column('files_version', _GLOBAL_CENTER, 110, 'getFilesVersion', false, _MD_THEMES_FILES_VERSION, false));
$objectTable->addColumn(new icms_ipf_view_Column('version', _GLOBAL_CENTER, 110, 'getInstalledVersion', false, false, false));
$objectTable->addColumn(new icms_ipf_view_Column('last_update', _GLOBAL_CENTER, 140, 'getLastUpdateText', false, false, false));
$objectTable->addColumn(new icms_ipf_view_Column('status', _GLOBAL_LEFT, 200, 'getStatusText', false, _MD_THEMES_STATUS, false));
$objectTable->addColumn(new icms_ipf_view_Column('usage', _GLOBAL_LEFT, 120, 'getUsageText', false, _MD_THEMES_USAGE, false));
$objectTable->addCustomAction('getUpdateButton');
$objectTable->addCustomAction('getForgetLink');
$objectTable->setDefaultSort('dirname');

echo $objectTable->fetch();

icms_cp_footer();
