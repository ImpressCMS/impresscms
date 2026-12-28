<?php
/**
 * ImpressCMS upload contexts
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		System
 * @subpackage	Mimetypes
 * @since		2.1
 */

defined("ICMS_ROOT_PATH") or die("ImpressCMS root path not defined");

icms_loadLanguageFile('system', 'mimetype', TRUE);

use Icms\File\Mimetype\Service;

/**
 * An upload context: a named upload purpose within a module (for example news/attachments),
 * with its own mime type permissions.
 *
 * A context is declared by a module in its icms_version.php ($modversion['upload_contexts'])
 * or created by a webmaster. A declared context that the module no longer declares is
 * kept and marked orphaned.
 *
 * @package		System
 * @subpackage	Mimetypes
 */
class SystemUploadcontext extends icms_ipf_Object {

	/** Context declared by a module */
	const SOURCE_MODULE = 'module';

	/** Context created by a webmaster */
	const SOURCE_ADMIN = 'admin';

	/**
	 * Constructor
	 *
	 * @param object $handler
	 */
	public function __construct(&$handler) {
		parent::__construct($handler);

		$this->quickInitVar('contextid', XOBJ_DTYPE_INT, TRUE);
		$this->quickInitVar('mid', XOBJ_DTYPE_INT, TRUE, _CO_ICMS_UPLOADCONTEXT_MODULE, _CO_ICMS_UPLOADCONTEXT_MODULE_DSC);
		$this->quickInitVar('name', XOBJ_DTYPE_TXTBOX, TRUE, _CO_ICMS_UPLOADCONTEXT_NAME, _CO_ICMS_UPLOADCONTEXT_NAME_DSC);
		$this->quickInitVar('title', XOBJ_DTYPE_TXTBOX, TRUE, _CO_ICMS_UPLOADCONTEXT_TITLE, _CO_ICMS_UPLOADCONTEXT_TITLE_DSC);
		$this->quickInitVar('source', XOBJ_DTYPE_TXTBOX, TRUE, _CO_ICMS_UPLOADCONTEXT_SOURCE, '', self::SOURCE_ADMIN);
		$this->quickInitVar('orphaned', XOBJ_DTYPE_INT, FALSE, _CO_ICMS_UPLOADCONTEXT_ORPHANED, '', 0);

		$this->setControl('mid', array(
			'name' => 'select',
			'options' => $handler->getModuleList()));
		$this->hideFieldFromForm(array('source', 'orphaned'));
	}

	/**
	 * Translated title
	 * @return	string
	 */
	public function getTitle() {
		return Service::translateTitle((string) $this->getVar('title', 'n'), (string) $this->getVar('name', 'n'));
	}

	/**
	 * Directory name of the module of this context
	 * @return	string
	 */
	public function getModuleDirname() {
		$modules = $this->handler->getModuleList(TRUE);
		$mid = (int) $this->getVar('mid');
		return isset($modules[$mid]) ? $modules[$mid] : '';
	}

	/**
	 * Name of the module of this context
	 * @return	string
	 */
	public function getModuleName() {
		$modules = $this->handler->getModuleList();
		$mid = (int) $this->getVar('mid');
		return isset($modules[$mid]) ? $modules[$mid] : '';
	}

	/**
	 * Whether a webmaster may delete this context
	 * @return	bool
	 */
	public function isDeletable() {
		if ($this->getVar('name', 'n') === Service::DEFAULT_CONTEXT) {
			return FALSE;
		}
		return $this->getVar('source', 'n') === self::SOURCE_ADMIN || (bool) $this->getVar('orphaned');
	}

	/**
	 * Whether this context was created by a webmaster
	 * @return	bool
	 */
	public function isAdminCreated() {
		return $this->getVar('source', 'n') === self::SOURCE_ADMIN;
	}
}

/**
 * Handler for upload contexts
 *
 * @package		System
 * @subpackage	Mimetypes
 */
class SystemUploadcontextHandler extends icms_ipf_Handler {

	/** @var bool when TRUE, the deletion rules for webmasters are not applied (module uninstall) */
	private $forceDelete = FALSE;

	/**
	 * Creates an instance of the upload context handler
	 *
	 * @param object $db
	 */
	public function __construct($db) {
		parent::__construct($db, 'uploadcontext', 'contextid', 'name', 'title', 'system');
	}

