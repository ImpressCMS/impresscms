<?php
/**
 * IPF classes for the user administration of the system module
 *
 * The admin side of the users table, as an IPF entity and handler, so that the
 * Users admin entry can use the standard IPF table, form and controller.
 * The core user entity (Icms\Member\User\Entity) is not changed: storing and
 * deleting go through the core member handler, so all core side effects stay.
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		System
 * @subpackage	Users
 * @since		2.1
 */

defined('ICMS_ROOT_PATH') or die('ImpressCMS root path not defined');

include_once ICMS_ROOT_PATH . '/modules/system/constants.php';
include_once ICMS_ROOT_PATH . '/include/notification_constants.php';
icms_loadLanguageFile('core', 'user');
icms_loadLanguageFile('core', 'notification');
icms_loadLanguageFile('system', 'users', true);

/**
 * A user, as the administrator sees it
 *
 * The password hash (pass) and its salt / encryption columns are deliberately
 * not part of this entity: they are never rendered in a form and never taken
 * from posted data. A new password is passed with setNewPassword().
 *
 * @package		System
 * @subpackage	Users
 */
class SystemUsers extends \Icms\Ipf\Entity {

	/** user levels */
	const LEVEL_REMOVED = -1;
	const LEVEL_INACTIVE = 0;
	const LEVEL_ACTIVE = 1;

	/** @var string|null new password and its confirmation, as typed (not hashed) */
	public $newPassword = null;
	public $newPassword2 = null;

	/** @var array|null group ids to store; null keeps the current groups */
	public $groupsToStore = null;

