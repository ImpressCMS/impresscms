<?php
// $Id: main.php 12313 2013-09-15 21:14:35Z skenow $
//  ------------------------------------------------------------------------ //
//                XOOPS - PHP Content Management System                      //
//                    Copyright (c) 2000 XOOPS.org                           //
//                       <http://www.xoops.org/>                             //
//  ------------------------------------------------------------------------ //
//  This program is free software; you can redistribute it and/or modify     //
//  it under the terms of the GNU General Public License as published by     //
//  the Free Software Foundation; either version 2 of the License, or        //
//  (at your option) any later version.                                      //
//                                                                           //
//  You may not change or alter any portion of this comment or credits       //
//  of supporting developers from this source code or any supporting         //
//  source code which is considered copyrighted (c) material of the          //
//  original comment or credit authors.                                      //
//                                                                           //
//  This program is distributed in the hope that it will be useful,          //
//  but WITHOUT ANY WARRANTY; without even the implied warranty of           //
//  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the            //
//  GNU General Public License for more details.                             //
//                                                                           //
//  You should have received a copy of the GNU General Public License        //
//  along with this program; if not, write to the Free Software              //
//  Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307 USA //
//  ------------------------------------------------------------------------ //
// Author: Kazumi Ono (AKA onokazu)                                          //
// URL: http://www.myweb.ne.jp/, http://www.xoops.org/, http://jp.xoops.org/ //
// Project: The XOOPS Project                                                //
// ------------------------------------------------------------------------- //
/**
 * Administration of users, main file
 *
 * One entry for all user administration, with the standard IPF interaction:
 * a filterable list, an add/edit form, delete and reactivate actions, and
 * mailing the selected users or all users matching the filter. This replaces
 * the former Find Users and Mail Users entries.
 *
 * @copyright	http://www.xoops.org/ The XOOPS Project
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license	LICENSE.txt
 * @package	Administration
 * @since	XOOPS
 * @author	http://www.xoops.org The XOOPS Project
 * @author	modified by UnderDog <underdog@impresscms.org>
 */
if (!is_object(icms::$user) || !is_object($icmsModule) || !icms::$user->isAdmin($icmsModule->getVar('mid'))) {
	exit("Access Denied");
}

include_once ICMS_ROOT_PATH . '/modules/system/admin/users/users.php';
include_once ICMS_ROOT_PATH . '/modules/system/admin/users/class/filter.php';
include_once ICMS_ROOT_PATH . '/modules/system/admin/users/class/controller.php';
icms_loadLanguageFile('system', 'common');

/** @var SystemUsersHandler $users_handler */
$users_handler = icms_getModuleHandler('users', 'system');

/* the operations of this page; the legacy names are kept for old links */
$valid_ops = array(
	'list', 'filter', 'filter_reset', 'mod', 'adduser', 'del', 'del_ok', 'with_selected_actions',
	'delete_many_ok', 'mailfiltered', 'mailsend', 'reactivate', 'reactivate_ok', 'synchronize',
	'modifyUser', 'delUser');
$op = isset($_POST['op']) && is_string($_POST['op']) ? $_POST['op'] : (isset($_GET['op']) && is_string($_GET['op']) ? $_GET['op'] : 'list');
if (!in_array($op, $valid_ops, true)) {
	$op = 'list';
}
$aliases = array('modifyUser' => 'mod', 'delUser' => 'del');
if (isset($aliases[$op])) {
	$op = $aliases[$op];
}
$uid = isset($_POST['uid']) ? (int) $_POST['uid'] : (isset($_GET['uid']) ? (int) $_GET['uid'] : 0);

/**
 * Stop unless the request carries a valid security token
 */
$require_token = function () {
	if (!icms::$security->check()) {
		redirect_header('admin.php?fct=users', 3, implode('<br />', icms::$security->getErrors()));
	}
};

