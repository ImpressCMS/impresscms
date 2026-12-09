<?php
/**
 * One theme as shown in the themes overview
 *
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license		LICENSE.txt
 * @category	ICMS
 * @package		View
 * @subpackage	Theme
 */

namespace Icms\View\Theme;

/**
 * What is known about one theme: folder, declared metadata, recorded version and status.
 */
final class ThemeEntry {

	/** @var string Folder name in themes/ */
	public $dirname;

	/** @var Metadata|null Declared metadata, null when the theme has none (or the folder is gone) */
	public $metadata;

	/** @var string Recorded version, empty when none */
	public $recordedVersion;

	/** @var int Unix timestamp of the last install or update, 0 when unknown */
	public $lastUpdate;

	/** @var string One of the {@see Status} constants */
	public $status;

	/** @var string Newer version published on Packagist, empty when none or unknown */
	public $newerRelease = '';

	/**
	 * @param string        $dirname
	 * @param Metadata|null $metadata
	 * @param string        $recordedVersion
	 * @param int           $lastUpdate
	 * @param string        $status
	 */
	public function __construct($dirname, $metadata, $recordedVersion, $lastUpdate, $status) {
		$this->dirname = (string) $dirname;
		$this->metadata = $metadata;
		$this->recordedVersion = (string) $recordedVersion;
		$this->lastUpdate = (int) $lastUpdate;
		$this->status = (string) $status;
	}

	/**
	 * @return string Name to show: the declared name, else the folder name
	 */
	public function getDisplayName() {
		return $this->metadata !== null ? $this->metadata->getDisplayName() : $this->dirname;
	}
}
