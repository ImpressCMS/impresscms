<?php
/**
 * Filter for the users list: replaces the former Find Users screen
 *
 * The filter is kept in the session, so that it stays applied while the list
 * is paged and sorted, and so that "mail all matching" can use it.
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		System
 * @subpackage	Users
 * @since		2.1
 */

defined('ICMS_ROOT_PATH') or die('ImpressCMS root path not defined');

/**
 * Criteria for the users list
 *
 * @package		System
 * @subpackage	Users
 */
class SystemUsersFilter {

	const SESSION_KEY = 'icms_system_users_filter';

	const STATUS_ACTIVE = 'active';
	const STATUS_INACTIVE = 'inactive';
	const STATUS_REMOVED = 'removed';
	const STATUS_ALL = 'all';

	/** text fields that can be matched with a match mode */
	const MATCH_FIELDS = array('login_name', 'uname', 'name', 'email');

	/** text fields matched with "contains" */
	const CONTAIN_FIELDS = array('url', 'user_from', 'user_occ', 'user_intrest');

	/** number fields, in days or posts */
	const NUMBER_FIELDS = array('lastlog_more', 'lastlog_less', 'reg_more', 'reg_less', 'posts_more', 'posts_less');

	/** @var array */
	private $values;

	/**
	 * @param array $values filter values, see getDefaults()
	 */
	public function __construct(array $values = array()) {
		$this->values = self::normalize($values);
	}

	/**
	 * @return array
	 */
	public static function getDefaults() {
		$defaults = array('status' => self::STATUS_ACTIVE, 'groups' => array(), 'mailok' => 'both');
		foreach (self::MATCH_FIELDS as $field) {
			$defaults[$field] = '';
			$defaults[$field . '_match'] = XOOPS_MATCH_START;
		}
		foreach (array_merge(self::CONTAIN_FIELDS, self::NUMBER_FIELDS) as $field) {
			$defaults[$field] = '';
		}
		return $defaults;
	}

	/**
	 * Keep only known keys with valid values
	 *
	 * @param array $values
	 * @return array
	 */
	public static function normalize(array $values) {
		$ret = self::getDefaults();
		if (isset($values['status']) && in_array($values['status'], array(self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_REMOVED, self::STATUS_ALL), true)) {
			$ret['status'] = $values['status'];
		}
		if (isset($values['groups'])) {
			$groups = is_array($values['groups']) ? $values['groups'] : array($values['groups']);
			$ret['groups'] = array_values(array_unique(array_filter(array_map('intval', $groups), function ($g) {
				return $g > 0;
			})));
		}
		if (isset($values['mailok']) && in_array($values['mailok'], array('both', 'mailok', 'mailng'), true)) {
			$ret['mailok'] = $values['mailok'];
		}
		foreach (array_merge(self::MATCH_FIELDS, self::CONTAIN_FIELDS) as $field) {
			if (isset($values[$field]) && is_scalar($values[$field])) {
				$ret[$field] = mb_substr(trim((string) $values[$field]), 0, 255);
			}
		}
		foreach (self::MATCH_FIELDS as $field) {
			if (isset($values[$field . '_match'])
				&& in_array((int) $values[$field . '_match'], array(XOOPS_MATCH_START, XOOPS_MATCH_END, XOOPS_MATCH_EQUAL, XOOPS_MATCH_CONTAIN), true)
			) {
				$ret[$field . '_match'] = (int) $values[$field . '_match'];
			}
		}
		foreach (self::NUMBER_FIELDS as $field) {
			if (isset($values[$field]) && is_scalar($values[$field]) && $values[$field] !== '' && is_numeric($values[$field]) && (int) $values[$field] >= 0) {
				$ret[$field] = (int) $values[$field];
			}
		}
		return $ret;
	}

	/**
	 * @return SystemUsersFilter the filter stored in the session, or the default one
	 */
	public static function fromSession() {
		$values = isset($_SESSION[self::SESSION_KEY]) && is_array($_SESSION[self::SESSION_KEY]) ? $_SESSION[self::SESSION_KEY] : array();
		return new self($values);
	}

