<?php
/**
 * Outcome of running a theme update
 *
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license		LICENSE.txt
 * @category	ICMS
 * @package		View
 * @subpackage	Theme
 */

namespace Icms\View\Theme;

/**
 * Success flag and messages of one theme update.
 */
final class UpdateResult {

	/** @var bool */
	private $success;

	/** @var string[] */
	private $messages;

	/**
	 * @param bool     $success
	 * @param string[] $messages
	 */
	public function __construct($success, array $messages) {
		$this->success = (bool) $success;
		$this->messages = $messages;
	}

	/**
	 * @return bool
	 */
	public function isSuccess() {
		return $this->success;
	}

	/**
	 * @return string[]
	 */
	public function getMessages() {
		return $this->messages;
	}
}
