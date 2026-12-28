<?php
// $Id: users.php 12313 2013-09-15 21:14:35Z skenow $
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
 * Administration of users, helper functions: post synchronisation and mailing
 *
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license		LICENSE.txt
 * @package		System
 * @subpackage	Users
 */
if (!is_object(icms::$user)
	|| !is_object($icmsModule)
	|| !icms::$user->isAdmin($icmsModule->getVar('mid'))
) {
	exit('Access Denied');
}

/** number of recipients per mailing batch */
define('SYSTEM_USERS_MAIL_BATCH', 100);

/**
 * Update count of posts in comments and bb_posts (old forums)
 *
 * @param int $id	Unique ID of the member to synchronize
 * @param str $type	'user' or 'all users'
 */
function synchronize($id, $type) {
	switch($type) {
		case 'user':
			// Array of tables from which to count 'posts'
			$tables = array();
			// Count comments (approved only: com_status == XOOPS_COMMENT_ACTIVE)
			include_once ICMS_INCLUDE_PATH . '/comment_constants.php';
			$tables[] = array ('table_name' => 'xoopscomments', 'uid_column' => 'com_uid', 'criteria' => new icms_db_criteria_Item('com_status', XOOPS_COMMENT_ACTIVE));
			// Count forum posts
			$tables[] = array ('table_name' => 'bb_posts', 'uid_column' => 'uid');
			$total_posts = 0;
			foreach ($tables as $table) {
				$criteria = new icms_db_criteria_Compo();
				$criteria->add (new icms_db_criteria_Item($table['uid_column'], $id));
				if (!empty($table['criteria'])) {$criteria->add ($table['criteria']);}
				$sql = "SELECT COUNT(*) AS total FROM " . icms::$xoopsDB->prefix($table['table_name']) . ' ' . $criteria->renderWhere();
				if ($result = icms::$xoopsDB->query($sql)) {
					if ($row = icms::$xoopsDB->fetchArray($result)) {$total_posts = $total_posts + $row['total'];}
				}
			}
			$sql = "UPDATE " . icms::$xoopsDB->prefix("users") . " SET posts = '". (int) $total_posts . "' WHERE uid = '". (int) $id . "'";
			if (!$result = icms::$xoopsDB->query($sql)) {exit(sprintf(_AM_CNUUSER . ' %s', (int) $id));}
			break;

		case 'all users':
			$sql = "SELECT uid FROM " . icms::$xoopsDB->prefix('users') . "";
			if (!$result = icms::$xoopsDB->query($sql)) {exit(_AM_CNGUSERID);}
			while ($row = icms::$xoopsDB->fetchArray($result)) {
				$id = $row['uid'];
				synchronize($id, "user");
			}
			break;

		default:
			break;
	}
	redirect_header('admin.php?fct=users&amp;op=mod&amp;uid=' . (int) $id, 1, _AM_DBUPDATED);
	exit();
}

/**
 * Read the mailing parameters from the posted data
 *
 * @return array
 */
function system_users_mail_params() {
	global $icmsConfig;
	$scope = (isset($_POST['mail_scope']) && $_POST['mail_scope'] === 'filter') ? 'filter' : 'selected';

	$uids = array();
	foreach (array('mail_to_user', 'selected_icms_persistableobjects') as $key) {
		if (isset($_POST[$key]) && is_array($_POST[$key])) {
			$uids = array_merge($uids, $_POST[$key]);
		}
	}
	$uids = array_values(array_unique(array_filter(array_map('intval', $uids), function ($uid) {
		return $uid > 0;
	})));

	$send_to = array();
	if (isset($_POST['mail_send_to']) && is_array($_POST['mail_send_to'])) {
		$send_to = array_values(array_intersect(array('mail', 'pm'), $_POST['mail_send_to']));
	}

	$text = function ($key, $default = '') {
		return (isset($_POST[$key]) && is_scalar($_POST[$key])) ? trim((string) $_POST[$key]) : $default;
	};
	$fromemail = !empty($icmsConfig['adminmail']) ? $icmsConfig['adminmail'] : icms::$user->getVar('email', 'n');

	return array(
		'scope' => $scope,
		'uids' => $uids,
		'send_to' => $send_to,
		'fromname' => $text('mail_fromname', $icmsConfig['sitename']),
		'fromemail' => $text('mail_fromemail', $fromemail),
		'subject' => $text('mail_subject'),
		'body' => $text('mail_body'),
		'include_nomail' => !empty($_POST['mail_include_nomail']) ? 1 : 0,
		'start' => isset($_POST['mail_start']) ? max(0, (int) $_POST['mail_start']) : 0,
	);
}