	/**
	 * Installed modules
	 *
	 * @param	bool	$dirnames	TRUE for mid => dirname, FALSE for mid => name
	 * @return	array
	 */
	public function getModuleList($dirnames = FALSE) {
		static $lists = array();
		$key = $dirnames ? 'dirname' : 'name';
		if (!isset($lists[$key])) {
			$lists[$key] = array();
			$modules = icms::handler('icms_module')->getObjects(NULL, TRUE);
			foreach ($modules as $mid => $module) {
				$lists[$key][(int) $mid] = $module->getVar($key);
			}
		}
		return $lists[$key];
	}

	/**
	 * Context of a module by name, or FALSE
	 *
	 * @param	int		$mid
	 * @param	string	$name
	 * @return	SystemUploadcontext|bool
	 */
	public function getByName($mid, $name) {
		$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item('mid', (int) $mid));
		$criteria->add(new icms_db_criteria_Item('name', $name));
		$objects = $this->getObjects($criteria);
		return count($objects) > 0 ? $objects[0] : FALSE;
	}

	/**
	 * Contexts of a module, keyed by name
	 *
	 * @param	int	$mid
	 * @return	SystemUploadcontext[]
	 */
	public function getByModule($mid) {
		$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item('mid', (int) $mid));
		$criteria->setSort('name');
		$ret = array();
		foreach ($this->getObjects($criteria) as $obj) {
			$ret[$obj->getVar('name', 'n')] = $obj;
		}
		return $ret;
	}

	/**
	 * Validate a context before it is saved
	 *
	 * @param	SystemUploadcontext	$obj
	 * @return	bool
	 */
	public function beforeSave(&$obj) {
		$name = trim((string) $obj->getVar('name', 'n'));
		$obj->setVar('name', $name);
		if (!Service::isValidContextName($name)) {
			$obj->setErrors(sprintf(_CO_ICMS_UPLOADCONTEXT_ERR_NAME, htmlspecialchars($name, ENT_QUOTES)));
			return FALSE;
		}
		if (!in_array($obj->getVar('source', 'n'), array(SystemUploadcontext::SOURCE_MODULE, SystemUploadcontext::SOURCE_ADMIN), TRUE)) {
			$obj->setVar('source', SystemUploadcontext::SOURCE_ADMIN);
		}
		if ((int) $obj->getVar('mid') <= 0) {
			$obj->setErrors(_CO_ICMS_UPLOADCONTEXT_ERR_MODULE);
			return FALSE;
		}
		$existing = $this->getByName($obj->getVar('mid'), $name);
		if ($existing && ($obj->isNew() || (int) $existing->getVar('contextid') !== (int) $obj->getVar('contextid'))) {
			$obj->setErrors(sprintf(_CO_ICMS_UPLOADCONTEXT_ERR_EXISTS, htmlspecialchars($name, ENT_QUOTES)));
			return FALSE;
		}
		return TRUE;
	}

	/**
	 * Forget cached context data once a context changed
	 *
	 * @param	SystemUploadcontext	$obj
	 * @return	bool
	 */
	public function afterSave(&$obj) {
		Service::getInstance()->clearCache();
		return TRUE;
	}

	/**
	 * Only webmaster-created and orphaned contexts may be deleted, never 'default'
	 *
	 * @param	SystemUploadcontext	$obj
	 * @return	bool
	 */
	public function beforeDelete(&$obj) {
		if ($this->forceDelete || $obj->isDeletable()) {
			return TRUE;
		}
		$obj->setErrors(_CO_ICMS_UPLOADCONTEXT_ERR_NOTDELETABLE);
		return FALSE;
	}

	/**
	 * Delete the permissions of a deleted context
	 *
	 * @param	SystemUploadcontext	$obj
	 * @return	bool
	 */
	public function afterDelete(&$obj) {
		icms::handler('icms_member_groupperm')->deleteByModule(
			(int) $obj->getVar('mid'),
			Service::permissionName((string) $obj->getVar('name', 'n'))
		);
		Service::getInstance()->clearCache();
		return TRUE;
	}

	/**
	 * Delete every context of a module and their permissions (module uninstall)
	 *
	 * @param	int	$mid
	 * @return	bool
	 */
	public function deleteByModule($mid) {
		$this->forceDelete = TRUE;
		$ret = TRUE;
		foreach ($this->getByModule($mid) as $obj) {
			$ret = $this->delete($obj, TRUE) && $ret;
		}
		$this->forceDelete = FALSE;
		return $ret;
	}
}
