<?php
/**
 * Storage of the installed version of each theme
 *
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license		LICENSE.txt
 * @category	ICMS
 * @package		View
 * @subpackage	Theme
 */

namespace Icms\View\Theme;

/**
 * Keeps one record per theme folder: the installed version and the time of
 * the last install or update.
 */
interface RecordStoreInterface {

	/**
	 * All records
	 *
	 * @return array<string, array{version: string, last_update: int}> Indexed by folder name
	 */
	public function all();

	/**
	 * Create or replace the record of a theme
	 *
	 * @param string $dirname Folder name of the theme
	 * @param string $version Installed version, empty when the theme has none
	 * @param int    $time    Unix timestamp of the install or update
	 * @return bool
	 */
	public function save($dirname, $version, $time);

	/**
	 * Remove the record of a theme
	 *
	 * @param string $dirname
	 * @return bool
	 */
	public function remove($dirname);
}