/**
 * Criteria for the recipients of a mailing
 *
 * Removed users never get mail. Users who do not accept mail are skipped,
 * unless the administrator chose to include them.
 *
 * @param array $params see system_users_mail_params()
 * @return icms_db_criteria_Compo
 */
function system_users_mail_criteria(array $params) {
	include_once ICMS_MODULES_PATH . '/system/admin/users/class/filter.php';
	if ($params['scope'] == 'filter') {
		$criteria = SystemUsersFilter::fromSession()->getCriteria();
	} else {
		$criteria = new icms_db_criteria_Compo();
		$uids = count($params['uids']) > 0 ? $params['uids'] : array(0);
		$criteria->add(new icms_db_criteria_Item('uid', '(' . implode(',', array_map('intval', $uids)) . ')', 'IN'));
	}
	$criteria->add(new icms_db_criteria_Item('level', 0, '>='));
	if (!$params['include_nomail']) {
		$criteria->add(new icms_db_criteria_Item('user_mailok', 1));
	}
	return $criteria;
}

/**
 * Hidden fields that carry the mailing to the next step
 *
 * @param icms_form_Theme $form
 * @param array $params
 * @param bool $withMessage also carry from-name, subject, body etc.
 */
function system_users_mail_hidden(&$form, array $params, $withMessage) {
	$esc = function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES, _CHARSET);
	};
	$form->addElement(new icms_form_elements_Hidden('mail_scope', $params['scope']));
	foreach ($params['uids'] as $uid) {
		$form->addElement(new icms_form_elements_Hidden('mail_to_user[]', (int) $uid));
	}
	if ($withMessage) {
		foreach (array('fromname', 'fromemail', 'subject', 'body') as $key) {
			$form->addElement(new icms_form_elements_Hidden('mail_' . $key, $esc($params[$key])));
		}
		foreach ($params['send_to'] as $v) {
			$form->addElement(new icms_form_elements_Hidden('mail_send_to[]', $esc($v)));
		}
		$form->addElement(new icms_form_elements_Hidden('mail_include_nomail', (int) $params['include_nomail']));
	}
}

/**
 * Show the form to mail the selected users, or all users matching the filter
 *
 * @param array $params see system_users_mail_params()
 */
function system_users_mail_form(array $params) {
	global $icmsConfig;
	$member_handler = icms::handler('icms_member');

	$form = new icms_form_Theme(_AM_USERS_MAIL_TITLE, 'mailusers', 'admin.php?fct=users', 'post', true);
	system_users_mail_hidden($form, $params, false);

	if ($params['scope'] == 'filter') {
		$count = $member_handler->getUserCount(system_users_mail_criteria(array_merge($params, array('include_nomail' => 1))));
		$form->addElement(new icms_form_elements_Label(_AM_USERS_MAIL_TO, sprintf(_AM_USERS_MAIL_FILTERED, icms_conv_nr2local($count))));
	} else {
		if (count($params['uids']) == 0) {
			redirect_header('admin.php?fct=users', 3, _AM_NOUSERS);
		}
		$names = array();
		$criteria = new icms_db_criteria_Item('uid', '(' . implode(',', $params['uids']) . ')', 'IN');
		foreach ($member_handler->getUserList($criteria) as $uid => $uname) {
			$names[] = '<a href="' . ICMS_URL . '/userinfo.php?uid=' . (int) $uid . '" rel="external">' . $uname . '</a>';
		}
		$form->addElement(new icms_form_elements_Label(_AM_USERS_MAIL_TO, implode(', ', $names)));
	}

	$form->addElement(new icms_form_elements_Text(_AM_USERS_MAIL_FROMNAME, 'mail_fromname', 30, 255, htmlspecialchars($icmsConfig['sitename'], ENT_QUOTES, _CHARSET)));
	$form->addElement(new icms_form_elements_Text(_AM_USERS_MAIL_FROMEMAIL, 'mail_fromemail', 30, 255, htmlspecialchars($params['fromemail'], ENT_QUOTES, _CHARSET)));
	$subject_caption = _AM_USERS_MAIL_SUBJECT . "<br /><br /><span style='font-size:x-small;font-weight:bold;'>" . _AM_USERS_MAIL_TAGS
		. "</span><br /><span style='font-size:x-small;font-weight:normal;'>" . _AM_USERS_MAIL_TAGS2 . "</span>";
	$subject = new icms_form_elements_Text($subject_caption, 'mail_subject', 50, 255);
	$form->addElement($subject, true);
	$body_caption = _AM_USERS_MAIL_BODY . "<br /><br /><span style='font-size:x-small;font-weight:bold;'>" . _AM_USERS_MAIL_TAGS
		. "</span><br /><span style='font-size:x-small;font-weight:normal;'>" . _AM_USERS_MAIL_TAGS1 . "<br />" . _AM_USERS_MAIL_TAGS2
		. "<br />" . _AM_USERS_MAIL_TAGS3 . "<br />" . _AM_USERS_MAIL_TAGS4 . "</span>";
	$form->addElement(new icms_form_elements_Textarea($body_caption, 'mail_body', '', 10), true);
	$to = new icms_form_elements_Checkbox(_AM_USERS_MAIL_SENDTO, 'mail_send_to', 'mail');
	$to->addOption('mail', _AM_EMAIL);
	$to->addOption('pm', _AM_USERS_PM);
	$form->addElement($to);
	$include = new icms_form_elements_Checkbox('', 'mail_include_nomail', 0);
	$include->addOption(1, _AM_USERS_MAIL_INCLUDE_NOMAIL);
	$form->addElement($include);
	$form->addElement(new icms_form_elements_Hidden('mail_start', 0));
	$form->addElement(new icms_form_elements_Hidden('op', 'mailsend'));
	$form->addElement(new icms_form_elements_Button('', 'mail_submit', _SEND, 'submit'));

	icms_cp_header();
	system_users_title();
	$form->display();
	icms_cp_footer();
}