switch ($op) {
	case 'filter':
		$values = isset($_POST['filter']) && is_array($_POST['filter']) ? $_POST['filter'] : array();
		$filter = new SystemUsersFilter($values);
		$filter->toSession();
		redirect_header('admin.php?fct=users', 0, _AM_USERS_FILTER_APPLIED);
		break;

	case 'filter_reset':
		SystemUsersFilter::clearSession();
		redirect_header('admin.php?fct=users', 0, _AM_USERS_FILTER_CLEARED);
		break;

	case 'mod':
		$userObj = $users_handler->get($uid);
		if ($uid > 0 && $userObj->isNew()) {
			redirect_header('admin.php?fct=users', 3, _AM_USERDONEXIT);
		}
		if (!SystemUsersHandler::mayEdit($userObj, icms::$user)) {
			redirect_header('admin.php?fct=users', 3, _NOPERM);
		}
		icms_cp_header();
		system_users_title();
		system_users_edit_form($userObj, $users_handler);
		icms_cp_footer();
		break;

	case 'adduser':
		$require_token();
		$controller = new SystemUsersController($users_handler);
		$controller->storeFromDefaultForm(_AM_USERS_CREATED, _AM_USERS_MODIFIED, 'admin.php?fct=users');
		break;

	case 'del':
		$userObj = $users_handler->get($uid);
		if ($userObj->isNew()) {
			redirect_header('admin.php?fct=users', 3, _AM_USERDONEXIT);
		}
		icms_cp_header();
		system_users_title();
		if ($userObj->isWebmaster()) {
			icms_core_Message::error(sprintf(_AM_ADMIN_CAN_NOT_BE_DELETEED . ' (' . _AM_NICKNAME . ': %s)', $userObj->getVar('uname')));
		} else {
			icms_core_Message::confirm(
				array('fct' => 'users', 'op' => 'del_ok', 'uid' => (int) $userObj->getVar('uid')),
				'admin.php', sprintf(_AM_AYSYWTDU, $userObj->getVar('uname')) . '<br />' . _AM_BYTHIS, _DELETE);
		}
		icms_cp_footer();
		break;

	case 'del_ok':
		$require_token();
		list($deleted, $message) = $users_handler->deleteUser($uid);
		redirect_header('admin.php?fct=users', $deleted ? 1 : 3, $deleted ? _AM_DBUPDATED : $message);
		break;

	case 'with_selected_actions':
		$action = isset($_POST['selected_action']) && is_string($_POST['selected_action']) ? $_POST['selected_action'] : '';
		$params = system_users_mail_params();
		if (count($params['uids']) == 0) {
			redirect_header('admin.php?fct=users', 3, _AM_NOUSERS);
		}
		if ($action == 'mail') {
			system_users_mail_form($params);
		} elseif ($action == 'delete') {
			system_users_delete_many_confirm($params['uids']);
		} else {
			redirect_header('admin.php?fct=users', 3, _AM_NOUSERS);
		}
		break;

	case 'delete_many_ok':
		$require_token();
		$uids = isset($_POST['memberslist_id']) && is_array($_POST['memberslist_id']) ? array_map('intval', $_POST['memberslist_id']) : array();
		$messages = array();
		foreach (array_unique($uids) as $del_uid) {
			if ($del_uid > 0) {
				list(, $messages[]) = $users_handler->deleteUser($del_uid);
			}
		}
		icms_cp_header();
		system_users_title();
		echo count($messages) > 0 ? implode('<br />', $messages) : _AM_NOUSERS;
		echo '<br /><br /><a href="admin.php?fct=users">' . _AM_USERS_BACK_TO_LIST . '</a>';
		icms_cp_footer();
		break;

	case 'mailfiltered':
		$params = system_users_mail_params();
		$params['scope'] = 'filter';
		$params['uids'] = array();
		system_users_mail_form($params);
		break;

	case 'mailsend':
		$require_token();
		system_users_mail_send(system_users_mail_params());
		break;

	case 'reactivate':
		$userObj = $users_handler->get($uid);
		if ($userObj->isNew()) {
			redirect_header('admin.php?fct=users', 3, _AM_USERDONEXIT);
		}
		icms_cp_header();
		system_users_title();
		icms_core_Message::confirm(
			array('fct' => 'users', 'op' => 'reactivate_ok', 'uid' => (int) $userObj->getVar('uid')),
			'admin.php', sprintf(_AM_USERS_REACTIVATE_CONFIRM, $userObj->getVar('uname')), _AM_USERS_REACTIVATE);
		icms_cp_footer();
		break;

	case 'reactivate_ok':
		$require_token();
		if (!$users_handler->reactivateUser($uid)) {
			redirect_header('admin.php?fct=users', 3, _AM_CNUUSER);
		}
		redirect_header('admin.php?fct=users&amp;op=mod&amp;uid=' . $uid, 1, _AM_DBUPDATED);
		break;

	case 'synchronize':
		$require_token();
		$type = isset($_POST['type']) && $_POST['type'] === 'all users' ? 'all users' : 'user';
		$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
		synchronize($id, $type);
		break;

	case 'list':
	default:
		// shortcuts from other pages: admin.php?fct=users&group=<id> or &status=<status>
		if (isset($_GET['group']) || isset($_GET['status'])) {
			$values = array();
			if (isset($_GET['group'])) {
				$values['groups'] = array((int) $_GET['group']);
			}
			if (isset($_GET['status']) && is_string($_GET['status'])) {
				$values['status'] = $_GET['status'];
			}
			$filter = new SystemUsersFilter($values);
			$filter->toSession();
			redirect_header('admin.php?fct=users', 0, _AM_USERS_FILTER_APPLIED);
		}
		icms_cp_header();
		system_users_title();
		system_users_list($users_handler);
		icms_cp_footer();
		break;
}