	/**
	 * @param SystemUsersHandler $handler
	 */
	public function __construct(&$handler) {
		global $icmsConfig, $icmsConfigUser;
		parent::__construct($handler);
		$defaultTz = isset($icmsConfig['default_TZ']) ? $icmsConfig['default_TZ'] : '0';
		$defaultLanguage = isset($icmsConfig['language']) ? $icmsConfig['language'] : '';

		$this->initVar('uid', XOBJ_DTYPE_INT, 0, false, null, '', false, _AM_USERID);
		$this->initVar('login_name', XOBJ_DTYPE_TXTBOX, '', true, 255, '', false, _AM_LOGINNAME, '', true);
		$this->initVar('uname', XOBJ_DTYPE_TXTBOX, '', true, 255, '', false, _AM_NICKNAME, '', true);
		$this->initVar('name', XOBJ_DTYPE_TXTBOX, '', false, 60, '', false, _AM_NAME, '', true);
		$this->initVar('email', XOBJ_DTYPE_TXTBOX, '', true, 255, '', false, _AM_EMAIL, '', true);
		$this->initVar('user_viewemail', XOBJ_DTYPE_INT, 0, false, null, '', false, _AM_AOUTVTEAD);
		$this->initVar('url', XOBJ_DTYPE_TXTBOX, '', false, 255, '', false, _AM_URL);
		$this->initVar('timezone_offset', XOBJ_DTYPE_OTHER, $defaultTz, false, null, '', false, _US_TIMEZONE);
		$this->initVar('user_icq', XOBJ_DTYPE_TXTBOX, '', false, 15, '', false, _AM_ICQ);
		$this->initVar('user_aim', XOBJ_DTYPE_TXTBOX, '', false, 18, '', false, _AM_AIM);
		$this->initVar('user_yim', XOBJ_DTYPE_TXTBOX, '', false, 25, '', false, _AM_YIM);
		$this->initVar('user_msnm', XOBJ_DTYPE_TXTBOX, '', false, 100, '', false, _AM_MSNM);
		$this->initVar('user_from', XOBJ_DTYPE_TXTBOX, '', false, 100, '', false, _AM_LOCATION);
		$this->initVar('user_occ', XOBJ_DTYPE_TXTBOX, '', false, 100, '', false, _AM_OCCUPATION);
		$this->initVar('user_intrest', XOBJ_DTYPE_TXTBOX, '', false, 150, '', false, _AM_INTEREST);
		$this->initVar('user_sig', XOBJ_DTYPE_TXTAREA, '', false, null, '', false, _AM_SIGNATURE);
		$this->initVar('attachsig', XOBJ_DTYPE_INT, 0, false, null, '', false, _US_SHOWSIG);
		$this->initVar('umode', XOBJ_DTYPE_OTHER, 'nest', false, null, '', false, _US_CDISPLAYMODE);
		$this->initVar('uorder', XOBJ_DTYPE_INT, 0, false, null, '', false, _US_CSORTORDER);
		$this->initVar('notify_method', XOBJ_DTYPE_INT, XOOPS_NOTIFICATION_METHOD_PM, false, null, '', false, _NOT_NOTIFYMETHOD);
		$this->initVar('notify_mode', XOBJ_DTYPE_INT, XOOPS_NOTIFICATION_MODE_SENDALWAYS, false, null, '', false, _NOT_NOTIFYMODE);
		$this->initVar('bio', XOBJ_DTYPE_TXTAREA, '', false, null, '', false, _US_EXTRAINFO);
		$this->initVar('rank', XOBJ_DTYPE_INT, 0, false, null, '', false, _AM_RANK);
		$this->initVar('user_mailok', XOBJ_DTYPE_INT, 1, false, null, '', false, _US_MAILOK);
		$this->initVar('language', XOBJ_DTYPE_OTHER, $defaultLanguage, false, null, '', false, _US_SELECT_LANG);

		// shown in the list, not editable in the form
		$this->initVar('user_regdate', XOBJ_DTYPE_INT, 0, false, null, '', false, _AM_USERS_REGDATE, '', true, true, false);
		$this->initVar('last_login', XOBJ_DTYPE_INT, 0, false, null, '', false, _AM_USERS_LASTLOGIN, '', true, true, false);
		$this->initVar('posts', XOBJ_DTYPE_INT, 0, false, null, '', false, _AM_USERS_POSTS, '', true, true, false);
		$this->initVar('level', XOBJ_DTYPE_TXTBOX, self::LEVEL_ACTIVE, false, 3, '', false, _AM_USERS_STATUS, '', true, true, false);
		$this->initVar('user_avatar', XOBJ_DTYPE_TXTBOX, 'blank.gif', false, 30, '', false, _AM_AVATAR, '', false, true, false);
		$this->initVar('theme', XOBJ_DTYPE_OTHER, '', false, null, '', false, _AM_THEME, '', false, true, false);

		$this->setControl('user_viewemail', 'yesno');
		$this->setControl('attachsig', 'yesno');
		$this->setControl('user_mailok', 'yesno');
		$this->setControl('timezone_offset', 'timezone');
		$this->setControl('language', 'language');
		$this->setControl('bio', 'textarea');
		$this->setControl('user_sig', (isset($icmsConfigUser['allow_htsig']) && $icmsConfigUser['allow_htsig']) ? 'dhtmltextarea' : 'textarea');
		$this->setControl('umode', array('options' => array('nest' => _NESTED, 'flat' => _FLAT, 'thread' => _THREADED)));
		$this->setControl('uorder', array('options' => array('0' => _OLDESTFIRST, '1' => _NEWESTFIRST)));
		$this->setControl('notify_method', array('options' => array(
			XOOPS_NOTIFICATION_METHOD_DISABLE => _NOT_METHOD_DISABLE,
			XOOPS_NOTIFICATION_METHOD_PM => _NOT_METHOD_PM,
			XOOPS_NOTIFICATION_METHOD_EMAIL => _NOT_METHOD_EMAIL)));
		$this->setControl('notify_mode', array('options' => array(
			XOOPS_NOTIFICATION_MODE_SENDALWAYS => _NOT_MODE_SENDALWAYS,
			XOOPS_NOTIFICATION_MODE_SENDONCETHENDELETE => _NOT_MODE_SENDONCE,
			XOOPS_NOTIFICATION_MODE_SENDONCETHENWAIT => _NOT_MODE_SENDONCEPERLOGIN)));
		$this->setControl('rank', array('options' => $handler->getSpecialRankOptions()));
	}

