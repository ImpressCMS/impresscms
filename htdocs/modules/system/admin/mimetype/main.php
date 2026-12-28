<?php
/**
 * ImpressCMS Mimetypes: the registry, the upload contexts and the upload permissions
 *
 * @copyright The ImpressCMS Project http://www.impresscms.org/
 * @license http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package Administration
 * @subpackage Mimetypes
 * @since 1.2
 * @author Sina Asghari (aka stranger) <pesian_stranger@users.sourceforge.net>
 */
if (!is_object(icms::$user) || !is_object($icmsModule) || !icms::$user->isAdmin($icmsModule->getVar('mid'))) {
	exit("Access Denied");
}

use Icms\File\Mimetype\Service;

const SYSTEM_MIMETYPE_URL = 'admin.php?fct=mimetype';

/**
 * Escape for HTML output
 *
 * @param string $value
 * @return string
 */
function system_mimetype_e($value) {
	return htmlspecialchars((string) $value, ENT_QUOTES, _CHARSET);
}

/**
 * Navigation between the registry, the contexts and the permissions
 *
 * @param string $active registry|contexts|permissions
 * @return string
 */
function system_mimetype_nav($active) {
	$tabs = array(
		'registry' => array(SYSTEM_MIMETYPE_URL, _CO_ICMS_MIMETYPE_TAB_REGISTRY),
		'contexts' => array(SYSTEM_MIMETYPE_URL . '&amp;op=contexts', _CO_ICMS_MIMETYPE_TAB_CONTEXTS),
		'permissions' => array(SYSTEM_MIMETYPE_URL . '&amp;op=permissions', _CO_ICMS_MIMETYPE_TAB_PERMISSIONS),
	);
	$ret = '<ul class="icms_mimetype_tabs">';
	foreach ($tabs as $key => $tab) {
		$ret .= '<li' . ($key === $active ? ' class="active"' : '') . '><a href="' . $tab[0] . '">' . $tab[1] . '</a></li>';
	}
	return $ret . '</ul>';
}

/**
 * Show a page of the mimetype administration
 *
 * @param string $active	active tab
 * @param string $title		introduction text
 * @param string $content	HTML content
 * @param bool $explain		show the explanation block
 */
function system_mimetype_page($active, $title, $content, $explain = FALSE) {
	global $icmsAdminTpl;
	$icmsAdminTpl->assign('icms_mimetype_nav', system_mimetype_nav($active));
	$icmsAdminTpl->assign('icms_mimetype_title', $title);
	$icmsAdminTpl->assign('icms_mimetype_content', $content);
	$icmsAdminTpl->assign('icms_mimetype_explain', $explain);
	$icmsAdminTpl->display('db:system_adm_mimetype.html');
}

/**
 * Logic and rendering for mimetypes management
 *
 * @param bool $showmenu Doesn't appear to have any current functionality
 * @param int $mimetypeid Unique ID for mimetype entry
 */
function editmimetype($showmenu = FALSE, $mimetypeid = 0) {
	global $icms_mimetype_handler, $icmsAdminTpl;

	icms_cp_header();
	$mimetypeObj = $icms_mimetype_handler->get($mimetypeid);

	if (!$mimetypeObj->isNew()) {
		$sform = $mimetypeObj->getForm(_CO_ICMS_MIMETYPE_EDIT, 'addmimetype');
		$sform->assign($icmsAdminTpl);
		system_mimetype_page('registry', _CO_ICMS_MIMETYPE_EDIT_INFO, '');
	} else {
		$mimetypeObj->setVar('mimetypeid', 0);
		$mimetypeObj->setVar('extension', '');

		$sform = $mimetypeObj->getForm(_CO_ICMS_MIMETYPE_CREATE, 'addmimetype');
		$sform->assign($icmsAdminTpl);
		system_mimetype_page('registry', _CO_ICMS_MIMETYPE_CREATE_INFO, '');
	}
}

/**
 * Form to create or edit a webmaster-created context
 *
 * @param int $contextid
 * @param int $mid	preselected module for a new context
 */
