<?php
/**
 * Patch updates: upload a patch package, check it against the site, apply it
 * and run the system module update.
 *
 * Steps (op): patch (overview / plan) → patch_upload → patch_prepare (writes
 * the new files next to the old ones, makes backups, installs the recovery
 * script) → patch_apply (closes the site, swaps the files) → patch_finish (in
 * a new request: system module update, reopen the site, clean up).
 * patch_discard, patch_rollback and patch_reapply handle runs that were
 * abandoned or failed.
 *
 * Only the upload is specific to where the patch comes from: every later step
 * reads the patch from the staging area in the trust path.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     System
 * @subpackage  Version
 */

use Icms\Patch\Applier;
use Icms\Patch\Inspector;
use Icms\Patch\Manifest;
use Icms\Patch\Package;
use Icms\Patch\PatchException;
use Icms\Patch\Plan;
use Icms\Patch\Problem;
use Icms\Patch\Recovery;
use Icms\Patch\Run;
use Icms\Patch\SiteSwitch;
use Icms\Patch\Staging;
use Icms\Patch\Validator;

defined('ICMS_ROOT_PATH') or die('ImpressCMS root path not defined');

include_once ICMS_MODULES_PATH . '/system/admin/version/patch_functions.php';

if (!icms_patch_is_webmaster()) {
	redirect_header(ICMS_MODULES_URL . '/system/admin.php?fct=version', 3, _NOPERM);
}

$patchOp = isset($_REQUEST['op']) ? (string) $_REQUEST['op'] : 'patch';
$patchOps = array('patch', 'patch_upload', 'patch_prepare', 'patch_apply', 'patch_finish', 'patch_discard', 'patch_rollback', 'patch_reapply');
if (!in_array($patchOp, $patchOps, true)) {
	$patchOp = 'patch';
}

if ($patchOp !== 'patch') {
	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !icms::$security->check()) {
		redirect_header(icms_patch_url(), 3, implode('<br />', icms::$security->getErrors()));
	}
}

$patchStaging = icms_patch_staging();
$patchRoot = ICMS_ROOT_PATH;

/**
 * Render a page in the admin theme and stop.
 */
function icms_patch_page(string $html): void {
	icms_cp_header();
	echo '<div class="CPbigTitle" style="background-image: url(' . ICMS_MODULES_URL . '/system/admin/version/images/version_big.png)">'
		. _AM_PATCH_TITLE . '</div><br />' . $html;
	icms_cp_footer();
	exit();
}

/**
 * A button that posts $op with a security token.
 */
function icms_patch_button(string $op, string $label, string $confirm = ''): string {
	$onsubmit = $confirm !== '' ? ' onsubmit="return confirm(' . icms_patch_escape(json_encode($confirm)) . ');"' : '';

	return '<form method="post" action="' . icms_patch_escape(ICMS_MODULES_URL . '/system/admin.php?fct=version') . '" style="display: inline;"' . $onsubmit . '>'
		. '<input type="hidden" name="op" value="' . icms_patch_escape($op) . '" />'
		. icms::$security->getTokenHTML()
		. '<input type="submit" class="formButton" value="' . icms_patch_escape($label) . '" /></form> ';
}

/**
 * @param Problem[] $problems
 */
function icms_patch_problem_list(string $title, array $problems): string {
	$html = '<div class="errorMsg"><strong>' . $title . '</strong><ul>';
	foreach ($problems as $problem) {
		$html .= '<li>' . icms_patch_problem($problem) . '</li>';
	}

	return $html . '</ul></div>';
}

function icms_patch_versions(Run $run): string {
	$from = (array) $run->get('from', array());
	$to = (array) $run->get('to', array());

	return sprintf(
		_AM_PATCH_VERSIONS,
		icms_patch_escape($from['version'] ?? '?'),
		icms_patch_escape($from['build'] ?? '?'),
		icms_patch_escape($to['version'] ?? '?'),
		icms_patch_escape($to['build'] ?? '?')
	);
}

/**
 * Validate the staged package and compare it with the site.
 *
 * @return array{0: ?Package, 1: ?Manifest, 2: Problem[], 3: ?Plan}
 */