	/**
	 * The fields an administrator can change through the form
	 *
	 * @return array
	 */
	public static function getEditableFields() {
		return array('login_name', 'uname', 'name', 'email', 'user_viewemail', 'url', 'timezone_offset',
			'user_icq', 'user_aim', 'user_yim', 'user_msnm', 'user_from', 'user_occ', 'user_intrest',
			'user_sig', 'attachsig', 'umode', 'uorder', 'notify_method', 'notify_mode', 'bio', 'rank',
			'user_mailok', 'language');
	}

	/**
	 * Set the password typed in the form (plain text, hashed when stored)
	 *
	 * @param string $password
	 * @param string $confirmation
	 */
	public function setNewPassword($password, $confirmation) {
		$this->newPassword = (string) $password;
		$this->newPassword2 = (string) $confirmation;
	}

	/**
	 * @return bool TRUE when a new password was typed
	 */
	public function hasNewPassword() {
		return $this->newPassword !== null && ($this->newPassword !== '' || $this->newPassword2 !== '');
	}

	/** @return int */
	public function getLevel() {
		return (int) $this->getVar('level', 'n');
	}

	/** @return bool */
	public function isRemoved() {
		return $this->getLevel() < self::LEVEL_INACTIVE;
	}

	/** @return bool */
	public function isActiveUser() {
		return $this->getLevel() > self::LEVEL_INACTIVE;
	}

	/**
	 * @return array group ids this user belongs to
	 */
	public function getGroupIds() {
		return $this->handler->getGroupIdsForUser((int) $this->getVar('uid'));
	}

	/** @return bool TRUE when this user is a member of the Administrators group */
	public function isWebmaster() {
		return in_array(ICMS_GROUP_ADMIN, $this->getGroupIds());
	}

	/**
	 * URL of the admin page for this user
	 *
	 * @param string $op
	 * @return string
	 */
	public function getAdminUrl($op) {
		return ICMS_MODULES_URL . '/system/admin.php?fct=users&amp;op=' . $op . '&amp;uid=' . (int) $this->getVar('uid');
	}

	/* --- list columns --- */

	/** @return string display name linked to the edit form */
	public function getUnameLink() {
		return '<a href="' . $this->getAdminUrl('mod') . '">' . $this->getVar('uname') . '</a>';
	}

	/** @return string */
	public function getEmailLink() {
		$email = $this->getVar('email');
		return $email === '' ? '' : '<a href="mailto:' . $email . '">' . $email . '</a>';
	}

	/** @return string comma separated group names */
	public function getGroupNames() {
		$names = $this->handler->getGroupNameList();
		$ret = array();
		foreach ($this->getGroupIds() as $groupid) {
			if (isset($names[$groupid])) {
				$ret[] = \Icms\Core\DataFilter::htmlSpecialChars($names[$groupid]);
			}
		}
		return implode(', ', $ret);
	}

	/** @return string */
	public function getRegdateFormatted() {
		$regdate = (int) $this->getVar('user_regdate', 'n');
		return $regdate > 0 ? formatTimestamp($regdate, 's') : '-';
	}

	/** @return string */
	public function getLastLoginFormatted() {
		$lastlogin = (int) $this->getVar('last_login', 'n');
		return $lastlogin > 0 ? formatTimestamp($lastlogin, 'm') : '-';
	}

	/** @return string */
	public function getPostsFormatted() {
		return icms_conv_nr2local((int) $this->getVar('posts', 'n'));
	}

	/** @return string */
	public function getStatusLabel() {
		if ($this->isRemoved()) {
			return _AM_USERS_STATUS_REMOVED;
		}
		return $this->isActiveUser() ? _AM_USERS_STATUS_ACTIVE : _AM_USERS_STATUS_INACTIVE;
	}

	/* --- row actions --- */

	/**
	 * Delete link; not for removed users and not for administrators
	 *
	 * @return string
	 */
	public function getUserDeleteLink() {
		if ($this->isRemoved() || $this->isWebmaster()) {
			return '';
		}
		return '<a href="' . $this->getAdminUrl('del') . '"><img src="' . ICMS_IMAGES_SET_URL
			. '/actions/editdelete.png" style="vertical-align: middle;" alt="' . _CO_ICMS_DELETE
			. '" title="' . _CO_ICMS_DELETE . '" /></a>';
	}

