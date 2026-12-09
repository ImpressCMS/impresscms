<?php
/**
 * Helpers for patch updates in the admin area (System Admin > Version).
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     System
 * @subpackage  Version
 */

use Icms\Patch\Problem;
use Icms\Patch\Recovery;
use Icms\Patch\Run;
use Icms\Patch\Staging;

defined('ICMS_ROOT_PATH') or die('ImpressCMS root path not defined');

if (!function_exists('icms_patch_is_webmaster')) {
	/**
	 * Patch updates run uploaded code: only webmasters may use them.
	 */
	function icms_patch_is_webmaster(): bool {
		return is_object(icms::$user) && in_array(ICMS_GROUP_ADMIN, icms::$user->getGroups());
	}

	function icms_patch_staging(): Staging {
		return Staging::forTrustPath(ICMS_TRUST_PATH);
	}

	/**
	 * @param array<string, string> $params
	 */
	function icms_patch_url(string $op = 'patch', array $params = array()): string {
		return ICMS_MODULES_URL . '/system/admin.php?' . http_build_query(array_merge(array('fct' => 'version', 'op' => $op), $params));
	}

	function icms_patch_escape($text): string {
		return htmlspecialchars((string) $text, ENT_QUOTES, _CHARSET);
	}

	/**
	 * Translated, HTML-escaped description of a problem.
	 */
	function icms_patch_problem(Problem $problem): string {
		$constant = '_AM_PATCH_ERR_' . strtoupper($problem->code());
		if (!defined($constant)) {
			return icms_patch_escape($problem->describe());
		}

		$format = constant($constant);
		$params = array_map('icms_patch_escape', $problem->params());
		$needed = substr_count($format, '%s');

		return vsprintf($format, array_pad(array_slice($params, 0, $needed), $needed, ''));
	}

	/**
	 * Notice on every admin page while a patch run is unfinished, or when its
	 * recovery script could not be removed. Empty for everyone but webmasters.
	 */
	function icms_patch_admin_notice(): string {
		if (!icms_patch_is_webmaster() || !defined('ICMS_TRUST_PATH')) {
			return '';
		}

		try {
			$staging = icms_patch_staging();
			if (!is_dir($staging->base())) {
				return '';
			}
			$run = $staging->latestRun();
			if ($run === null) {
				return '';
			}

			icms_loadLanguageFile('system', 'version', true);

			if (Recovery::isLeftOver($run, ICMS_ROOT_PATH)) {
				$message = sprintf(_AM_PATCH_NOTICE_LEFTOVER, '<code>' . icms_patch_escape(Recovery::fileName($run)) . '</code>');
			} elseif (!$run->isFinal()) {
				if (isset($_GET['fct']) && $_GET['fct'] === 'version') {
					return '';
				}
				$message = _AM_PATCH_NOTICE . ' <a href="' . icms_patch_escape(icms_patch_url()) . '">' . _AM_PATCH_NOTICE_LINK . '</a>';
			} else {
				return '';
			}
		} catch (\Throwable $e) {
			return '';
		}

		return '<div class="errorMsg" style="margin-bottom: 1em;">' . $message . '</div>';
	}

	/**
	 * Installed modules whose version on disk is newer than the installed one.
	 *
	 * @return string[] module names
	 */
	function icms_patch_outdated_modules(): array {
		$outdated = array();
		$modules = icms::handler('icms_module')->getObjects();
		foreach ($modules as $module) {
			$dirname = $module->getVar('dirname');
			if ($dirname === 'system' || !is_dir(ICMS_MODULES_PATH . '/' . $dirname)) {
				continue;
			}
			$onDisk = (string) $module->getInfo('version');
			if ($onDisk !== '' && version_compare($onDisk, (string) $module->getVar('version'), '>')) {
				$outdated[] = $module->getVar('name');
			}
		}

		return $outdated;
	}

	/**
	 * Short description of what an unfinished run needs.
	 */
	function icms_patch_phase_text(Run $run): string {
		switch ($run->phase()) {
			case Run::PREPARED:
				return _AM_PATCH_STATE_PREPARED;
			case Run::SWAPPING:
				return _AM_PATCH_STATE_SWAPPING;
			case Run::FILES_APPLIED:
				return _AM_PATCH_STATE_FILES_APPLIED;
			case Run::DB_UPDATING:
				return _AM_PATCH_STATE_DB_UPDATING;
			default:
				return '';
		}
	}
}
