<?php
/**
 * Status of an installed theme compared with the files on disk
 *
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license		LICENSE.txt
 * @category	ICMS
 * @package		View
 * @subpackage	Theme
 */

namespace Icms\View\Theme;

use Composer\Semver\Comparator;

/**
 * Status values and the comparison that decides between them.
 */
final class Status {

	/** Declared and recorded version are equal */
	const UP_TO_DATE = 'up_to_date';

	/** The files declare a higher version than the recorded one */
	const UPDATE_AVAILABLE = 'update_available';

	/** The files declare a lower version than the recorded one */
	const DOWNGRADED = 'downgraded';

	/** The theme has no composer.json of type impresscms-theme */
	const NO_METADATA = 'no_metadata';

	/** The composer.json cannot be used */
	const INVALID_METADATA = 'invalid_metadata';

	/** A record exists but the theme folder is gone */
	const MISSING = 'missing';

	/**
	 * Decide the status of one theme
	 *
	 * @param bool          $exists          Whether the theme folder exists
	 * @param Metadata|null $metadata        Metadata read from the folder, null when there is none
	 * @param string        $recordedVersion Recorded version, empty when the record has none
	 * @return string One of the status constants
	 */
	public static function resolve($exists, $metadata, $recordedVersion) {
		if (!$exists) {
			return self::MISSING;
		}
		if ($metadata === null) {
			return self::NO_METADATA;
		}
		if (!$metadata->isValid()) {
			return self::INVALID_METADATA;
		}
		if ((string) $recordedVersion === '') {
			return self::UPDATE_AVAILABLE;
		}
		try {
			if (Comparator::greaterThan($metadata->getVersion(), $recordedVersion)) {
				return self::UPDATE_AVAILABLE;
			}
			if (Comparator::lessThan($metadata->getVersion(), $recordedVersion)) {
				return self::DOWNGRADED;
			}
		} catch (\UnexpectedValueException $e) {
			// the recorded version cannot be compared any more: let the admin run the update to fix it
			return self::UPDATE_AVAILABLE;
		}
		return self::UP_TO_DATE;
	}
}
