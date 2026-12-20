<?php
/**
 * Applies a patch level core upgrade package
 */

defined('ICMS_ROOT_PATH') or die("ImpressCMS root path not defined");

/**
 * Downloads the upgrade package of a patch release and applies it to this installation
 *
 * The package holds the changed files, relative to the web root, and a removed.txt that
 * lists the files that no longer exist in the new version.
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @category	ICMS
 * @package		Core
 * @since		2.0.7
 */
class icms_core_Coreupgrader {

	/** List of files that are removed by the new version, in the root of the package */
	const REMOVED_LIST = 'removed.txt';

	/** Every release changes this file. It is copied last, so a failed upgrade can be retried */
	const VERSION_FILE = 'include/version.php';

	/** Protector in the package */
	const PROTECTOR_PATH = 'install/modules/protector/';

	/** Version of Protector, in the trust path */
	const PROTECTOR_VERSION_FILE = 'modules/protector/include/version.txt';

	/** Protector is not installed, or the package has no update for it */
	const PROTECTOR_NONE = '';

	/** Protector is updated together with the core */
	const PROTECTOR_UPDATED = 'updated';

	/** There is an update, but it does not fit the installed Protector */
	const PROTECTOR_SKIPPED = 'skipped';

	/** @var icms_core_Versioncheckergithub */
	private $checker;

	/** @var string installation to upgrade */
	private $rootPath;

	/** @var string trust path of that installation */
	private $trustPath;

	/** @var string one of the PROTECTOR_* constants */
	private $protectorStatus = self::PROTECTOR_NONE;

	/** @var string folder for the package and the extracted files */
	private $workPath;

	/** @var string[] */
	private $errors = array();

	/** @var string[] files that could not be deleted */
	private $notRemoved = array();

	/** @var string[] files that were copied */
	private $copied = array();

	/**
	 * @param icms_core_Versioncheckergithub $checker version checker, after check() was called
	 * @param string $rootPath installation to upgrade
	 * @param string $trustPath trust path of that installation
	 */
	public function __construct(icms_core_Versioncheckergithub $checker, $rootPath = ICMS_ROOT_PATH, $trustPath = ICMS_TRUST_PATH) {
		$this->checker = $checker;
		$this->rootPath = rtrim(str_replace('\\', '/', $rootPath), '/');
		$this->trustPath = rtrim(str_replace('\\', '/', $trustPath), '/');
		$this->workPath = self::getWorkPath($trustPath);
	}

	/**
	 * Folder in the trust path where packages are stored
	 *
	 * @param string $trustPath
	 * @return string
	 */
	static public function getWorkPath($trustPath = ICMS_TRUST_PATH) {
		return rtrim(str_replace('\\', '/', $trustPath), '/') . '/upgrade';
	}

	/**
	 * Create the folder for the packages, if it does not exist yet
	 *
	 * @param string $trustPath
	 * @return bool TRUE if the folder exists and is writable
	 */
	static public function createWorkPath($trustPath = ICMS_TRUST_PATH) {
		$path = self::getWorkPath($trustPath);
		return (is_dir($path) || @icms_core_Filesystem::mkdir($path, 0755, '')) && is_writable($path);
	}

	/**
	 * Download and apply the upgrade package
	 *
	 * @return bool TRUE if the new version is installed
	 */
	public function upgrade() {
		$asset = $this->checker->getUpgradeAsset();
		if (empty($asset)) {
			return $this->fail(_AM_VERSION_UPGRADE_NO_PACKAGE);
		}
		if (!class_exists('ZipArchive') || !function_exists('curl_init')) {
			return $this->fail(_AM_VERSION_UPGRADE_ERR_EXTENSION);
		}
		if (!self::createWorkPath($this->trustPath)) {
			return $this->fail(_AM_VERSION_UPGRADE_ERR_WORKPATH, $this->workPath);
		}

		// do not stop halfway when the browser disconnects
		ignore_user_abort(true);
		if (function_exists('set_time_limit')) {
			@set_time_limit(0);
		}

		$zipFile = $this->workPath . '/' . $asset['name'];
		$extractPath = $this->workPath . '/tmp-' . bin2hex(random_bytes(8));
		try {
			return $this->download($asset['url'], $zipFile)
				&& $this->verifyChecksum($zipFile, $asset)
				&& $this->extract($zipFile, $extractPath)
				&& $this->apply($extractPath);
		} finally {
			icms_core_Filesystem::deleteFile($zipFile);
			icms_core_Filesystem::deleteRecursive($extractPath);
		}
	}