function editcontext($contextid = 0, $mid = 0) {
	global $icms_uploadcontext_handler, $icmsAdminTpl;

	$contextObj = $icms_uploadcontext_handler->get($contextid);
	if (!$contextObj->isNew() && !$contextObj->isAdminCreated()) {
		redirect_header(SYSTEM_MIMETYPE_URL . '&op=contexts', 3, _CO_ICMS_UPLOADCONTEXT_ERR_NOTEDITABLE);
	}
	icms_cp_header();
	if ($contextObj->isNew()) {
		$contextObj->setVar('source', SystemUploadcontext::SOURCE_ADMIN);
		if ($mid > 0) {
			$contextObj->setVar('mid', $mid);
		}
		$sform = $contextObj->getForm(_CO_ICMS_UPLOADCONTEXT_CREATE, 'addcontext');
		$info = _CO_ICMS_UPLOADCONTEXT_CREATE_INFO;
	} else {
		$sform = $contextObj->getForm(_CO_ICMS_UPLOADCONTEXT_EDIT, 'addcontext');
		$info = _CO_ICMS_UPLOADCONTEXT_EDIT_INFO;
	}
	$sform->assign($icmsAdminTpl);
	system_mimetype_page('contexts', $info, '<div class="icms_mimetype_help">' . _CO_ICMS_UPLOADCONTEXT_HELP . '</div>');
}

/**
 * List of the contexts of every module
 *
 * @return string
 */
function system_mimetype_contexts_list() {
	global $icms_uploadcontext_handler;

	$modules = $icms_uploadcontext_handler->getModuleList();
	$ret = '<p><a class="formButton" href="' . SYSTEM_MIMETYPE_URL . '&amp;op=modcontext">' . _CO_ICMS_UPLOADCONTEXT_CREATE . '</a></p>';
	$ret .= '<table class="outer" cellspacing="1" width="100%">'
		. '<tr><th>' . _CO_ICMS_UPLOADCONTEXT_MODULE . '</th><th>' . _CO_ICMS_UPLOADCONTEXT_NAME . '</th>'
		. '<th>' . _CO_ICMS_UPLOADCONTEXT_TITLE . '</th><th>' . _CO_ICMS_UPLOADCONTEXT_SOURCE . '</th>'
		. '<th>' . _CO_ICMS_UPLOADCONTEXT_ACTIONS . '</th></tr>';
	$class = 'even';
	foreach ($modules as $mid => $moduleName) {
		foreach ($icms_uploadcontext_handler->getByModule($mid) as $name => $contextObj) {
			$class = $class === 'even' ? 'odd' : 'even';
			$source = $contextObj->isAdminCreated() ? _CO_ICMS_UPLOADCONTEXT_SOURCE_ADMIN : _CO_ICMS_UPLOADCONTEXT_SOURCE_MODULE;
			if ((int) $contextObj->getVar('orphaned')) {
				$source .= ' <span class="icms_mimetype_orphaned" title="' . system_mimetype_e(_CO_ICMS_UPLOADCONTEXT_ORPHANED_DSC) . '">'
					. _CO_ICMS_UPLOADCONTEXT_ORPHANED . '</span>';
			}
			$id = (int) $contextObj->getVar('contextid');
			$actions = array('<a href="' . SYSTEM_MIMETYPE_URL . '&amp;op=permissions&amp;mid=' . (int) $mid . '&amp;context=' . urlencode($name) . '">'
				. _CO_ICMS_UPLOADCONTEXT_PERMISSIONS . '</a>');
			if ($contextObj->isAdminCreated()) {
				$actions[] = '<a href="' . SYSTEM_MIMETYPE_URL . '&amp;op=modcontext&amp;contextid=' . $id . '">' . _EDIT . '</a>';
			}
			if ($contextObj->isDeletable()) {
				$actions[] = '<a href="' . SYSTEM_MIMETYPE_URL . '&amp;op=delcontext&amp;contextid=' . $id . '">' . _DELETE . '</a>';
			}
			$ret .= '<tr class="' . $class . '"><td>' . system_mimetype_e($moduleName) . '</td>'
				. '<td><code>' . system_mimetype_e($name) . '</code></td>'
				. '<td>' . system_mimetype_e($contextObj->getTitle()) . '</td>'
				. '<td>' . $source . '</td>'
				. '<td>' . implode(' | ', $actions) . '</td></tr>';
		}
	}
	return $ret . '</table>';
}

/**
 * Permission matrix of one module and context: registry entries grouped by category as rows, groups as columns
 *
 * @param int $mid
 * @param string $context
 * @return string
 */