/**
 * Show the filter and the list of users
 *
 * @param SystemUsersHandler $users_handler
 */
function system_users_list($users_handler) {
	$filter = SystemUsersFilter::fromSession();

	// only allow sorting on real columns: the table uses the value in ORDER BY
	$sortable = array('login_name', 'uname', 'name', 'email', 'user_regdate', 'last_login', 'posts', 'level');
	$checks = array(
		'users_sortsel' => $sortable, 'tbl_SystemUsers_sortsel' => $sortable,
		'users_ordersel' => array('ASC', 'DESC'), 'tbl_SystemUsers_ordersel' => array('ASC', 'DESC'));
	foreach ($checks as $key => $allowed) {
		if (isset($_GET[$key]) && !in_array($_GET[$key], $allowed, true)) {
			unset($_GET[$key]);
		}
		if (isset($_COOKIE[$key]) && !in_array($_COOKIE[$key], $allowed, true)) {
			unset($_COOKIE[$key]);
		}
	}

	$table = new icms_ipf_view_Table($users_handler, $filter->getCriteria(), array('edit'));
	$table->addColumn(new icms_ipf_view_Column('login_name', _GLOBAL_LEFT));
	$table->addColumn(new icms_ipf_view_Column('uname', _GLOBAL_LEFT, false, 'getUnameLink'));
	$table->addColumn(new icms_ipf_view_Column('name', _GLOBAL_LEFT));
	$table->addColumn(new icms_ipf_view_Column('email', _GLOBAL_LEFT, false, 'getEmailLink'));
	$table->addColumn(new icms_ipf_view_Column('groups', _GLOBAL_LEFT, false, 'getGroupNames', false, _US_GROUPS, false));
	$table->addColumn(new icms_ipf_view_Column('user_regdate', 'center', 110, 'getRegdateFormatted'));
	$table->addColumn(new icms_ipf_view_Column('last_login', 'center', 130, 'getLastLoginFormatted'));
	$table->addColumn(new icms_ipf_view_Column('posts', 'center', 60, 'getPostsFormatted'));
	$table->addColumn(new icms_ipf_view_Column('level', 'center', 80, 'getStatusLabel'));
	$table->addCustomAction('getReactivateLink');
	$table->addCustomAction('getUserDeleteLink');
	$table->addIntroButton('adduser', 'admin.php?fct=users&amp;op=mod', _AM_ADDUSER);
	$table->addQuickSearch(array('login_name', 'uname', 'email'));
	$table->addWithSelectedActions(array('mail' => _AM_USERS_MAIL_SELECTED, 'delete' => _DELETE));
	$table->addActionButton('mailfiltered', false, _AM_USERS_MAIL_FILTERED_BUTTON);
	$table->setDefaultSort('uname');
	$table->setDefaultOrder('ASC');

	$filterForm = $filter->getForm();
	echo '<details' . ($filter->isActive() ? ' open="open"' : '') . ' style="margin-bottom: 12px;"><summary><strong>'
		. _AM_USERS_FILTER . '</strong>' . ($filter->isActive() ? ' (' . _AM_USERS_FILTER_ON . ')' : '') . '</summary>';
	$filterForm->display();
	echo '</details>';
	echo $table->fetch();
}

/**
 * Show the add / edit form for a user
 *
 * @param SystemUsers $userObj
 * @param SystemUsersHandler $users_handler
 */
