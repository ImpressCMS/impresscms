<?php
/**
 * ImpressCMS Mimetypes
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		System
 * @subpackage	Mimetypes
 * @since		1.2
 * @author		Sina Asghari (aka stranger) <pesian_stranger@users.sourceforge.net>
 */

defined("ICMS_ROOT_PATH") or die("ImpressCMS root path not defined");

icms_loadLanguageFile('system', 'mimetype', TRUE);

use Icms\File\Mimetype\Service;

/**
 * A registry entry: a file extension, the mime types accepted for it and its category.
 *
 * The first accepted mime type is the canonical type of the entry; the others are
 * aliases that content detection may report for a valid file with this extension.
 *
 * @package		System
 * @subpackage	Mimetypes
 */
class SystemMimetype extends icms_ipf_Object {
	public $content = FALSE;

	/**
	 * Constructor
	 *
	 * @param object $handler
	 */
	function __construct(&$handler) {
		parent::__construct($handler);

		$this->quickInitVar('mimetypeid', XOBJ_DTYPE_INT, TRUE);
		$this->quickInitVar('extension', XOBJ_DTYPE_TXTBOX, TRUE, _CO_ICMS_MIMETYPE_EXTENSION, _CO_ICMS_MIMETYPE_EXTENSION_DSC);
		$this->quickInitVar('types', XOBJ_DTYPE_TXTAREA, TRUE, _CO_ICMS_MIMETYPE_TYPES, _CO_ICMS_MIMETYPE_TYPES_DSC);
		$this->quickInitVar('name', XOBJ_DTYPE_TXTBOX, TRUE, _CO_ICMS_MIMETYPE_NAME, _CO_ICMS_MIMETYPE_NAME_DSC);
		$this->quickInitVar('category', XOBJ_DTYPE_TXTBOX, TRUE, _CO_ICMS_MIMETYPE_CATEGORY, _CO_ICMS_MIMETYPE_CATEGORY_DSC, 'other');

		$this->setControl('category', array(
			'name' => 'select',
			'options' => $handler->getCategoryList()));
	}

	/**
	 * Get the name property of the selected mimetype
	 * @return	string
	 */
	public function getMimetypeName() {
		return $this->getVar('name');
	}

	/**
	 * Get the accepted types of the selected mimetype
	 * @return	string
	 */
	public function getMimetypeType() {
		return $this->getVar('types');
	}

	/**
	 * Get the ID of the selected mimetype
	 * @return	int
	 */
	public function getMimetypeId() {
		return (int) $this->getVar('mimetypeid');
	}

	/**
	 * Translated category, for the admin table
	 * @return	string
	 */
	public function getCategoryLabel() {
		$categories = $this->handler->getCategoryList();
		$category = $this->getVar('category', 'e');
		return isset($categories[$category]) ? $categories[$category] : $category;
	}
}

/**
 * Handler for the mimetype registry
 *
 * @package		System
 * @subpackage	Mimetypes
 */
class SystemMimetypeHandler extends icms_ipf_Handler {

	public $objects = FALSE;

	/**
	 * Creates an instance of the mimetype handler
	 *
	 * @param object $db
	 */
	public function __construct($db) {
		parent::__construct($db, 'mimetype', 'mimetypeid', 'mimetypeid', 'name', 'system');
	}

	/**
	 * Categories of the registry, with their translated labels
	 *
	 * @return	array	category => label
	 */
	public function getCategoryList() {
		$ret = array();
		foreach (Service::CATEGORIES as $category) {
			$constant = '_CO_ICMS_MIMETYPE_CAT_' . strtoupper($category);
			$ret[$category] = defined($constant) ? constant($constant) : $category;
		}
		return $ret;
	}