function system_mimetype_permissions_form($mid, $context) {
	global $icms_mimetype_handler, $icms_uploadcontext_handler;

	$modules = $icms_uploadcontext_handler->getModuleList();
	$contexts = $mid > 0 ? $icms_uploadcontext_handler->getByModule($mid) : array();

	// module and context selection
	$ret = '<form method="get" action="admin.php" class="icms_mimetype_select">'
		. '<input type="hidden" name="fct" value="mimetype" /><input type="hidden" name="op" value="permissions" />'
		. '<label>' . _CO_ICMS_UPLOADCONTEXT_MODULE . ' <select name="mid" onchange="this.form.context.selectedIndex = -1; this.form.submit();">'
		. '<option value="0">--</option>';
	foreach ($modules as $id => $name) {
		$ret .= '<option value="' . (int) $id . '"' . ((int) $id === $mid ? ' selected="selected"' : '') . '>' . system_mimetype_e($name) . '</option>';
	}
	$ret .= '</select></label> <label>' . _CO_ICMS_UPLOADCONTEXT_NAME . ' <select name="context" onchange="this.form.submit();">';
	foreach ($contexts as $name => $contextObj) {
		$label = $contextObj->getTitle() . ' (' . $name . ')' . ((int) $contextObj->getVar('orphaned') ? ' - ' . _CO_ICMS_UPLOADCONTEXT_ORPHANED : '');
		$ret .= '<option value="' . system_mimetype_e($name) . '"' . ($name === $context ? ' selected="selected"' : '') . '>' . system_mimetype_e($label) . '</option>';
	}
	$ret .= '</select></label> <input type="submit" class="formButton" value="' . _GO . '" /></form>';

	if (!isset($contexts[$context])) {
		return $ret . '<p>' . _CO_ICMS_MIMETYPE_PERMS_SELECT . '</p>';
	}

	$groups = icms::handler('icms_member')->getGroupList();
	$permName = Service::permissionName($context);

	$granted = array();
	$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item('gperm_modid', $mid));
	$criteria->add(new icms_db_criteria_Item('gperm_name', $permName));
	foreach (icms::handler('icms_member_groupperm')->getObjects($criteria) as $perm) {
		$granted[(int) $perm->getVar('gperm_groupid')][(int) $perm->getVar('gperm_itemid')] = TRUE;
	}

	$entries = array();
	$criteria = new icms_db_criteria_Compo();
	$criteria->setSort('extension');
	foreach ($icms_mimetype_handler->getObjects($criteria) as $entry) {
		$entries[$entry->getVar('category', 'e')][] = $entry;
	}
	$categories = $icms_mimetype_handler->getCategoryList();

	$dirnames = $icms_uploadcontext_handler->getModuleList(TRUE);
	if (isset($dirnames[$mid]) && $dirnames[$mid] === 'system' && empty($granted[ICMS_GROUP_ADMIN])) {
		$ret .= '<div class="errorMsg">' . _CO_ICMS_MIMETYPE_PERMS_NOWEBMASTER . '</div>';
	}
	if ((int) $contexts[$context]->getVar('orphaned')) {
		$ret .= '<div class="warningMsg">' . _CO_ICMS_UPLOADCONTEXT_ORPHANED_DSC . '</div>';
	}

	$ret .= '<form method="post" action="admin.php" id="icms_mimetype_matrix">'
		. '<input type="hidden" name="fct" value="mimetype" /><input type="hidden" name="op" value="saveperms" />'
		. '<input type="hidden" name="mid" value="' . (int) $mid . '" />'
		. '<input type="hidden" name="context" value="' . system_mimetype_e($context) . '" />'
		. icms::$security->getTokenHTML()
		. '<table class="outer" cellspacing="1"><tr><th>' . _CO_ICMS_MIMETYPE . '</th>';
	foreach ($groups as $gid => $gname) {
		$ret .= '<th>' . system_mimetype_e($gname) . '</th>';
	}
	$ret .= '</tr>';
	foreach (Service::CATEGORIES as $category) {
		if (empty($entries[$category])) {
			continue;
		}
		$ret .= '<tr class="head"><td><strong>' . system_mimetype_e($categories[$category]) . '</strong></td>';
		foreach ($groups as $gid => $gname) {
			$ret .= '<td><label><input type="checkbox" class="icms_mimetype_toggle" data-group="' . (int) $gid . '" data-category="' . $category . '" /> '
				. _CO_ICMS_MIMETYPE_PERMS_ALL . '</label></td>';
		}
		$ret .= '</tr>';
		$class = 'even';
		foreach ($entries[$category] as $entry) {
			$class = $class === 'even' ? 'odd' : 'even';
			$id = (int) $entry->getVar('mimetypeid');
			$ret .= '<tr class="' . $class . '"><td title="' . system_mimetype_e($entry->getVar('types', 'e')) . '"><code>.'
				. system_mimetype_e($entry->getVar('extension', 'e')) . '</code> ' . system_mimetype_e($entry->getVar('name', 'e')) . '</td>';
			foreach ($groups as $gid => $gname) {
				$ret .= '<td><input type="checkbox" name="perms[' . (int) $gid . '][' . $id . ']" value="1" data-group="' . (int) $gid
					. '" data-category="' . $category . '"' . (isset($granted[(int) $gid][$id]) ? ' checked="checked"' : '') . ' /></td>';
			}
			$ret .= '</tr>';
		}
	}
	$ret .= '</table><p><input type="submit" class="formButton" value="' . _SUBMIT . '" /></p></form>'
		. '<script type="text/javascript">'
		. 'document.querySelectorAll("#icms_mimetype_matrix .icms_mimetype_toggle").forEach(function (toggle) {'
		. 'toggle.addEventListener("change", function () {'
		. 'document.querySelectorAll("#icms_mimetype_matrix input[name^=perms][data-group=\'" + toggle.dataset.group + "\'][data-category=\'" + toggle.dataset.category + "\']")'
		. '.forEach(function (box) { box.checked = toggle.checked; });'
		. '});});</script>';
	return $ret;
}