	/**
	 * @return string[] messages, ready to use in HTML
	 */
	public function getErrors() {
		return $this->errors;
	}

	/**
	 * @return string[] files that are gone in the new version, but could not be deleted
	 */
	public function getNotRemoved() {
		return $this->notRemoved;
	}

	/**
	 * @return string[] files that were copied to the installation
	 */
	public function getCopied() {
		return $this->copied;
	}

	/**
	 * @return string one of the PROTECTOR_* constants
	 */
	public function getProtectorStatus() {
		return $this->protectorStatus;
	}

	/**
	 * Download a file to disk
	 *
	 * @param string $url
	 * @param string $target
	 * @return bool
	 */
	protected function download($url, $target) {
		$handle = @fopen($target, 'wb');
		if (!$handle) {
			return $this->fail(_AM_VERSION_UPGRADE_ERR_WORKPATH, $target);
		}
		$ch = curl_init($url);
		curl_setopt_array($ch, array(
			CURLOPT_FILE => $handle,
			// GitHub redirects to its file storage
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS => 5,
			CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
			CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
			CURLOPT_FAILONERROR => true,
			CURLOPT_CONNECTTIMEOUT => 15,
			CURLOPT_TIMEOUT => 300,
			CURLOPT_USERAGENT => 'ImpressCMS-VersionChecker/2.0',
		));
		$success = curl_exec($ch);
		$error = curl_error($ch);
		unset($ch);
		$success = fclose($handle) && $success;

		return $success ? true : $this->fail(_AM_VERSION_UPGRADE_ERR_DOWNLOAD, $error);
	}

	/**
	 * Compare the download with the size and the checksum that GitHub reports
	 *
	 * @param string $zipFile
	 * @param array $asset
	 * @return bool
	 */
	private function verifyChecksum($zipFile, array $asset) {
		clearstatcache(true, $zipFile);
		$valid = filesize($zipFile) === $asset['size'];
		if ($valid && $asset['sha256'] !== '') {
			$valid = hash_equals($asset['sha256'], hash_file('sha256', $zipFile));
		}
		return $valid ? true : $this->fail(_AM_VERSION_UPGRADE_ERR_CHECKSUM);
	}

	/**
	 * Check all entries of the package and extract it
	 *
	 * @param string $zipFile
	 * @param string $extractPath
	 * @return bool
	 */
	private function extract($zipFile, $extractPath) {
		$zip = new ZipArchive();
		if ($zip->open($zipFile) !== true) {
			return $this->fail(_AM_VERSION_UPGRADE_ERR_ZIP);
		}
		try {
			for ($i = 0; $i < $zip->numFiles; $i++) {
				$name = $zip->getNameIndex($i);
				if ($name === false || !self::isSafePath(rtrim($name, '/'))) {
					return $this->fail(_AM_VERSION_UPGRADE_ERR_UNSAFE, (string) $name);
				}
			}
			// makes sure that this is a core package for the expected version, with the expected layout
			$version = "'ImpressCMS " . $this->checker->getLatestVersionNumber() . ' ';
			if (strpos((string) $zip->getFromName(self::VERSION_FILE), $version) === false) {
				return $this->fail(_AM_VERSION_UPGRADE_ERR_CONTENT);
			}
			if (!icms_core_Filesystem::mkdir($extractPath, 0755, '') || !@$zip->extractTo($extractPath)) {
				return $this->fail(_AM_VERSION_UPGRADE_ERR_ZIP);
			}
			return true;
		} finally {
			$zip->close();
		}
	}