/**
 * Send one batch of a mailing, and offer the next batch
 *
 * E-mail goes to every recipient; private messages only to active users.
 *
 * @param array $params see system_users_mail_params()
 */
function system_users_mail_send(array $params) {
	$member_handler = icms::handler('icms_member');
	$criteria = system_users_mail_criteria($params);
	$total = $member_handler->getUserCount($criteria);
	$criteria->setSort('uid');
	$criteria->setOrder('ASC');
	$criteria->setStart($params['start']);
	$criteria->setLimit(SYSTEM_USERS_MAIL_BATCH);
	$recipients = $member_handler->getUsers($criteria);

	icms_cp_header();
	system_users_title();
	if ($params['subject'] === '' || $params['body'] === '' || count($params['send_to']) == 0) {
		icms_core_Message::error(_AM_YMCACF);
		icms_cp_footer();
		return;
	}
	if (count($recipients) == 0) {
		echo '<h4>' . _AM_USERS_MAIL_NOMATCH . '</h4>';
		icms_cp_footer();
		return;
	}

	foreach ($params['send_to'] as $method) {
		$mailer = new icms_messaging_Handler();
		$count = 0;
		foreach ($recipients as $recipient) {
			if ($method == 'pm' && (int) $recipient->getVar('level') < 1) {
				continue;
			}
			$mailer->setToUsers($recipient);
			$count++;
		}
		if ($count == 0) {
			continue;
		}
		if ($method == 'mail') {
			$mailer->useMail();
			$mailer->setFromName($params['fromname']);
			$mailer->setFromEmail($params['fromemail']);
		} else {
			$mailer->usePM();
		}
		$mailer->setSubject($params['subject']);
		$mailer->setBody($params['body']);
		$mailer->send(true);
		echo $mailer->getSuccess();
		echo $mailer->getErrors();
		unset($mailer);
	}

	$next = $params['start'] + SYSTEM_USERS_MAIL_BATCH;
	if ($total > $next) {
		$form = new icms_form_Theme(_AM_USERS_MAIL_TITLE, 'mailusers', 'admin.php?fct=users', 'post', true);
		system_users_mail_hidden($form, $params, true);
		$form->addElement(new icms_form_elements_Label(_AM_USERS_MAIL_SENT, sprintf(_AM_USERS_MAIL_SENTNUM, $params['start'] + 1, $next, $total)));
		$form->addElement(new icms_form_elements_Hidden('mail_start', $next));
		$form->addElement(new icms_form_elements_Hidden('op', 'mailsend'));
		$form->addElement(new icms_form_elements_Button('', 'mail_submit', _AM_USERS_MAIL_NEXT, 'submit'));
		$form->display();
	} else {
		echo '<h4>' . _AM_USERS_MAIL_DONE . '</h4>';
	}
	icms_cp_footer();
}

/**
 * The title of the users admin pages
 */
function system_users_title() {
	echo '<div class="CPbigTitle" style="background-image: url(' . ICMS_MODULES_URL
		. '/system/admin/users/images/users_big.png)">' . _MD_AM_USER . '</div><br />';
}