/**
 * Replace all permissions of a module and context with the posted matrix
 *
 * @param int $mid
 * @param string $context
 * @param array $perms	group id => (registry id => 1)
 */
function system_mimetype_permissions_save($mid, $context, $perms) {
	global $icms_mimetype_handler, $icms_uploadcontext_handler;

	$redirect = SYSTEM_MIMETYPE_URL . '&op=permissions&mid=' . $mid . '&context=' . urlencode($context);
	if (!icms::$security->check()) {
		redirect_header($redirect, 3, implode('<br />', icms::$security->getErrors()));
	}
	if (!$icms_uploadcontext_handler->getByName($mid, $context)) {
		redirect_header(SYSTEM_MIMETYPE_URL . '&op=permissions', 3, _CO_ICMS_MIMETYPE_PERMS_INVALID);
	}
	$groups = icms::handler('icms_member')->getGroupList();
	$validIds = array_flip(array_map('intval', array_keys($icms_mimetype_handler->getList())));
	$permName = Service::permissionName($context);

	$gperm_handler = icms::handler('icms_member_groupperm');
	$gperm_handler->deleteByModule($mid, $permName);
	if (is_array($perms)) {
		foreach ($perms as $gid => $ids) {
			if (!isset($groups[(int) $gid]) || !is_array($ids)) {
				continue;
			}
			foreach ($ids as $id => $selected) {
				if ($selected && isset($validIds[(int) $id])) {
					$gperm_handler->addRight($permName, (int) $id, (int) $gid, $mid);
				}
			}
		}
	}
	Service::getInstance()->clearCache();
	redirect_header($redirect, 2, _CO_ICMS_MIMETYPE_PERMS_SAVED);
}

icms_loadLanguageFile('system', 'common');
global $icmsAdminTpl, $icms_mimetype_handler, $icms_uploadcontext_handler;

$icms_mimetype_handler = icms_getModuleHandler('mimetype', 'system');
$icms_uploadcontext_handler = icms_getModuleHandler('uploadcontext', 'system');

/*
 * GET variables
 * (string) op, (int) mimetypeid, (int) contextid, (int) mid, (string) context
 *
 * POST variables
 * the same, plus (array) perms for the permission matrix
 */

/* default values */
$op = '';
$mimetypeid = 0;
$contextid = 0;
$mid = 0;
$context = '';
$perms = array();

$filter_get = array('mimetypeid' => 'int', 'contextid' => 'int', 'mid' => 'int');

$filter_post = array('mimetypeid' => 'int', 'contextid' => 'int', 'mid' => 'int');