	/**
	 * Reactivate link; only for inactive and removed users
	 *
	 * @return string
	 */
	public function getReactivateLink() {
		if ($this->isActiveUser()) {
			return '';
		}
		return '<a href="' . $this->getAdminUrl('reactivate') . '"><img src="' . ICMS_IMAGES_SET_URL
			. '/actions/button_ok.png" style="vertical-align: middle;" alt="' . _AM_USERS_REACTIVATE
			. '" title="' . _AM_USERS_REACTIVATE . '" /></a>';
	}
}

/**
 * Handler for the admin side of the users table
 *
 * @package		System
 * @subpackage	Users
 */
class SystemUsersHandler extends \Icms\Ipf\Handler {

	/** @var array|null group id => name */
	private $_groupNames = null;

	/** @var array uid => array of group ids */
	private $_memberships = array();

	/** @var array|null rank id => title */
	private $_specialRanks = null;

	/**
	 * @param object $db
	 */
	public function __construct($db) {
		parent::__construct($db, 'users', 'uid', 'uname', 'email', 'system');
		$this->table = $this->db->prefix('users');
	}

	/**
	 * Get users, and load their group memberships in one query
	 *
	 * @see \Icms\Ipf\Handler::getObjects()
	 */
	public function getObjects($criteria = null, $id_as_key = false, $as_object = true, $sql = false, $debug = false) {
		$objects = parent::getObjects($criteria, $id_as_key, $as_object, $sql, $debug);
		if ($as_object && count($objects) > 0) {
			$uids = array();
			foreach ($objects as $object) {
				$uids[] = (int) $object->getVar('uid', 'n');
			}
			$this->loadMemberships($uids);
		}
		return $objects;
	}

	/**
	 * Load the group memberships of several users
	 *
	 * @param array $uids
	 */
	public function loadMemberships(array $uids) {
		$uids = array_values(array_filter(array_map('intval', $uids)));
		if (count($uids) == 0) {
			return;
		}
		foreach ($uids as $uid) {
			$this->_memberships[$uid] = array();
		}
		$sql = 'SELECT uid, groupid FROM ' . $this->db->prefix('groups_users_link')
			. ' WHERE uid IN (' . implode(',', $uids) . ')';
		$result = $this->db->query($sql);
		if ($result) {
			while ($row = $this->db->fetchArray($result)) {
				$this->_memberships[(int) $row['uid']][] = (int) $row['groupid'];
			}
		}
	}

	/**
	 * @param int $uid
	 * @return array group ids
	 */
	public function getGroupIdsForUser($uid) {
		$uid = (int) $uid;
		if ($uid <= 0) {
			return array();
		}
		if (!isset($this->_memberships[$uid])) {
			$this->loadMemberships(array($uid));
		}
		return $this->_memberships[$uid];
	}

	/**
	 * @return array group id => group name
	 */
	public function getGroupNameList() {
		if ($this->_groupNames === null) {
			$this->_groupNames = \icms::handler('icms_member')->getGroupList();
		}
		return $this->_groupNames;
	}

	/**
	 * Options for the rank select: special ranks only, as before
	 *
	 * @return array
	 */
	public function getSpecialRankOptions() {
		if ($this->_specialRanks === null) {
			$ranks = icms_getModuleHandler('userrank', 'system')->getList(icms_buildCriteria(array('rank_special' => '1')));
			$this->_specialRanks = count($ranks) > 0 ? array(0 => '--------------') + $ranks : array(0 => _AM_NSRID);
		}
		return $this->_specialRanks;
	}

	/**
	 * The groups an administrator may assign to users
	 *
	 * @param object $actingUser the logged in administrator
	 * @return array|null group id => name, or null when the administrator may not change group membership
	 */
	public function getAssignableGroups($actingUser) {
		$actingGroups = $actingUser->getGroups();
		$gperm_handler = \icms::handler('icms_member_groupperm');
		if (!$gperm_handler->checkRight('system_admin', XOOPS_SYSTEM_GROUP, $actingGroups, 1)) {
			return null;
		}
		$all = $this->getGroupNameList();
		// nobody is a member of the anonymous group
		unset($all[ICMS_GROUP_ANONYMOUS]);
		if (in_array(ICMS_GROUP_ADMIN, $actingGroups)) {
			return $all;
		}
		return array_intersect_key($all, array_flip($gperm_handler->getItemIds('group_manager', $actingGroups)));
	}

