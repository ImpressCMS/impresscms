<?php
/**
 * Registry of the themes in themes/ with their installed versions
 *
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license		LICENSE.txt
 * @category	ICMS
 * @package		View
 * @subpackage	Theme
 */

namespace Icms\View\Theme;

/**
 * Finds the themes on disk, keeps their installed version and runs updates.
 *
 * Only the folders directly inside the themes path are looked at; admin themes
 * of the system module are not part of this registry.
 */
final class Registry {

	/** Template files that make a folder a theme */
	const TEMPLATE_FILES = array('theme.html', 'theme.html.tpl', 'theme_admin.html', 'theme_admin.html.tpl');

	/** Optional script of a theme that runs when it is updated */
	const UPDATE_SCRIPT = 'theme_update.php';

	/** @var RecordStoreInterface */
	private $store;

	/** @var string */
	private $themesPath;

	/** @var callable|null Called with the folder name after a successful update */
	private $afterUpdate;

	/** @var callable Returns the current unix time */
	private $clock;

	/**
	 * @param RecordStoreInterface $store
	 * @param string               $themesPath  Absolute path of the themes folder
	 * @param callable|null        $afterUpdate Called with the folder name after a successful update, e.g. to clear template caches
	 * @param callable|null        $clock       Returns the current unix time; defaults to time()
	 */
	public function __construct(RecordStoreInterface $store, $themesPath, $afterUpdate = null, $clock = null) {
		$this->store = $store;
		$this->themesPath = rtrim((string) $themesPath, '/\\');
		$this->afterUpdate = $afterUpdate;
		$this->clock = $clock !== null ? $clock : 'time';
	}

	/**
	 * Is the folder a theme: does it hold at least one of the theme template files
	 *
	 * @param string $path Absolute path of a folder
	 * @return bool
	 */
	public static function isThemeFolder($path) {
		foreach (self::TEMPLATE_FILES as $file) {
			if (is_file($path . '/' . $file)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Folder names of the themes on disk
	 *
	 * @return string[] Sorted
	 */
	public function discover() {
		$themes = array();
		if (!is_dir($this->themesPath)) {
			return $themes;
		}
		foreach (\Icms\Core\Filesystem::getDirList($this->themesPath) as $name) {
			if (self::isThemeFolder($this->themesPath . '/' . $name)) {
				$themes[] = $name;
			}
		}
		sort($themes, SORT_STRING);
		return $themes;
	}

	/**
	 * Register the themes that have no record yet and report the status of every theme
	 *
	 * New themes are recorded at the version they declare; their update script is not run.
	 *
	 * @return ThemeEntry[] Indexed by folder name, sorted by folder name
	 */
	public function synchronise() {
		$records = $this->store->all();
		$entries = array();

		foreach ($this->discover() as $dirname) {
			$metadata = MetadataReader::read($this->themesPath . '/' . $dirname);
			if (!isset($records[$dirname])) {
				$version = ($metadata !== null && $metadata->isValid()) ? $metadata->getVersion() : '';
				$time = (int) call_user_func($this->clock);
				$this->store->save($dirname, $version, $time);
				$records[$dirname] = array('version' => $version, 'last_update' => $time);
			}
			$record = $records[$dirname];
			$entries[$dirname] = new ThemeEntry(
				$dirname,
				$metadata,
				$record['version'],
				$record['last_update'],
				Status::resolve(true, $metadata, $record['version'])
			);
		}

		foreach ($records as $dirname => $record) {
			if (!isset($entries[$dirname])) {
				$entries[$dirname] = new ThemeEntry($dirname, null, $record['version'], $record['last_update'], Status::MISSING);
			}
		}

		ksort($entries, SORT_STRING);
		return $entries;
	}

	/**
	 * Run the update of a theme
	 *
	 * Runs the theme's update script when it has one and then records the
	 * declared version. Nothing is recorded when the script fails.
	 *
	 * @param string $dirname Folder name of the theme
	 * @return UpdateResult
	 */
	public function update($dirname) {
		$entries = $this->synchronise();
		if (!isset($entries[$dirname]) || $entries[$dirname]->status !== Status::UPDATE_AVAILABLE) {
			return new UpdateResult(false, array('This theme does not need an update.'));
		}
		$entry = $entries[$dirname];
		$messages = array();

		$script = $this->themesPath . '/' . $dirname . '/' . self::UPDATE_SCRIPT;
		if (is_file($script)) {
			try {
				$callback = self::loadScript($script);
				if (!is_callable($callback)) {
					return new UpdateResult(false, array(self::UPDATE_SCRIPT . ' must return a function.'));
				}
				$ok = $callback($entry->recordedVersion, $messages);
			} catch (\Throwable $e) {
				$messages[] = $e->getMessage();
				return new UpdateResult(false, $messages);
			}
			if ($ok !== true) {
				return new UpdateResult(false, $messages);
			}
		}

		if (!$this->store->save($dirname, $entry->metadata->getVersion(), (int) call_user_func($this->clock))) {
			$messages[] = 'The new version could not be recorded.';
			return new UpdateResult(false, $messages);
		}
		if ($this->afterUpdate !== null) {
			call_user_func($this->afterUpdate, $dirname);
		}
		return new UpdateResult(true, $messages);
	}

	/**
	 * Remove the record of a theme whose folder no longer exists
	 *
	 * @param string $dirname
	 * @return bool False when the theme still exists or has no record
	 */
	public function forget($dirname) {
		$entries = $this->synchronise();
		if (!isset($entries[$dirname]) || $entries[$dirname]->status !== Status::MISSING) {
			return false;
		}
		return $this->store->remove($dirname);
	}

	/**
	 * Include an update script in an isolated scope
	 *
	 * @param string $file
	 * @return mixed What the script returns
	 */
	private static function loadScript($file) {
		return (static function () use ($file) {
			return include $file;
		})();
	}
}