function icms_patch_check(Run $run, string $root, Staging $staging): array {
	try {
		$package = Package::open($run->zipPath());
	} catch (PatchException $e) {
		return array(null, null, array($e->problem()), null);
	}

	$validator = new Validator();
	$problems = $validator->validate($package, (int) ICMS_VERSION_BUILD);
	$manifest = $validator->manifest();
	if ($manifest !== null && $run->get('to') === null) {
		$run->set('from', $manifest->from());
		$run->set('to', $manifest->to());
		$run->save();
	}
	if ($problems !== array() || $manifest === null) {
		return array($package, $manifest, $problems, null);
	}

	$plan = (new Inspector($root, $staging->base()))->inspect($manifest, $package);

	return array($package, $manifest, array(), $plan);
}

/**
 * The run's recovery script is gone, its zip and frozen library too; reopen the site.
 */
function icms_patch_end(Run $run, Staging $staging, string $root): string {
	$note = '';
	if ($run->get('siteClosedBefore') !== null) {
		try {
			SiteSwitch::fromMainfile()->restoreFor($run);
		} catch (PatchException $e) {
			$note = '<div class="errorMsg">' . _AM_PATCH_SITE_NOT_RESTORED . '</div>';
		}
	}
	Recovery::remove($run, $root);
	$staging->cleanup($run);

	return $note;
}

function icms_patch_active_run(Staging $staging): Run {
	$run = $staging->activeRun();
	if ($run === null) {
		redirect_header(icms_patch_url(), 3, _AM_PATCH_NO_RUN);
	}

	return $run;
}

/**
 * @param string[] $phases
 */
function icms_patch_expect(Run $run, array $phases): void {
	if (!in_array($run->phase(), $phases, true)) {
		redirect_header(icms_patch_url(), 3, icms_patch_problem(new Problem(Problem::WRONG_PHASE, array($run->phase()))));
	}
}

