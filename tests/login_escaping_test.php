<?php
/**
 * Login names, display names and e-mail addresses with an apostrophe or a backslash
 * must be escaped exactly once on their way to the database.
 *
 * Needs no database and no installed site: php tests/login_escaping_test.php
 */

$htdocs = dirname(__DIR__) . '/htdocs';
define('ICMS_ROOT_PATH', $htdocs);
define('_CHARSET', 'utf-8');
define('XOOPS_DB_SALT', 'test-salt');
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
foreach (array('INVALIDMAIL', 'EMAILTAKEN', 'INVALIDNICKNAME', 'NICKNAMETOOLONG', 'NICKNAMETOOSHORT',
	'NAMERESERVED', 'NICKNAMENOSPACES', 'LOGINNAMETAKEN', 'NICKNAMETAKEN', 'SORRYNOTFOUND') as $name) {
	define('_US_' . $name, $name);
}

/** Records every query and finds a password hash only when the login name arrives unaltered */
class FakeDatabase {
	public $queries = array();
	public $hashes = array();

	public function prefix($table) { return $table; }
	public function escape($string) { return addslashes($string); }
	public function quoteString($string) { return "'" . addslashes($string) . "'"; }
	public function fetchArray($result) { return false; }
	public function query($sql) { $this->queries[] = $sql; return $sql; }

	public function fetchRow($sql) {
		foreach ($this->hashes as $name => $hash) {
			if (strpos($sql, 'login_name = ' . $this->quoteString($name)) !== false) {
				return array(strpos($sql, 'SELECT pass ') === 0 ? $hash : '');
			}
		}
		return array('');
	}
}

class icms {
	public static $xoopsDB;
	public static function handler($name) { return new FakeMemberHandler(); }
}
class FakeMemberHandler {
	public function getUser($uid) { return false; }
}
class icms_db_legacy_updater_Table {
	public function __construct($name) {}
	public function fieldExists($field) { return $field === 'login_name'; }
}
class icms_core_ObjectHandler {
	protected $db;
	public function __construct() { $this->db = icms::$xoopsDB; }
}
class icms_core_StopSpammer {
	public function badIP($ip) { return false; }
}
class icms_core_DataFilter {
	public static function checkVar() { return true; }
	public static function icms_trim($text) { return trim($text); }
}
function icms_buildCriteria($values) {
	$criteria = new icms_db_criteria_Compo();
	foreach ($values as $column => $value) {
		$criteria->add(new icms_db_criteria_Item($column, $value));
	}
	return $criteria;
}

require $htdocs . '/libraries/icms/db/criteria/Element.php';
require $htdocs . '/libraries/icms/db/criteria/Item.php';
require $htdocs . '/libraries/icms/db/criteria/Compo.php';
require $htdocs . '/libraries/icms/core/Password.php';
require $htdocs . '/libraries/icms/member/Handler.php';
require $htdocs . '/libraries/icms/member/user/Handler.php';

$failures = 0;
function check($label, $condition) {
	global $failures;
	if (!$condition) {
		$failures++;
		echo "FAIL: $label\n";
	}
}

icms::$xoopsDB = new FakeDatabase();
$icmsConfigUser = array('uname_test_level' => 2, 'maxuname' => 60, 'minuname' => 3, 'bad_unames' => array(), 'enc_type' => 23);

foreach (array("o'brien", 'back\\slash') as $name) {
	$escaped = addslashes($name);

	// duplicate checks
	icms::$xoopsDB->queries = array();
	$users = new icms_member_user_Handler();
	$users->userCheck($name, $name, "$name@example.test", false, false);
	$where = implode("\n", icms::$xoopsDB->queries);
	check("$name: e-mail check is escaped once", strpos($where, "email = '$escaped@example.test'") !== false);
	check("$name: login name check is escaped once", strpos($where, "login_name = '$escaped'") !== false);
	check("$name: display name check is escaped once", strpos($where, "uname = '$escaped'") !== false);

	// login
	$password = new icms_core_Password();
	$hash = $password->encryptPass('Secret123!');
	icms::$xoopsDB->hashes = array($name => $hash);
	check("$name: password is verified", $password->verifyPass('Secret123!', $name) === $hash);

	$member = (new ReflectionClass('icms_member_Handler'))->newInstanceWithoutConstructor();
	$uHandler = new ReflectionProperty('icms_member_Handler', '_uHandler');
	$uHandler->setAccessible(true);
	$uHandler->setValue($member, new icms_member_user_Handler());
	icms::$xoopsDB->queries = array();
	$member->loginUser($name, 'Secret123!');
	check("$name: login query is escaped once", strpos(implode("\n", icms::$xoopsDB->queries), "login_name = '$escaped'") !== false);
}

// the login paths must hand over raw values
foreach (array('include/checklogin.php', 'edituser.php', 'libraries/xml/rpc/xmlrpcapi.php') as $file) {
	check("$file: no addslashes() before the login or duplicate check",
		!preg_match('/(loginUser|quoteString)\(\s*addslashes|\$uname4sql\s*=\s*addslashes/', file_get_contents("$htdocs/$file")));
}

echo $failures ? "$failures check(s) failed\n" : "All checks passed\n";
exit($failures ? 1 : 0);