	/**
	 * Work out the groups to store for a user
	 *
	 * Groups the acting administrator may not assign are kept as they are, an
	 * administrator cannot take themselves out of the Administrators group, and
	 * a user always ends up in at least one group.
	 *
	 * @param array|null $posted		group ids from the form (null: field not posted)
	 * @param array $current			current group ids of the user (empty for a new user)
	 * @param array|null $assignable	result of getAssignableGroups()
	 * @param bool $isSelf				TRUE when the acting administrator edits their own account
	 * @return array|null group ids, or null to leave membership unchanged
	 */
	public static function resolveGroups($posted, array $current, $assignable, $isSelf = false) {
		$current = array_map('intval', $current);
		if ($assignable === null) {
			// may not manage groups: a new user gets the default group, an existing one keeps theirs
			return count($current) == 0 ? array(ICMS_GROUP_USERS) : null;
		}
		$posted = is_array($posted) ? array_map('intval', $posted) : array();
		$allowed = array_map('intval', array_keys($assignable));

		$groups = array_merge(array_intersect($posted, $allowed), array_diff($current, $allowed));
		if ($isSelf && in_array(ICMS_GROUP_ADMIN, $current) && !in_array(ICMS_GROUP_ADMIN, $groups)) {
			$groups[] = ICMS_GROUP_ADMIN;
		}
		if (count($groups) == 0) {
			$groups[] = ICMS_GROUP_USERS;
		}
		$groups = array_values(array_unique($groups));
		sort($groups);
		return $groups;
	}

	/**
	 * Check that the user can be stored
	 *
	 * @param SystemUsers $obj
	 * @return array error messages, empty when valid
	 */
	public function validate($obj) {
		$errors = array();
		$uid = (int) $obj->getVar('uid', 'n');
		$login_name = trim((string) $obj->getVar('login_name', 'n'));
		$uname = trim((string) $obj->getVar('uname', 'n'));
		$email = trim((string) $obj->getVar('email', 'n'));

		if ($login_name === '' || $uname === '' || $email === '' || ($obj->isNew() && !$obj->hasNewPassword())) {
			$errors[] = _AM_YMCACF;
		}
		if ($email !== '' && !\Icms\Core\DataFilter::checkVar($email, 'email', 0, 1)) {
			$errors[] = _US_INVALIDMAIL;
		}
		if ($uname !== '' && $this->isTaken('uname', $uname, $uid)) {
			$errors[] = _AM_NICKNAME . ' ' . \Icms\Core\DataFilter::htmlSpecialChars($uname) . ' ' . _AM_ALREADY_EXISTS;
		}
		if ($login_name !== '' && $this->isTaken('login_name', $login_name, $uid)) {
			$errors[] = _AM_LOGINNAME . ' ' . \Icms\Core\DataFilter::htmlSpecialChars($login_name) . ' ' . _AM_ALREADY_EXISTS;
		}
		if ($email !== '' && $this->isTaken('email', $email, $uid)) {
			$errors[] = _AM_A_USER_WITH_THIS_EMAIL_ADDRESS . ' "' . \Icms\Core\DataFilter::htmlSpecialChars($email) . '" ' . _AM_ALREADY_EXISTS;
		}
		if ($obj->hasNewPassword()) {
			$errors = array_merge($errors, self::checkPassword($obj->newPassword, $obj->newPassword2, $login_name, $uname));
		}
		return $errors;
	}

	/**
	 * The admin password rules: both fields equal, and the password may not be,
	 * contain or reverse the login name or the display name
	 *
	 * @param string $password
	 * @param string $confirmation
	 * @param string $login_name
	 * @param string $uname
	 * @return array error messages
	 */
	public static function checkPassword($password, $confirmation, $login_name, $uname) {
		$password = (string) $password;
		if ($password !== (string) $confirmation) {
			return array(_AM_STNPDNM);
		}
		if ($password === '') {
			return array(_AM_YMCACF);
		}
		foreach (array((string) $login_name, (string) $uname) as $name) {
			if ($name === '') {
				continue;
			}
			if (mb_stripos($password, $name) !== false
				|| $password === \Icms\Core\DataFilter::utf8_strrev($name, true)
			) {
				return array(_AM_BADPWD);
			}
		}
		return array();
	}