	/**
	 * Copy the new files and delete the removed files
	 *
	 * icms_core_Filesystem::copyRecursive() is not used, because it does not report failures
	 *
	 * @param string $extractPath
	 * @return bool
	 */
	private function apply($extractPath) {
		$this->protectorStatus = $this->checkProtector($extractPath);
		$files = $this->getPackageFiles($extractPath);
		$removed = $this->getRemovedFiles($extractPath);

		// check everything first, to avoid a half upgraded site
		foreach (array_merge($files, $removed) as $target) {
			if (!$this->isWritableTarget($target)) {
				$this->fail(_AM_VERSION_UPGRADE_ERR_WRITE, $target);
			}
		}
		if ($this->errors) {
			return false;
		}

		foreach ($files as $file => $target) {
			if ((!is_dir(dirname($target)) && !icms_core_Filesystem::mkdir(dirname($target), 0755, ''))
				|| !@copy($extractPath . '/' . $file, $target)) {
				return $this->fail(_AM_VERSION_UPGRADE_ERR_WRITE, $target);
			}
			$this->copied[] = $target;
			if (function_exists('opcache_invalidate')) {
				@opcache_invalidate($target, true);
			}
		}

		foreach ($removed as $target) {
			if (!@icms_core_Filesystem::deleteFile($target)) {
				$this->notRemoved[] = $target;
			}
		}
		return true;
	}

	/**
	 * Can the Protector files of the package be applied to the Protector of this site?
	 *
	 * A package only holds the Protector files that changed since the installed core version.
	 * A core upgrade by hand does not touch an installed Protector, so it can be older than
	 * the version that belongs to the core. Mixing the new files with it could break the site.
	 *
	 * @param string $extractPath
	 * @return string one of the PROTECTOR_* constants
	 */
	private function checkProtector($extractPath) {
		$installed = $this->readVersion($this->trustPath . '/' . self::PROTECTOR_VERSION_FILE);
		if ($installed === '' || !is_dir($this->rootPath . '/modules/protector') || !is_dir($extractPath . '/' . self::PROTECTOR_PATH)) {
			return self::PROTECTOR_NONE;
		}
		if ($installed === $this->readVersion($extractPath . '/' . self::PROTECTOR_PATH . 'trust_path/' . self::PROTECTOR_VERSION_FILE)) {
			return self::PROTECTOR_NONE;
		}

		// the version that was released with the installed core
		$file = $extractPath . '.protector';
		$errors = $this->errors;
		$url = 'https://raw.githubusercontent.com/ImpressCMS/impresscms/v' . $this->checker->getInstalledVersionNumber()
			. '/htdocs/' . self::PROTECTOR_PATH . 'trust_path/' . self::PROTECTOR_VERSION_FILE;
		$expected = $this->download($url, $file) ? $this->readVersion($file) : '';
		icms_core_Filesystem::deleteFile($file);
		// not being able to update Protector does not stop the core upgrade
		$this->errors = $errors;

		return $installed === $expected ? self::PROTECTOR_UPDATED : self::PROTECTOR_SKIPPED;
	}

	/**
	 * @param string $file
	 * @return string version in the file, or an empty string
	 */
	private function readVersion($file) {
		return is_file($file) ? trim((string) @file_get_contents($file)) : '';
	}

