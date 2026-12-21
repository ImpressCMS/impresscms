<?php
/**
 * IPF controller for the users administration
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		System
 * @subpackage	Users
 * @since		2.1
 */

defined('ICMS_ROOT_PATH') or die('ImpressCMS root path not defined');

/**
 * Takes only the editable fields from the posted form
 *
 * The standard controller copies every variable of the entity from $_POST.
 * For users that is not acceptable: the level, registration date, posts and
 * the password must never be set from posted data. This controller copies the
 * editable fields only, and passes the password and the groups to the entity
 * so that the handler can validate and store them.
 *
 * @package		System
 * @subpackage	Users
 */
class SystemUsersController extends \Icms\Ipf\Controller {

	/**
	 * @param SystemUsers $icmsObj
	 * @see \Icms\Ipf\Controller::postDataToObject()
	 */
	public function postDataToObject(&$icmsObj) {
		foreach (SystemUsers::getEditableFields() as $key) {
			if (isset($_POST[$key]) && is_scalar($_POST[$key])) {
				$icmsObj->setVar($key, (string) $_POST[$key]);
			} elseif (in_array($key, array('user_viewemail', 'attachsig'), true)) {
				// unchecked yes/no fields
				$icmsObj->setVar($key, 0);
			}
		}

		$password = isset($_POST['password']) && is_scalar($_POST['password']) ? (string) $_POST['password'] : '';
		$password2 = isset($_POST['pass2']) && is_scalar($_POST['pass2']) ? (string) $_POST['pass2'] : '';
		$icmsObj->setNewPassword($password, $password2);

		$posted = null;
		if (isset($_POST['groups'])) {
			$posted = is_array($_POST['groups']) ? $_POST['groups'] : array($_POST['groups']);
		}
		$current = $icmsObj->isNew() ? array() : $icmsObj->getGroupIds();
		$isSelf = !$icmsObj->isNew() && (int) $icmsObj->getVar('uid', 'n') == (int) \icms::$user->getVar('uid');
		$icmsObj->groupsToStore = SystemUsersHandler::resolveGroups(
			$posted, $current, $this->handler->getAssignableGroups(\icms::$user), $isSelf);
	}
}