	/**
	 * Is the value already used by another user?
	 *
	 * @param string $field
	 * @param string $value
	 * @param int $uid uid of the user being stored (0 for a new user)
	 * @return bool
	 */
	public function isTaken($field, $value, $uid) {
		$criteria = new \Icms\Db\Criteria\Compo(new \Icms\Db\Criteria\Item($field, $value));
		if ($uid > 0) {
			$criteria->add(new \Icms\Db\Criteria\Item('uid', (int) $uid, '!='));
		}
		return \icms::handler('icms_member')->getUserCount($criteria) > 0;
	}

	/**
	 * May the acting user change this user?
	 *
	 * Only a webmaster may change the account of another webmaster.
	 *
	 * @param SystemUsers $obj
	 * @param object|null $actingUser
	 * @return bool
	 */
	public static function mayEdit($obj, $actingUser) {
		if (!is_object($actingUser)) {
			return false;
		}
		if ($obj->isNew() || !$obj->isWebmaster()) {
			return true;
		}
		if ((int) $obj->getVar('uid', 'n') == (int) $actingUser->getVar('uid')) {
			return true;
		}
		return in_array(ICMS_GROUP_ADMIN, array_map('intval', (array) $actingUser->getGroups()));
	}

	/**
	 * Store the user through the core member handler
	 *
	 * The IPF controller calls this from storeFromDefaultForm().
	 *
	 * @param SystemUsers $obj
	 * @see \Icms\Ipf\Handler::insert()
	 */
	public function insert($obj, $force = false, $checkObject = true, $debug = false) {
		global $icmsConfigUser;

		if (!($obj instanceof SystemUsers)) {
			return false;
		}
		$errors = $this->validate($obj);
		if (count($errors) > 0) {
			foreach ($errors as $error) {
				$obj->setErrors($error);
			}
			return false;
		}

		$member_handler = \icms::handler('icms_member');
		$isNew = $obj->isNew();
		if (!$isNew && !self::mayEdit($obj, \icms::$user)) {
			$obj->setErrors(_NOPERM);
			return false;
		}
		if ($isNew) {
			$user = $member_handler->createUser();
			$user->setVar('level', SystemUsers::LEVEL_ACTIVE);
			$user->setVar('user_avatar', 'blank.gif');
		} else {
			$user = $member_handler->getUser((int) $obj->getVar('uid', 'n'));
			if (!is_object($user)) {
				$obj->setErrors(_AM_USERDONEXIT);
				return false;
			}
		}

		foreach (SystemUsers::getEditableFields() as $field) {
			$user->setVar($field, $obj->getVar($field, 'n'));
		}
		foreach (array('login_name', 'uname', 'email') as $field) {
			$user->setVar($field, trim((string) $obj->getVar($field, 'n')));
		}
		$url = (string) $obj->getVar('url', 'n');
		$user->setVar('url', $url !== '' ? formatURL($url) : '');
		$user->setVar('user_sig', self::cleanSignature((string) $obj->getVar('user_sig', 'n'), $icmsConfigUser));
		foreach (array('user_viewemail', 'attachsig', 'user_mailok') as $flag) {
			$user->setVar($flag, (int) $obj->getVar($flag, 'n') == 1 ? 1 : 0);
		}

		$passwordChanged = $obj->hasNewPassword();
		if ($passwordChanged) {
			$icmspass = new \Icms\Core\Password();
			$user->setVar('pass', $icmspass->encryptPass($obj->newPassword));
			$user->setVar('pass_expired', 0);
		}

		if (!$member_handler->insertUser($user)) {
			$obj->setErrors($isNew ? _AM_CNRNU : _AM_CNUUSER);
			return false;
		}
		$uid = (int) $user->getVar('uid');
		$obj->assignVar('uid', $uid);
		if ($passwordChanged && !$isNew) {
			// password changed: invalidate all remember-me tokens
			\Icms\Auth\Autologin::revokeAll($uid);
		}

		if ($obj->groupsToStore !== null) {
			$failed = $this->storeGroups($uid, $obj->groupsToStore);
			if (count($failed) > 0) {
				$names = array_intersect_key($this->getGroupNameList(), array_flip($failed));
				$obj->setErrors(sprintf(_AM_CNRNU2, implode(', ', $names)));
				return false;
			}
		}
		return true;
	}