	/**
	 * Files to copy, with the version files at the end
	 *
	 * @param string $extractPath
	 * @return string[] target path, by path in the package
	 */
	private function getPackageFiles($extractPath) {
		$files = array();
		$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($extractPath, FilesystemIterator::SKIP_DOTS));
		foreach ($iterator as $item) {
			$file = str_replace('\\', '/', substr($item->getPathname(), strlen($extractPath) + 1));
			$target = $this->getTarget($file);
			// the extraction folder gets an index.html from icms_core_Filesystem::mkdir(); the core has none in its root
			if ($target !== '' && $file !== self::REMOVED_LIST && $file !== 'index.html') {
				$files[$file] = $target;
			}
		}
		ksort($files);
		foreach (array(self::PROTECTOR_PATH . 'trust_path/' . self::PROTECTOR_VERSION_FILE, self::VERSION_FILE) as $file) {
			if (isset($files[$file])) {
				$target = $files[$file];
				unset($files[$file]);
				$files[$file] = $target;
			}
		}
		return $files;
	}

	/**
	 * Files of this installation that the new version removes
	 *
	 * @param string $extractPath
	 * @return string[]
	 */
	private function getRemovedFiles($extractPath) {
		$list = $extractPath . '/' . self::REMOVED_LIST;
		$lines = is_file($list) ? file($list, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : array();
		$roots = array(realpath($this->rootPath) . DIRECTORY_SEPARATOR, realpath($this->trustPath) . DIRECTORY_SEPARATOR);
		$removed = array();
		foreach ($lines as $line) {
			$file = trim($line);
			if (!self::isSafePath($file) || is_file($extractPath . '/' . $file)) {
				continue;
			}
			$target = $this->getTarget($file);
			$path = $target === '' ? false : realpath($target);
			if ($path === false || !is_file($path)) {
				continue;
			}
			// a symbolic link in the path can point outside of the installation
			if (strpos($path, $roots[0]) === 0 || strpos($path, $roots[1]) === 0) {
				$removed[] = $target;
			}
		}
		return $removed;
	}

	/**
	 * Where does a file of the package belong in this installation?
	 *
	 * @param string $file path in the package
	 * @return string full path, or an empty string if the file has to be skipped
	 */
	private function getTarget($file) {
		if (!self::isProtected($file)) {
			return $this->rootPath . '/' . $file;
		}
		// Protector is released as a part of the installer, and runs from the web root and the trust path
		$pattern = '#^' . self::PROTECTOR_PATH . '(root|trust_path)/(modules/protector/(.+))$#';
		if ($this->protectorStatus !== self::PROTECTOR_UPDATED || !preg_match($pattern, $file, $match)) {
			return '';
		}
		$target = ($match[1] === 'root' ? $this->rootPath : $this->trustPath) . '/' . $match[2];
		if ($match[1] === 'trust_path') {
			// the settings of the site, and the filters that the site enabled or disabled
			if (strpos($match[3], 'configs/') === 0 || (strpos($match[3], 'filters_enabled/') === 0 && !is_file($target))) {
				return '';
			}
		}
		return $target;
	}

	/**
	 * Can this file be created, replaced or deleted?
	 *
	 * @param string $path
	 * @return bool
	 */
	private function isWritableTarget($path) {
		if (file_exists($path)) {
			return is_file($path) && is_writable($path);
		}
		do {
			$path = dirname($path);
		} while (!file_exists($path) && $path !== dirname($path));
		return is_dir($path) && is_writable($path);
	}

	/**
	 * Is this a relative path that stays inside its folder, on every operating system?
	 *
	 * @param string $path
	 * @return bool
	 */
	static private function isSafePath($path) {
		return $path !== ''
			&& $path[0] !== '/'
			&& !preg_match('/[\\\\:\x00-\x1f]/', $path)
			&& !in_array('..', explode('/', $path), true);
	}

	/**
	 * Files that belong to the site and not to the release
	 *
	 * mainfile.php holds the site's settings. The installer has to be deleted after
	 * the installation, so an upgrade must not bring it back.
	 *
	 * @param string $file
	 * @return bool
	 */
	static private function isProtected($file) {
		// Windows and macOS ignore the case of file names
		$file = strtolower(preg_replace('#(^|/)(\./|/)+#', '$1', $file));
		return $file === 'mainfile.php' || strpos($file, 'install/') === 0;
	}

	/**
	 * Add an error message
	 *
	 * @param string $message
	 * @param string $detail
	 * @return bool always FALSE
	 */
	private function fail($message, $detail = '') {
		$this->errors[] = $message . ($detail !== '' ? ' ' . htmlspecialchars($detail, ENT_QUOTES | ENT_SUBSTITUTE) : '');
		return false;
	}
}
