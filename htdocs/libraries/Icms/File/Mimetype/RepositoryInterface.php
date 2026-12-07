<?php
/**
 * Data access for the mimetype registry, upload contexts and upload permissions
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		ICMS\File\Mimetype
 * @since		2.1
 */

namespace Icms\File\Mimetype;

/**
 * Storage abstraction used by {@see Service}, so the upload rules can be
 * evaluated (and tested) without a database.
 *
 * @package		ICMS\File\Mimetype
 */
interface RepositoryInterface {

	/**
	 * All registry entries.
	 *
	 * @return array<int, array{id: int, extension: string, types: string[], name: string, category: string}>
	 */
	public function getRegistry(): array;

	/**
	 * Module id for a module directory name, or null if the module is not installed.
	 */
	public function getModuleId(string $dirname): ?int;

	/**
	 * Upload contexts of a module, keyed by context name.
	 *
	 * @return array<string, array{id: int, name: string, title: string, source: string, orphaned: bool}>
	 */
	public function getContexts(int $mid): array;

	/**
	 * Registry entry ids for which at least one of the groups holds the permission.
	 *
	 * @param int[] $groups
	 * @return int[]
	 */
	public function getPermittedIds(int $mid, string $permissionName, array $groups): array;
}
