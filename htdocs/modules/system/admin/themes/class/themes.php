<?php
/**
 * Installed theme versions as IPF object
 *
 * One record per theme folder in the themes folder: the installed version and
 * the time of the last install or update. The table is created and kept up to
 * date by the IPF updater from the variables defined here.
 *
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license		LICENSE.txt
 * @package		System
 * @subpackage	Themes
 */

use Icms\View\Theme\RecordStoreInterface;
use Icms\View\Theme\Status;
use Icms\View\Theme\ThemeEntry;

// the captions below are also needed when the system module is updated, outside the themes admin page
icms_loadLanguageFile('system', 'themes', true);

/**
 * A theme record
 */
class SystemThemes extends icms_ipf_Object {

	/**
	 * @param object $handler
	 */
	public function __construct(&$handler) {
		parent::__construct($handler);

		$this->quickInitVar('themes_id', XOBJ_DTYPE_INT, true);
		$this->quickInitVar('dirname', XOBJ_DTYPE_TXTBOX, true, _MD_THEMES_FOLDER);
		$this->quickInitVar('version', XOBJ_DTYPE_TXTBOX, false, _MD_THEMES_INSTALLED_VERSION);
		$this->quickInitVar('last_update', XOBJ_DTYPE_LTIME, false, _MD_THEMES_LAST_UPDATE);
	}

	/**
	 * @param string $value
	 * @return string
	 */
	private static function h($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES, _CHARSET);
	}

	/**
	 * @return string Folder name as stored
	 */
	private function folder() {
		return (string) $this->getVar('dirname', 'n');
	}

	/**
	 * @return ThemeEntry|null What the registry found for this theme during this request
	 */
	private function entry() {
		return $this->handler->entry($this->folder());
	}

	/**
	 * Folder name
	 *
	 * @return string
	 */
	public function getFolderName() {
		return self::h($this->folder());
	}

	/**
	 * Display name with the description and screenshot when the theme declares them
	 *
	 * @return string
	 */
	public function getDisplayName() {
		$entry = $this->entry();
		if ($entry === null) {
			return self::h($this->folder());
		}
		$html = '<strong>' . self::h($entry->getDisplayName()) . '</strong>';
		$meta = $entry->metadata;
		if ($meta !== null && $meta->isValid() && $meta->getDescription() !== '') {
			$html .= '<br /><small>' . self::h($meta->getDescription()) . '</small>';
		}
		if ($meta !== null && $meta->isValid() && $meta->getScreenshot() !== ''
			&& is_file(ICMS_THEME_PATH . '/' . $entry->dirname . '/' . $meta->getScreenshot())) {
			$url = ICMS_THEME_URL . '/' . rawurlencode($entry->dirname) . '/'
				. implode('/', array_map('rawurlencode', explode('/', str_replace('\\', '/', $meta->getScreenshot()))));
			$html = '<img src="' . self::h($url) . '" alt="" style="float: left; max-width: 80px; max-height: 60px; margin-right: 8px;" />' . $html;
		}
		return $html;
	}

	/**
	 * Version declared in the theme files
	 *
	 * @return string
	 */
	public function getFilesVersion() {
		$entry = $this->entry();
		if ($entry === null || $entry->metadata === null || !$entry->metadata->isValid()) {
			return '&nbsp;';
		}
		return self::h($entry->metadata->getVersion());
	}

	/**
	 * Installed (recorded) version
	 *
	 * @return string
	 */
	public function getInstalledVersion() {
		$version = (string) $this->getVar('version', 'n');
		return $version !== '' ? self::h($version) : '&nbsp;';
	}

	/**
	 * Time of the last install or update
	 *
	 * @return string
	 */
	public function getLastUpdateText() {
		$time = (int) $this->getVar('last_update', 'n');
		return $time > 0 ? formatTimestamp($time, 'm') : '&nbsp;';
	}

	/**
	 * Status with the metadata error and a newer published release, when there are any
	 *
	 * @return string
	 */
	public function getStatusText() {
		$entry = $this->entry();
		if ($entry === null) {
			return '&nbsp;';
		}
		$labels = array(
			Status::UP_TO_DATE => _MD_THEMES_STATUS_UP_TO_DATE,
			Status::UPDATE_AVAILABLE => _MD_THEMES_STATUS_UPDATE_AVAILABLE,
			Status::DOWNGRADED => _MD_THEMES_STATUS_DOWNGRADED,
			Status::NO_METADATA => _MD_THEMES_STATUS_NO_METADATA,
			Status::INVALID_METADATA => _MD_THEMES_STATUS_INVALID_METADATA,
			Status::MISSING => _MD_THEMES_STATUS_MISSING,
		);
		$html = self::h($labels[$entry->status]);
		if ($entry->metadata !== null && !$entry->metadata->isValid()) {
			$html .= '<br /><small>' . self::h($entry->metadata->getError()) . '</small>';
		}
		if ($entry->newerRelease !== '') {
			$html .= '<br /><small>' . sprintf(self::h(_MD_THEMES_NEWER_RELEASE), self::h($entry->newerRelease)) . '</small>';
		}
		return $html;
	}

	/**
	 * Whether the theme is the default and whether visitors can select it
	 *
	 * @return string
	 */
	public function getUsageText() {
		global $icmsConfig;
		$entry = $this->entry();
		if ($entry === null || $entry->status === Status::MISSING) {
			return '&nbsp;';
		}
		$allowed = (isset($icmsConfig['theme_set_allowed']) && is_array($icmsConfig['theme_set_allowed'])) ? $icmsConfig['theme_set_allowed'] : array();
		$html = '';
		if (isset($icmsConfig['theme_set']) && $icmsConfig['theme_set'] === $entry->dirname) {
			$html .= self::h(_MD_THEMES_DEFAULT) . '<br />';
		}
		return $html . self::h(!$allowed || in_array($entry->dirname, $allowed, true) ? _MD_THEMES_ALLOWED : _MD_THEMES_NOT_ALLOWED);
	}

	/**
	 * Button that runs the update, only when the theme files are newer than the installed version
	 *
	 * @return string
	 */
	public function getUpdateButton() {
		$entry = $this->entry();
		if ($entry === null || $entry->status !== Status::UPDATE_AVAILABLE) {
			return '';
		}
		return '<form action="admin.php" method="post" style="display: inline;">'
			. '<input type="hidden" name="fct" value="themes" />'
			. '<input type="hidden" name="op" value="update" />'
			. '<input type="hidden" name="theme" value="' . self::h($entry->dirname) . '" />'
			. icms::$security->getTokenHTML()
			. '<input type="submit" value="' . self::h(_MD_THEMES_UPDATE) . '" />'
			. '</form>';
	}

	/**
	 * Link to the confirmation screen that removes the record, only for themes whose folder is gone
	 *
	 * @return string
	 */
	public function getForgetLink() {
		$entry = $this->entry();
		if ($entry === null || $entry->status !== Status::MISSING) {
			return '';
		}
		return '<a href="admin.php?fct=themes&amp;op=del&amp;themes_id=' . (int) $this->id() . '">' . self::h(_MD_THEMES_FORGET) . '</a>';
	}
}