	/**
	 * Normalise and validate an entry before it is saved
	 *
	 * @param	SystemMimetype	$obj
	 * @return	bool
	 */
	public function beforeSave(&$obj) {
		$extension = strtolower(ltrim(trim($obj->getVar('extension', 'n')), '.'));
		$obj->setVar('extension', $extension);
		$types = Service::splitTypes((string) $obj->getVar('types', 'n'));
		$obj->setVar('types', implode(' ', $types));
		if (!in_array($obj->getVar('category', 'n'), Service::CATEGORIES, TRUE)) {
			$obj->setVar('category', 'other');
		}

		if ($extension === '') {
			$obj->setErrors(_CO_ICMS_MIMETYPE_ERR_NOEXTENSION);
			return FALSE;
		}
		if (empty($types)) {
			$obj->setErrors(_CO_ICMS_MIMETYPE_ERR_NOTYPES);
			return FALSE;
		}

		$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item('extension', $extension));
		if (!$obj->isNew()) {
			$criteria->add(new icms_db_criteria_Item('mimetypeid', (int) $obj->getVar('mimetypeid'), '!='));
		}
		if ($this->getCount($criteria) > 0) {
			$obj->setErrors(sprintf(_CO_ICMS_MIMETYPE_ERR_DUPLICATE, $extension));
			return FALSE;
		}
		return TRUE;
	}

	/**
	 * Forget cached registry data once an entry changed
	 *
	 * @param	SystemMimetype	$obj
	 * @return	bool
	 */
	public function afterSave(&$obj) {
		Service::getInstance()->clearCache();
		return TRUE;
	}

	/**
	 * Remove every upload permission that refers to a deleted entry, in every module and context
	 *
	 * @param	SystemMimetype	$obj
	 * @return	bool
	 */
	public function afterDelete(&$obj) {
		$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item('gperm_itemid', (int) $obj->getVar('mimetypeid')));
		$criteria->add(new icms_db_criteria_Item('gperm_name', Service::PERMISSION_PREFIX . '%', 'LIKE'));
		icms::handler('icms_member_groupperm')->deleteAll($criteria);
		Service::getInstance()->clearCache();
		return TRUE;
	}

	/**
	 * Returns the mime types the current user may upload in the default context of the current module
	 *
	 * @deprecated	Use \Icms\File\Mimetype\Service::getAllowed()
	 * @return	array
	 */
	public function AllowedMimeTypes() {
		icms_core_Debug::setDeprecated('\Icms\File\Mimetype\Service::getAllowed()', 'Will be removed in 2.2');
		$ret = array();
		foreach (Service::getInstance()->getAllowed(self::currentDirname()) as $entry) {
			$ret = array_merge($ret, $entry['types']);
		}
		return array_values(array_unique($ret));
	}

	/**
	 * Whether the current user may upload a mime type in the default context of a module
	 *
	 * @deprecated	Use \Icms\File\Mimetype\Service::isAllowed()
	 * @param	string	$mimetype
	 * @param	string	$module	module directory name
	 * @return	boolean
	 */
	public function AllowedModules($mimetype, $module) {
		icms_core_Debug::setDeprecated('\Icms\File\Mimetype\Service::isAllowed()', 'Will be removed in 2.2');
		if (empty($module)) {
			return FALSE;
		}
		return Service::getInstance()->isAllowed((string) $mimetype, (string) $module);
	}

	/**
	 * The ids of the mimetypes the current user may upload in the default context of the current module
	 *
	 * @deprecated	Use \Icms\File\Mimetype\Service::getAllowed()
	 * @return	array
	 */
	public function UserCanUpload() {
		icms_core_Debug::setDeprecated('\Icms\File\Mimetype\Service::getAllowed()', 'Will be removed in 2.2');
		$ret = array();
		foreach (Service::getInstance()->getAllowed(self::currentDirname()) as $entry) {
			$ret[] = $entry['id'];
		}
		return $ret;
	}

	/**
	 * Directory name of the current module, or 'system'
	 * @return	string
	 */
	private static function currentDirname() {
		return (isset(icms::$module) && is_object(icms::$module)) ? icms::$module->getVar('dirname') : 'system';
	}
}