	/**
	 * Make the group membership of a user equal to the given groups
	 *
	 * @param int $uid
	 * @param array $groups
	 * @return array group ids that could not be added
	 */
	public function storeGroups($uid, array $groups) {
		$member_handler = \icms::handler('icms_member');
		$current = $member_handler->getGroupsByUser($uid);
		$groups = array_map('intval', $groups);
		foreach (array_diff($current, $groups) as $groupid) {
			$member_handler->removeUsersFromGroup($groupid, array($uid));
		}
		$failed = array();
		foreach (array_diff($groups, $current) as $groupid) {
			if (!$member_handler->addUserToGroup($groupid, $uid)) {
				$failed[] = $groupid;
			}
		}
		unset($this->_memberships[$uid]);
		return $failed;
	}

	/**
	 * Clean a signature the same way the profile does
	 *
	 * @param string $signature
	 * @param array $config user configuration
	 * @return string
	 */
	public static function cleanSignature($signature, $config) {
		if (empty($config['allow_htsig'])) {
			$signature = strip_tags(\Icms\Core\DataFilter::codeDecode($signature, 1));
			$maxlength = isset($config['sig_max_length']) ? (int) $config['sig_max_length'] : 255;
			return \Icms\Core\DataFilter::icms_substr($signature, 0, $maxlength);
		}
		return \Icms\Core\DataFilter::checkVar($signature, 'html', 'input');
	}

	/**
	 * Delete a user, unless they are an administrator
	 *
	 * Deleting marks the user as removed (level -1) through the core handler,
	 * drops their group links, notifications and online record.
	 *
	 * @param int $uid
	 * @return array (bool success, string message)
	 */
	public function deleteUser($uid) {
		$member_handler = \icms::handler('icms_member');
		$user = $member_handler->getUser((int) $uid);
		if (!is_object($user)) {
			return array(false, _AM_USERDONEXIT);
		}
		$uname = $user->getVar('uname');
		if (in_array(ICMS_GROUP_ADMIN, $user->getGroups())) {
			return array(false, sprintf(_AM_ADMIN_CAN_NOT_BE_DELETEED . ' (' . _AM_NICKNAME . ': %s)', $uname));
		}
		if ((int) $user->getVar('level') < SystemUsers::LEVEL_INACTIVE) {
			return array(false, sprintf(_AM_USERS_ALREADY_REMOVED, $uname));
		}
		if (!$member_handler->deleteUser($user)) {
			return array(false, _AM_COULD_NOT_DELETE . ' ' . $uname);
		}
		\icms::handler('icms_core_Online')->destroy((int) $uid);
		xoops_notification_deletebyuser((int) $uid);
		unset($this->_memberships[(int) $uid]);
		return array(true, $uname . ' ' . _AM_USERS_DELETEED);
	}

	/**
	 * Make an inactive or removed user active again
	 *
	 * @param int $uid
	 * @return bool
	 */
	public function reactivateUser($uid) {
		$member_handler = \icms::handler('icms_member');
		$user = $member_handler->getUser((int) $uid);
		if (!is_object($user)) {
			return false;
		}
		if ((int) $user->getVar('level') >= SystemUsers::LEVEL_ACTIVE) {
			return true;
		}
		$user->setVar('level', SystemUsers::LEVEL_ACTIVE);
		if (!$member_handler->insertUser($user, true)) {
			return false;
		}
		// removing a user takes them out of all groups: give them the default group back
		if (count($member_handler->getGroupsByUser((int) $uid)) == 0) {
			$member_handler->addUserToGroup(ICMS_GROUP_USERS, (int) $uid);
		}
		unset($this->_memberships[(int) $uid]);
		return true;
	}
}