switch ($patchOp) {
	case 'patch_upload':
		$file = $_FILES['patch_file'] ?? null;
		if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
			redirect_header(icms_patch_url(), 5, sprintf(_AM_PATCH_UPLOAD_ERROR, icms_patch_escape(is_array($file) ? ($file['error'] ?? '') : UPLOAD_ERR_NO_FILE)));
		}

		try {
			$run = $patchStaging->stage((string) $file['tmp_name'], 'upload', true);
		} catch (PatchException $e) {
			redirect_header(icms_patch_url(), 5, icms_patch_problem($e->problem()));
		}
		$run->set('uploadName', basename((string) $file['name']));
		$run->save();

		list($package, $manifest, $problems) = icms_patch_check($run, $patchRoot, $patchStaging);
		if ($package !== null) {
			$package->close();
		}
		if ($problems !== array()) {
			// A package that is not a valid patch for this site is not kept.
			(new Applier($patchRoot))->discard($run);
			$patchStaging->cleanup($run);
			icms_patch_page(
				icms_patch_problem_list(_AM_PATCH_REFUSED, $problems)
				. '<p><a href="' . icms_patch_escape(icms_patch_url()) . '">' . _AM_PATCH_BACK . '</a></p>'
			);
		}

		redirect_header(icms_patch_url(), 0, _AM_PATCH_UPLOADED);
		break;

	case 'patch_prepare':
		$run = icms_patch_active_run($patchStaging);
		icms_patch_expect($run, array(Run::STAGED));

		list($package, $manifest, $problems, $plan) = icms_patch_check($run, $patchRoot, $patchStaging);
		if ($problems !== array() || $plan === null || !$plan->isApplicable()) {
			if ($package !== null) {
				$package->close();
			}
			redirect_header(icms_patch_url(), 3, _AM_PATCH_BLOCKED);
		}

		try {
			$token = Recovery::install($run, $patchRoot);
			(new Applier($patchRoot))->prepare($run, $package, $manifest, $plan);
		} catch (PatchException $e) {
			$package->close();
			Recovery::remove($run, $patchRoot);
			$run->set('recovery', null);
			$run->set('expires', null);
			$run->save();
			icms_patch_page(icms_patch_problem_list(_AM_PATCH_BLOCKED, array($e->problem()))
				. '<p><a href="' . icms_patch_escape(icms_patch_url()) . '">' . _AM_PATCH_BACK . '</a></p>');
		}
		$package->close();

		$recoveryUrl = ICMS_URL . '/' . Recovery::fileName($run);
		icms_patch_page(
			'<p>' . icms_patch_versions($run) . '</p>'
			. '<div class="successMsg">' . _AM_PATCH_PREPARED . '</div>'
			. '<div class="errorMsg"><h3>' . _AM_PATCH_RECOVERY_TITLE . '</h3>'
			. '<p>' . sprintf(_AM_PATCH_RECOVERY_TEXT, icms_patch_escape(formatTimestamp((int) $run->get('expires'), 'm'))) . '</p>'
			. '<p><strong>' . _AM_PATCH_RECOVERY_URL . ':</strong> <code>' . icms_patch_escape($recoveryUrl) . '</code><br />'
			. '<strong>' . _AM_PATCH_RECOVERY_TOKEN . ':</strong> <code>' . icms_patch_escape($token) . '</code></p></div>'
			. '<p>' . _AM_PATCH_START_TEXT . '</p>'
			. icms_patch_button('patch_apply', _AM_PATCH_START)
			. icms_patch_button('patch_discard', _AM_PATCH_DISCARD)
		);
		break;

	case 'patch_apply':
		$run = icms_patch_active_run($patchStaging);
		icms_patch_expect($run, array(Run::PREPARED));

		try {
			SiteSwitch::fromMainfile()->closeFor($run);
		} catch (PatchException $e) {
			icms_patch_page(icms_patch_problem_list(_AM_PATCH_BLOCKED, array($e->problem())));
		}

		// Everything this request outputs after the swap is built now: once the
		// files are replaced, no more code may be loaded from them in this request.
		$finishForm = '<form id="patch_finish" method="post" action="' . icms_patch_escape(ICMS_MODULES_URL . '/system/admin.php?fct=version') . '">'
			. '<input type="hidden" name="op" value="patch_finish" />' . icms::$security->getTokenHTML()
			. '<input type="submit" value="' . icms_patch_escape(_AM_PATCH_CONTINUE) . '" /></form>';
		$document = '<!DOCTYPE html><html><head><meta charset="' . _CHARSET . '" /><title>' . icms_patch_escape(_AM_PATCH_TITLE)
			. '</title></head><body style="font-family: sans-serif; margin: 2em;">%s</body></html>';
		$swapped = '<p>' . _AM_PATCH_SWAPPED . '</p>' . $finishForm
			. '<script>document.getElementById("patch_finish").submit();</script>';
		$failed = '<p>' . _AM_PATCH_SWAP_FAILED . '</p><p>%s</p><p><a href="' . icms_patch_escape(ICMS_URL . '/' . Recovery::fileName($run)) . '">'
			. icms_patch_escape(ICMS_URL . '/' . Recovery::fileName($run)) . '</a></p>';
		class_exists(PatchException::class);
		class_exists(Problem::class);

		try {
			(new Applier($patchRoot))->swap($run);
		} catch (PatchException $e) {
			printf($document, sprintf($failed, icms_patch_escape($e->problem()->describe())));
			exit();
		}

		printf($document, $swapped);
		exit();

	case 'patch_finish':
		$run = icms_patch_active_run($patchStaging);
		icms_patch_expect($run, array(Run::FILES_APPLIED, Run::DB_UPDATING));

		if ($run->phase() === Run::FILES_APPLIED) {
			$run->setPhase(Run::DB_UPDATING);
		}

		include_once ICMS_MODULES_PATH . '/system/admin/modulesadmin/modulesadmin.php';
		icms_loadLanguageFile('system', 'modulesadmin', true);
		// icms_module_update() clears the module's compiled templates through this global, as in Modules admin.
		if (!isset($GLOBALS['icmsAdminTpl']) || !is_object($GLOBALS['icmsAdminTpl'])) {
			$GLOBALS['icmsAdminTpl'] = new icms_view_Tpl();
		}
		$messages = icms_module_update('system');
		if (!xoops_module_write_admin_menu(impresscms_get_adminmenu())) {
			$messages .= '<p>' . _MD_AM_FAILWRITE . '</p>';
		}

		$result = icms::$xoopsDB->query('SELECT dbversion FROM ' . icms::$xoopsDB->prefix('modules') . " WHERE dirname = 'system'");
		$row = $result ? icms::$xoopsDB->fetchRow($result) : false;
		if (!$row || (int) $row[0] < (int) ICMS_SYSTEM_DBVERSION) {
			// The update did not reach the dbversion of the new code: keep the run open so it can be retried.
			icms_patch_page('<div class="errorMsg">' . _AM_PATCH_STATE_DB_UPDATING . '</div>'
				. icms_patch_button('patch_finish', _AM_PATCH_RETRY_FINISH)
				. '<details open><summary>' . _AM_PATCH_UPDATE_LOG . '</summary>' . $messages . '</details>');
		}

		$note = icms_patch_end($run, $patchStaging, $patchRoot);
		$run->setPhase(Run::DONE);

		$to = (array) $run->get('to', array());
		$html = '<div class="successMsg">' . sprintf(_AM_PATCH_DONE, icms_patch_escape($to['version'] ?? ICMS_VERSION_NAME)) . '</div>' . $note;
		$outdated = icms_patch_outdated_modules();
		if ($outdated !== array()) {
			$html .= '<div class="errorMsg">' . _AM_PATCH_MODULES . '<ul><li>' . implode('</li><li>', array_map('icms_patch_escape', $outdated))
				. '</li></ul><a href="' . icms_patch_escape(ICMS_MODULES_URL . '/system/admin.php?fct=modulesadmin') . '">' . _MD_AM_BTOMADMIN . '</a></div>';
		}
		$html .= '<details><summary>' . _AM_PATCH_UPDATE_LOG . '</summary>' . $messages . '</details>';
		icms_patch_page($html);
		break;

	case 'patch_discard':
		$run = icms_patch_active_run($patchStaging);
		icms_patch_expect($run, array(Run::STAGED, Run::PREPARED));
		(new Applier($patchRoot))->discard($run);
		icms_patch_end($run, $patchStaging, $patchRoot);
		redirect_header(icms_patch_url(), 3, _AM_PATCH_DISCARDED);
		break;

	case 'patch_rollback':
		$run = icms_patch_active_run($patchStaging);
		icms_patch_expect($run, Run::FILE_ROLLBACK_PHASES);
		try {
			(new Applier($patchRoot))->rollback($run);
		} catch (PatchException $e) {
			icms_patch_page(icms_patch_problem_list(_AM_PATCH_BLOCKED, array($e->problem())));
		}
		$note = icms_patch_end($run, $patchStaging, $patchRoot);
		icms_patch_page('<div class="successMsg">' . _AM_PATCH_ROLLED_BACK . '</div>' . $note
			. '<p><a href="' . icms_patch_escape(icms_patch_url()) . '">' . _AM_PATCH_BACK . '</a></p>');
		break;

	case 'patch_reapply':
		$run = icms_patch_active_run($patchStaging);
		icms_patch_expect($run, Run::FILE_ROLLBACK_PHASES);
		try {
			$package = Package::open($run->zipPath());
			$manifest = Manifest::fromJson((string) $package->read(Manifest::FILE_NAME));
			$plan = (new Applier($patchRoot))->reapply($run, $package, $manifest, new Inspector($patchRoot, $patchStaging->base()));
			$package->close();
		} catch (PatchException $e) {
			icms_patch_page(icms_patch_problem_list(_AM_PATCH_BLOCKED, array($e->problem())));
		}
		if (!$plan->isApplicable()) {
			icms_patch_page(icms_patch_problem_list(_AM_PATCH_BLOCKED, $plan->blockers()));
		}
		redirect_header(icms_patch_url(), 0, _AM_PATCH_STATE_FILES_APPLIED);
		break;

	default:
		// Overview: upload form, the plan of a staged patch, or the state of an unfinished run.
		$html = '';
		$unavailable = array();
		if (!class_exists('ZipArchive')) {
			$unavailable[] = _AM_PATCH_NO_ZIP;
		}
		if (!ini_get('file_uploads')) {
			$unavailable[] = _AM_PATCH_NO_UPLOADS;
		}
		if (!$patchStaging->isUsable()) {
			$unavailable[] = sprintf(_AM_PATCH_NO_STAGING, '<code>' . icms_patch_escape($patchStaging->base()) . '</code>');
		}
		if ($unavailable !== array()) {
			icms_patch_page('<div class="errorMsg">' . _AM_PATCH_UNAVAILABLE . '<ul><li>' . implode('</li><li>', $unavailable) . '</li></ul></div>');
		}

		$html .= '<p>' . sprintf(_AM_PATCH_INSTALLED, icms_patch_escape(ICMS_VERSION_NAME), (int) ICMS_VERSION_BUILD) . '</p>';
		$run = $patchStaging->activeRun();

		if ($run === null) {
			$latest = $patchStaging->latestRun();
			if ($latest !== null) {
				// A run ended by its recovery script keeps its frozen library: the script ran from it.
				$patchStaging->cleanup($latest);
				if (Recovery::isLeftOver($latest, $patchRoot) && !Recovery::remove($latest, $patchRoot)) {
					$html .= icms_patch_admin_notice();
				}
			}
			$html .= '<p>' . _AM_PATCH_INTRO . '</p>'
				. '<div class="errorMsg">' . _AM_PATCH_BACKUP_ADVICE . '</div>'
				. '<form method="post" enctype="multipart/form-data" action="' . icms_patch_escape(ICMS_MODULES_URL . '/system/admin.php?fct=version') . '">'
				. '<input type="hidden" name="op" value="patch_upload" />' . icms::$security->getTokenHTML()
				. '<p><label>' . _AM_PATCH_FILE . ' <input type="file" name="patch_file" accept=".zip,application/zip" required /></label></p>'
				. '<p><small>' . sprintf(_AM_PATCH_LIMITS, icms_patch_escape(ini_get('upload_max_filesize')), icms_patch_escape(ini_get('post_max_size'))) . '</small></p>'
				. '<p><input type="submit" class="formButton" value="' . icms_patch_escape(_AM_PATCH_UPLOAD) . '" /></p></form>';
			icms_patch_page($html);
		}

		$html .= '<p>' . icms_patch_versions($run) . '</p>';
		$error = $run->get('error');
		if (is_array($error) && isset($error['code'])) {
			$html .= '<div class="errorMsg">' . sprintf(_AM_PATCH_LAST_ERROR, icms_patch_problem(new Problem((string) $error['code'], (array) ($error['params'] ?? array())))) . '</div>';
		}

		switch ($run->phase()) {
			case Run::STAGED:
				list($package, , $problems, $plan) = icms_patch_check($run, $patchRoot, $patchStaging);
				if ($package !== null) {
					$package->close();
				}
				if ($problems !== array()) {
					$html .= icms_patch_problem_list(_AM_PATCH_REFUSED, $problems);
				} elseif ($plan !== null) {
					$lists = array(
						_AM_PATCH_ADD => $plan->add,
						_AM_PATCH_MODIFY => $plan->modify,
						_AM_PATCH_DELETE => $plan->delete,
						_AM_PATCH_SKIP => $plan->skip,
					);
					foreach ($lists as $title => $paths) {
						if ($paths === array()) {
							continue;
						}
						$html .= '<details><summary>' . $title . ' (' . count($paths) . ')</summary><ul><li><code>'
							. implode('</code></li><li><code>', array_map('icms_patch_escape', $paths)) . '</code></li></ul></details>';
					}
					if (!$plan->isApplicable()) {
						$html .= icms_patch_problem_list(_AM_PATCH_BLOCKED, $plan->blockers());
					} else {
						$html .= '<div class="errorMsg">' . _AM_PATCH_BACKUP_ADVICE . '</div>'
							. icms_patch_button('patch_prepare', _AM_PATCH_CONFIRM);
					}
				}
				$html .= icms_patch_button('patch_discard', _AM_PATCH_DISCARD);
				break;

			case Run::PREPARED:
				$html .= '<p>' . _AM_PATCH_STATE_PREPARED . '</p>'
					. icms_patch_button('patch_apply', _AM_PATCH_START)
					. icms_patch_button('patch_discard', _AM_PATCH_DISCARD);
				break;

			case Run::SWAPPING:
			case Run::FILES_APPLIED:
				$html .= '<p>' . icms_patch_phase_text($run) . '</p>';
				if ($run->phase() === Run::FILES_APPLIED) {
					$html .= icms_patch_button('patch_finish', _AM_PATCH_FINISH);
				} else {
					$html .= icms_patch_button('patch_reapply', _AM_PATCH_REAPPLY);
				}
				$html .= icms_patch_button('patch_rollback', _AM_PATCH_ROLLBACK, _AM_PATCH_ROLLBACK_CONFIRM);
				break;

			case Run::DB_UPDATING:
				$html .= '<p>' . _AM_PATCH_STATE_DB_UPDATING . '</p>' . icms_patch_button('patch_finish', _AM_PATCH_RETRY_FINISH);
				break;
		}

		icms_patch_page($html);
}