	/**
	 * Store this filter in the session
	 */
	public function toSession() {
		$_SESSION[self::SESSION_KEY] = $this->values;
	}

	/**
	 * Forget the filter stored in the session
	 */
	public static function clearSession() {
		unset($_SESSION[self::SESSION_KEY]);
	}

	/**
	 * @param string $key
	 * @return mixed
	 */
	public function get($key) {
		return isset($this->values[$key]) ? $this->values[$key] : null;
	}

	/**
	 * @return array
	 */
	public function getValues() {
		return $this->values;
	}

	/**
	 * @return bool TRUE when anything other than the defaults is set
	 */
	public function isActive() {
		return $this->values != self::getDefaults();
	}

	/**
	 * Build the criteria for this filter
	 *
	 * @param int|null $now current time, for testing
	 * @return \Icms\Db\Criteria\Compo
	 */
	public function getCriteria($now = null) {
		$now = $now === null ? time() : (int) $now;
		$criteria = new \Icms\Db\Criteria\Compo();

		switch ($this->values['status']) {
			case self::STATUS_INACTIVE:
				$criteria->add(new \Icms\Db\Criteria\Item('level', 0));
				break;
			case self::STATUS_REMOVED:
				$criteria->add(new \Icms\Db\Criteria\Item('level', -1));
				break;
			case self::STATUS_ALL:
				break;
			case self::STATUS_ACTIVE:
			default:
				$criteria->add(new \Icms\Db\Criteria\Item('level', 0, '>'));
				break;
		}

		if (count($this->values['groups']) > 0) {
			$subquery = '(SELECT gul.uid FROM ' . \icms::$xoopsDB->prefix('groups_users_link')
				. ' AS gul WHERE gul.groupid IN (' . implode(',', array_map('intval', $this->values['groups'])) . '))';
			$criteria->add(new \Icms\Db\Criteria\Item('uid', $subquery, 'IN'));
		}

		foreach (self::MATCH_FIELDS as $field) {
			if ($this->values[$field] === '') {
				continue;
			}
			$value = $this->values[$field];
			switch ($this->values[$field . '_match']) {
				case XOOPS_MATCH_END:
					$criteria->add(new \Icms\Db\Criteria\Item($field, '%' . $value, 'LIKE'));
					break;
				case XOOPS_MATCH_EQUAL:
					$criteria->add(new \Icms\Db\Criteria\Item($field, $value));
					break;
				case XOOPS_MATCH_CONTAIN:
					$criteria->add(new \Icms\Db\Criteria\Item($field, '%' . $value . '%', 'LIKE'));
					break;
				case XOOPS_MATCH_START:
				default:
					$criteria->add(new \Icms\Db\Criteria\Item($field, $value . '%', 'LIKE'));
					break;
			}
		}

		foreach (self::CONTAIN_FIELDS as $field) {
			if ($this->values[$field] !== '') {
				$criteria->add(new \Icms\Db\Criteria\Item($field, '%' . $this->values[$field] . '%', 'LIKE'));
			}
		}

		$day = 60 * 60 * 24;
		if ($this->values['lastlog_more'] !== '') {
			$criteria->add(new \Icms\Db\Criteria\Item('last_login', $now - $day * $this->values['lastlog_more'], '<'));
		}
		if ($this->values['lastlog_less'] !== '') {
			$criteria->add(new \Icms\Db\Criteria\Item('last_login', $now - $day * $this->values['lastlog_less'], '>'));
		}
		if ($this->values['reg_more'] !== '') {
			$criteria->add(new \Icms\Db\Criteria\Item('user_regdate', $now - $day * $this->values['reg_more'], '<'));
		}
		if ($this->values['reg_less'] !== '') {
			$criteria->add(new \Icms\Db\Criteria\Item('user_regdate', $now - $day * $this->values['reg_less'], '>'));
		}
		if ($this->values['posts_more'] !== '') {
			$criteria->add(new \Icms\Db\Criteria\Item('posts', $this->values['posts_more'], '>'));
		}
		if ($this->values['posts_less'] !== '') {
			$criteria->add(new \Icms\Db\Criteria\Item('posts', $this->values['posts_less'], '<'));
		}

		if ($this->values['mailok'] == 'mailok') {
			$criteria->add(new \Icms\Db\Criteria\Item('user_mailok', 1));
		} elseif ($this->values['mailok'] == 'mailng') {
			$criteria->add(new \Icms\Db\Criteria\Item('user_mailok', 0));
		}

		return $criteria;
	}

