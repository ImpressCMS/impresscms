<?php
/**
 * Database implementation of the mimetype repository
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		ICMS\File\Mimetype
 * @since		2.1
 */

namespace Icms\File\Mimetype;

/**
 * Reads the registry from system_mimetype, the contexts from system_uploadcontext
 * and the permissions from group_permission.
 *
 * @package		ICMS\File\Mimetype
 */
class DatabaseRepository implements RepositoryInterface {

	/** @var object database connection */
	private $db;

	/**
	 * @param object|null $db database connection, defaults to the core connection
	 */
	public function __construct($db = null) {
		$this->db = $db ?? \icms::$xoopsDB;
	}

	/**
	 * {@inheritDoc}
	 */
	public function getRegistry(): array {
		$ret = [];
		$result = $this->db->query('SELECT * FROM ' . $this->db->prefix('system_mimetype'));
		if (!$result) {
			return $ret;
		}
		while ($row = $this->db->fetchArray($result)) {
			$ret[] = [
				'id' => (int) $row['mimetypeid'],
				'extension' => strtolower(trim((string) $row['extension'])),
				'types' => Service::splitTypes((string) $row['types']),
				'name' => (string) $row['name'],
				// the column is added by the system module update; tolerate its absence
				'category' => isset($row['category']) && $row['category'] !== '' ? (string) $row['category'] : 'other',
			];
		}
		return $ret;
	}

	/**
	 * {@inheritDoc}
	 */
	public function getModuleId(string $dirname): ?int {
		$module = \icms::handler('icms_module')->getByDirname($dirname);
		return is_object($module) ? (int) $module->getVar('mid') : null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function getContexts(int $mid): array {
		$ret = [];
		$result = $this->db->query(
			'SELECT * FROM ' . $this->db->prefix('system_uploadcontext') . ' WHERE mid = ' . $mid . ' ORDER BY name'
		);
		if (!$result) {
			return $ret;
		}
		while ($row = $this->db->fetchArray($result)) {
			$ret[$row['name']] = [
				'id' => (int) $row['contextid'],
				'name' => (string) $row['name'],
				'title' => (string) $row['title'],
				'source' => (string) $row['source'],
				'orphaned' => (bool) $row['orphaned'],
			];
		}
		return $ret;
	}

	/**
	 * {@inheritDoc}
	 */
	public function getPermittedIds(int $mid, string $permissionName, array $groups): array {
		if (empty($groups)) {
			return [];
		}
		// getItemIds() has no webmaster bypass, unlike checkRight() with its defaults
		$ids = \icms::handler('icms_member_groupperm')->getItemIds($permissionName, array_map('intval', $groups), $mid);
		return array_map('intval', $ids);
	}
}