/**
 * Handler of the theme records
 *
 * It is also the record store of {@see \Icms\View\Theme\Registry}.
 */
class SystemThemesHandler extends icms_ipf_Handler implements RecordStoreInterface {

	/** @var ThemeEntry[] Indexed by folder name, set by the admin page after synchronising */
	private $entries = array();

	/**
	 * @param object $db
	 */
	public function __construct($db) {
		parent::__construct($db, 'themes', 'themes_id', 'dirname', '', 'system');
	}

	/**
	 * Hand over what the registry found, so the objects can show it
	 *
	 * @param ThemeEntry[] $entries Indexed by folder name
	 */
	public function setEntries(array $entries) {
		$this->entries = $entries;
	}

	/**
	 * @param string $dirname
	 * @return ThemeEntry|null
	 */
	public function entry($dirname) {
		return isset($this->entries[$dirname]) ? $this->entries[$dirname] : null;
	}

	/**
	 * Records of a folder name. IPF only has a primary key, so uniqueness of the folder name is kept here.
	 *
	 * @param string $dirname
	 * @return SystemThemes[]
	 */
	private function recordsOf($dirname) {
		return $this->getObjects(new \Icms\Db\Criteria\Item('dirname', (string) $dirname));
	}

	/**
	 * {@inheritdoc}
	 */
	public function all() {
		$records = array();
		foreach ($this->getObjects() as $object) {
			$dirname = (string) $object->getVar('dirname', 'n');
			if (!isset($records[$dirname])) {
				$records[$dirname] = array(
					'version' => (string) $object->getVar('version', 'n'),
					'last_update' => (int) $object->getVar('last_update', 'n'),
				);
			}
		}
		return $records;
	}

	/**
	 * {@inheritdoc}
	 */
	public function save($dirname, $version, $time) {
		$existing = $this->recordsOf($dirname);
		$object = $existing ? reset($existing) : $this->create();
		$object->setVar('dirname', (string) $dirname);
		$object->setVar('version', (string) $version);
		$object->setVar('last_update', (int) $time);
		return $this->insert($object, true);
	}

	/**
	 * {@inheritdoc}
	 */
	public function remove($dirname) {
		$ok = true;
		foreach ($this->recordsOf($dirname) as $object) {
			$ok = $this->delete($object, true) && $ok;
		}
		return $ok;
	}

	/**
	 * IPF event: only the record of a theme whose folder is gone can be deleted
	 *
	 * @param SystemThemes $object
	 * @return bool
	 */
	public function beforeDelete(&$object) {
		return !\Icms\View\Theme\Registry::isThemeFolder(ICMS_THEME_PATH . '/' . $object->getVar('dirname', 'n'));
	}
}