function system_users_edit_form($userObj, $users_handler) {
	global $icmsConfigUser;
	$isNew = $userObj->isNew();

	if (!$isNew && $userObj->isRemoved()) {
		icms_core_Message::warning(_AM_USERS_REMOVED_NOTICE . ' <a href="' . $userObj->getAdminUrl('reactivate') . '">' . _AM_USERS_REACTIVATE . '</a>', '', true);
	} elseif (!$isNew && !$userObj->isActiveUser()) {
		icms_core_Message::warning(_AM_USERS_INACTIVE_NOTICE . ' <a href="' . $userObj->getAdminUrl('reactivate') . '">' . _AM_USERS_REACTIVATE . '</a>', '', true);
	}

	$title = $isNew ? _AM_ADDUSER : _AM_UPDATEUSER . ': ' . $userObj->getVar('uname');
	$form = $userObj->getSecureForm($title, 'adduser', 'admin.php?fct=users', $isNew ? _AM_ADDUSER : _AM_UPDATEUSER, 'location.href=\'admin.php?fct=users\'');

	if (!$isNew) {
		$form->addElement(new icms_form_elements_Label(_AM_USERID, (int) $userObj->getVar('uid')));
	}

	// password: required for a new user, "for changes only" when editing
	$pass_class = '';
	if (!empty($icmsConfigUser['pass_level']) && $icmsConfigUser['pass_level'] > 20) {
		icms_PasswordMeter('password_adv', 'login_name');
		$pass_class = 'password_adv';
	}
	$pwd = new icms_form_elements_Password($isNew ? _AM_PASSWORD : _AM_PASSWORD . ' ' . _AM_CHANGEONLY, 'password', 25, 255, '', false, $pass_class);
	$pwd2 = new icms_form_elements_Password(_AM_RETYPEPD, 'pass2', 25, 255);
	if ($isNew) {
		$form->addElement($pwd, false, false, true);
		$form->addElement($pwd2, false, false, true);
	} else {
		$form->addElement($pwd);
		$form->addElement($pwd2);
	}

	// groups: only the groups the acting administrator may assign
	$current = $isNew ? array(ICMS_GROUP_USERS) : $userObj->getGroupIds();
	$assignable = $users_handler->getAssignableGroups(icms::$user);
	if ($assignable === null) {
		$form->addElement(new icms_form_elements_Label(_US_GROUPS, $isNew ? '' : $userObj->getGroupNames()));
	} else {
		$groups = new icms_form_elements_Select(_US_GROUPS, 'groups', array_intersect($current, array_keys($assignable)), 5, true);
		$groups->addOptionArray($assignable);
		$form->addElement($groups);
	}

	$form->display();

	if (!$isNew) {
		echo '<br /><strong>' . _AM_USERPOST . '</strong><br /><br />'
			. '<table><tr><td>' . _AM_COMMENTS . '</td><td>' . $userObj->getPostsFormatted() . '</td></tr></table>'
			. '<br />' . _AM_PTBBTSDIYT . '<br />'
			. '<form action="admin.php" method="post">'
			. '<input type="hidden" name="id" value="' . (int) $userObj->getVar('uid') . '" />'
			. '<input type="hidden" name="type" value="user" />'
			. '<input type="hidden" name="fct" value="users" />'
			. '<input type="hidden" name="op" value="synchronize" />'
			. icms::$security->getTokenHTML()
			. '<input type="submit" value="' . _AM_SYNCHRONIZE . '" />'
			. '</form>';
	}
}

/**
 * Ask to confirm the deletion of several users
 *
 * @param array $uids
 */
function system_users_delete_many_confirm(array $uids) {
	$member_handler = icms::handler('icms_member');
	$criteria = new icms_db_criteria_Item('uid', '(' . implode(',', array_map('intval', $uids)) . ')', 'IN');
	$names = array();
	$hidden = '';
	foreach ($member_handler->getUserList($criteria) as $id => $uname) {
		$names[] = '<a href="' . ICMS_URL . '/userinfo.php?uid=' . (int) $id . '" rel="external">' . $uname . '</a>';
		$hidden .= '<input type="hidden" name="memberslist_id[]" value="' . (int) $id . '" />';
	}
	icms_cp_header();
	system_users_title();
	if (count($names) == 0) {
		echo _AM_NOUSERS;
	} else {
		echo '<div class="confirmMsg"><h4>' . sprintf(_AM_AYSYWTDU, ' ' . implode(', ', $names) . ' ') . '</h4>'
			. _AM_BYTHIS . '<br /><br /><form action="admin.php" method="post">'
			. '<input type="hidden" name="fct" value="users" />'
			. '<input type="hidden" name="op" value="delete_many_ok" />'
			. icms::$security->getTokenHTML()
			. $hidden
			. '<input type="submit" value="' . _DELETE . '" /> '
			. '<input type="button" value="' . _CANCEL . '" onclick="location.href=\'admin.php?fct=users\'" />'
			. '</form></div>';
	}
	icms_cp_footer();
}