	/**
	 * The filter form shown above the users list
	 *
	 * @return \Icms\Form\Theme
	 */
	public function getForm() {
		$form = new \Icms\Form\Theme(_AM_USERS_FILTER, 'users_filter', 'admin.php?fct=users', 'post');

		$status = new \Icms\Form\Elements\Select(_AM_USERS_STATUS, 'filter[status]', $this->values['status']);
		$status->addOptionArray(array(
			self::STATUS_ACTIVE => _AM_USERS_STATUS_ACTIVE,
			self::STATUS_INACTIVE => _AM_USERS_STATUS_INACTIVE,
			self::STATUS_REMOVED => _AM_USERS_STATUS_REMOVED,
			self::STATUS_ALL => _ALL));
		$form->addElement($status);

		$form->addElement(new \Icms\Form\Elements\Select\Group(_US_GROUPS, 'filter[groups]', false, $this->values['groups'], 5, true));

		$captions = array('login_name' => _AM_LOGINNAME, 'uname' => _AM_NICKNAME, 'name' => _AM_NAME, 'email' => _AM_EMAIL);
		foreach (self::MATCH_FIELDS as $field) {
			$tray = new \Icms\Form\Elements\Tray($captions[$field], '&nbsp;');
			$tray->addElement(new \Icms\Form\Elements\Select\Matchoption('', 'filter[' . $field . '_match]', $this->values[$field . '_match']));
			$tray->addElement(new \Icms\Form\Elements\Text('', 'filter[' . $field . ']', 30, 255, \Icms\Core\DataFilter::htmlSpecialChars($this->values[$field])));
			$form->addElement($tray);
		}

		$captions = array('url' => _AM_URL, 'user_from' => _AM_LOCATION, 'user_occ' => _AM_OCCUPATION, 'user_intrest' => _AM_INTEREST);
		foreach (self::CONTAIN_FIELDS as $field) {
			$form->addElement(new \Icms\Form\Elements\Text($captions[$field] . ' (' . _CONTAINS . ')', 'filter[' . $field . ']', 30, 255, \Icms\Core\DataFilter::htmlSpecialChars($this->values[$field])));
		}

		$captions = array(
			'lastlog_more' => _AM_USERS_LASTLOGMORE, 'lastlog_less' => _AM_USERS_LASTLOGLESS,
			'reg_more' => _AM_USERS_REGMORE, 'reg_less' => _AM_USERS_REGLESS,
			'posts_more' => _AM_USERS_POSTSMORE, 'posts_less' => _AM_USERS_POSTSLESS);
		foreach (self::NUMBER_FIELDS as $field) {
			$form->addElement(new \Icms\Form\Elements\Text($captions[$field], 'filter[' . $field . ']', 10, 6, (string) $this->values[$field]));
		}

		$mailok = new \Icms\Form\Elements\Radio(_US_MAILOK, 'filter[mailok]', $this->values['mailok']);
		$mailok->addOptionArray(array('mailok' => _YES, 'mailng' => _NO, 'both' => _ALL));
		$form->addElement($mailok);

		$buttons = new \Icms\Form\Elements\Tray('', '&nbsp;');
		$buttons->addElement(new \Icms\Form\Elements\Hidden('op', 'filter'));
		$buttons->addElement(new \Icms\Form\Elements\Button('', 'filter_apply', _AM_USERS_FILTER_APPLY, 'submit'));
		$reset = new \Icms\Form\Elements\Button('', 'filter_reset', _AM_USERS_FILTER_RESET, 'submit');
		$reset->setExtra("onclick=\"this.form.elements.op.value='filter_reset'\"");
		$buttons->addElement($reset);
		$form->addElement($buttons);

		return $form;
	}
}