/* filter the user input */
if (!empty($_GET)) {
	// in places where strict mode is not used for checkVarArray, make sure filter_ vars are not overwritten
	if (isset($_GET['filter_post'])) unset($_GET['filter_post']);
	$clean_GET = icms_core_DataFilter::checkVarArray($_GET, $filter_get, false);
	extract($clean_GET);
}

if (!empty($_POST)) {
	$clean_POST = icms_core_DataFilter::checkVarArray($_POST, $filter_post, false);
	extract($clean_POST);
}
$op = is_string($op) ? $op : '';
$mid = (int) $mid;
$context = is_string($context) && Service::isValidContextName($context) ? $context : '';

switch ($op) {
	case "mod":
		editmimetype(TRUE, $mimetypeid);
		break;

	case "addmimetype":
		$controller = new icms_ipf_Controller($icms_mimetype_handler);
		$controller->storeFromDefaultForm(_CO_ICMS_MIMETYPE_CREATED, _CO_ICMS_MIMETYPE_MODIFIED, SYSTEM_MIMETYPE_URL);
		break;

	case "del":
		$controller = new icms_ipf_Controller($icms_mimetype_handler);
		$controller->handleObjectDeletion();
		break;

	case "contexts":
		icms_cp_header();
		system_mimetype_page('contexts', _CO_ICMS_UPLOADCONTEXTS_DSC,
			'<div class="icms_mimetype_help">' . _CO_ICMS_UPLOADCONTEXT_HELP . '</div>' . system_mimetype_contexts_list());
		break;

	case "modcontext":
		editcontext($contextid, $mid);
		break;

	case "addcontext":
		if ($contextid > 0) {
			$contextObj = $icms_uploadcontext_handler->get($contextid);
			if (!$contextObj->isAdminCreated()) {
				redirect_header(SYSTEM_MIMETYPE_URL . '&op=contexts', 3, _CO_ICMS_UPLOADCONTEXT_ERR_NOTEDITABLE);
			}
		}
		// only webmasters create contexts here; module contexts come from the module declaration
		$_POST['source'] = SystemUploadcontext::SOURCE_ADMIN;
		$_POST['orphaned'] = 0;
		$controller = new icms_ipf_Controller($icms_uploadcontext_handler);
		$controller->storeFromDefaultForm(_CO_ICMS_UPLOADCONTEXT_CREATED, _CO_ICMS_UPLOADCONTEXT_MODIFIED, SYSTEM_MIMETYPE_URL . '&op=contexts');
		break;

	case "delcontext":
		$controller = new icms_ipf_Controller($icms_uploadcontext_handler);
		$controller->handleObjectDeletion(_CO_ICMS_UPLOADCONTEXT_DELETE_CONFIRM, 'delcontext');
		break;

	case "permissions":
		if ($mid > 0 && $context === '') {
			$context = Service::DEFAULT_CONTEXT;
		}
		icms_cp_header();
		system_mimetype_page('permissions', _CO_ICMS_MIMETYPE_PERMS_DSC, system_mimetype_permissions_form($mid, $context));
		break;

	case "saveperms":
		system_mimetype_permissions_save($mid, $context, isset($_POST['perms']) ? $_POST['perms'] : array());
		break;

	default:
		icms_cp_header();

		$objectTable = new icms_ipf_view_Table($icms_mimetype_handler);
		$objectTable->addColumn(new icms_ipf_view_Column('name', _GLOBAL_LEFT, 150));
		$objectTable->addColumn(new icms_ipf_view_Column('extension', _GLOBAL_LEFT, 100));
		$objectTable->addColumn(new icms_ipf_view_Column('category', _GLOBAL_LEFT, 120, 'getCategoryLabel'));
		$objectTable->addColumn(new icms_ipf_view_Column('types', _GLOBAL_LEFT));
		$objectTable->addIntroButton('addmimetype', SYSTEM_MIMETYPE_URL . '&amp;op=mod', _CO_ICMS_MIMETYPE_CREATE);
		$objectTable->addQuickSearch(array('name', 'extension', 'types'));
		$objectTable->addFilter('category', 'getCategoryList');

		system_mimetype_page('registry', _CO_ICMS_MIMETYPES_DSC, $objectTable->fetch(), TRUE);
		break;
}

icms_cp_footer();
