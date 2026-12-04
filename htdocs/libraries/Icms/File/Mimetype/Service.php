<?php
/**
 * Mimetype service: registry lookups, upload contexts and upload permissions
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		ICMS\File\Mimetype
 * @since		2.1
 */

namespace Icms\File\Mimetype;

/**
 * Single entry point for everything that decides which files may be uploaded where.
 *
 * Both the uploader and modules use this class, so what a module shows to its
 * users (for example in an "accept" attribute) is exactly what an upload accepts.
 *
 * Permissions are stored in group_permission with:
 *  - gperm_modid  = the module the upload belongs to
 *  - gperm_name   = 'mime:' . context name
 *  - gperm_itemid = the registry entry id (mimetypeid)
 *
 * There is no webmaster bypass: webmasters follow the same permissions as any group.
 *
 * Usage in a module:
 * <code>
 * $mimetypes = \Icms\File\Mimetype\Service::getInstance();
 * $accept = $mimetypes->getAcceptAttribute('news', 'attachments');
 * if ($mimetypes->isAllowed('pdf', 'news', 'attachments')) { ... }
 * </code>
 *
 * @package		ICMS\File\Mimetype
 */
class Service {

	/** Name of the context every module has */
	public const DEFAULT_CONTEXT = 'default';

	/** Prefix of the permission name in group_permission */
	public const PERMISSION_PREFIX = 'mime:';

	/** Valid context names */
	public const CONTEXT_NAME_PATTERN = '/^[a-z0-9_]{1,40}$/';

	/** Registry categories, in display order */
	public const CATEGORIES = ['images', 'documents', 'archives', 'audio', 'video', 'text', 'other'];

	/** @var Service|null */
	private static $instance;

	/** @var RepositoryInterface */
	private $repository;

	/** @var array<string, array>|null registry keyed by lower case extension */
	private $registry;

	/** @var array<int, array> contexts per module id */
	private $contexts = [];

	/** @var array<string, int|null> module ids per dirname */
	private $moduleIds = [];

	/** @var array<string, int[]> permitted ids per module, context and groups */
	private $permitted = [];

	/** @var bool|null overrides content detection availability (tests) */
	private $contentDetection;

	public function __construct(?RepositoryInterface $repository = null) {
		$this->repository = $repository ?? new DatabaseRepository();
	}

	/**
	 * Shared instance for the current request.
	 */
	public static function getInstance(): self {
		if (self::$instance === null) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Replace (or with null, reset) the shared instance.
	 */
	public static function setInstance(?self $instance): void {
		self::$instance = $instance;
	}

	/**
	 * Forget everything cached in this instance (after changing registry, contexts or permissions).
	 */
	public function clearCache(): void {
		$this->registry = null;
		$this->contexts = [];
		$this->moduleIds = [];
		$this->permitted = [];
	}

	/**
	 * Permission name used in group_permission for a context.
	 */
	public static function permissionName(string $context): string {
		return self::PERMISSION_PREFIX . $context;
	}

	/**
	 * Whether a string is a valid context name.
	 */
	public static function isValidContextName(string $name): bool {
		return (bool) preg_match(self::CONTEXT_NAME_PATTERN, $name);
	}

	/**
	 * Split a space separated list of mime types.
	 *
	 * @return string[]
	 */
	public static function splitTypes(string $types): array {
		$ret = [];
		foreach (preg_split('/\s+/', trim($types)) as $type) {
			if ($type !== '' && !in_array($type, $ret, true)) {
				$ret[] = $type;
			}
		}
		return $ret;
	}

	/**
	 * Extension of a file name, in lower case, or '' if it has none.
	 */
	public static function extensionOf(string $filename): string {
		$pos = strrpos($filename, '.');
		return $pos === false ? '' : strtolower(substr($filename, $pos + 1));
	}

	/* ------------------------------------------------------------------
	 * Registry
	 * ------------------------------------------------------------------ */

	/**
	 * All registry entries, keyed by lower case extension.
	 *
	 * @return array<string, array{id: int, extension: string, types: string[], name: string, category: string}>
	 */
	public function getRegistry(): array {
		if ($this->registry === null) {
			$this->registry = [];
			foreach ($this->repository->getRegistry() as $entry) {
				if ($entry['extension'] !== '' && !isset($this->registry[$entry['extension']])) {
					$this->registry[$entry['extension']] = $entry;
				}
			}
		}
		return $this->registry;
	}

	/**
	 * Registry entry for an extension (case insensitive), or null.
	 */
	public function getEntryForExtension(string $extension): ?array {
		$registry = $this->getRegistry();
		$extension = strtolower(ltrim(trim($extension), '.'));
		return $registry[$extension] ?? null;
	}

	/**
	 * Registry entry for a file name, or null.
	 */
	public function getEntryForFilename(string $filename): ?array {
		$extension = self::extensionOf($filename);
		return $extension === '' ? null : $this->getEntryForExtension($extension);
	}

	/**
	 * Canonical mime type of an entry (its first accepted type).
	 */
	public static function canonicalType(array $entry): string {
		return $entry['types'][0] ?? 'application/octet-stream';
	}

	/**
	 * Whether a mime type is one of the accepted types of an entry.
	 */
	public static function acceptsType(array $entry, string $type): bool {
		$type = strtolower(trim($type));
		foreach ($entry['types'] as $accepted) {
			if (strtolower($accepted) === $type) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether at least one accepted type of an entry is in a list supplied by code.
	 *
	 * Matching on any accepted type keeps lists with legacy aliases
	 * (image/pjpeg, image/x-png, ...) working.
	 *
	 * @param string[] $codeList
	 */
	public static function matchesCodeList(array $entry, array $codeList): bool {
		foreach ($codeList as $type) {
			if (self::acceptsType($entry, (string) $type)) {
				return true;
			}
		}
		return false;
	}

	/* ------------------------------------------------------------------
	 * Content detection
	 * ------------------------------------------------------------------ */

	/**
	 * Whether the server can detect the mime type of file contents.
	 */
	public function isContentDetectionAvailable(): bool {
		if ($this->contentDetection !== null) {
			return $this->contentDetection;
		}
		return class_exists('finfo', false) || function_exists('finfo_open');
	}

	/**
	 * Force content detection on or off (null restores autodetection). Meant for tests.
	 */
	public function setContentDetectionAvailable(?bool $available): void {
		$this->contentDetection = $available;
	}

	/**
	 * Mime type detected from the content of a file, or null when it cannot be determined.
	 */
	public function detectContentType(string $path): ?string {
		if (!$this->isContentDetectionAvailable() || !is_file($path) || !is_readable($path)) {
			return null;
		}
		$type = false;
		if (class_exists('finfo', false)) {
			$finfo = new \finfo(FILEINFO_MIME_TYPE);
			$type = $finfo->file($path);
		} elseif (function_exists('finfo_open')) {
			$handle = finfo_open(FILEINFO_MIME_TYPE);
			if ($handle) {
				$type = finfo_file($handle, $path);
				finfo_close($handle);
			}
		}
		return is_string($type) && $type !== '' ? strtolower($type) : null;
	}

	/* ------------------------------------------------------------------
	 * Contexts
	 * ------------------------------------------------------------------ */

	/**
	 * Module id of a module, or null if it is not installed.
	 */
	public function getModuleId(string $dirname): ?int {
		if (!array_key_exists($dirname, $this->moduleIds)) {
			$this->moduleIds[$dirname] = $this->repository->getModuleId($dirname);
		}
		return $this->moduleIds[$dirname];
	}

	/**
	 * Raw contexts of a module, keyed by name.
	 *
	 * @return array<string, array{id: int, name: string, title: string, source: string, orphaned: bool}>
	 */
	private function contextsOf(int $mid): array {
		if (!isset($this->contexts[$mid])) {
			$this->contexts[$mid] = $this->repository->getContexts($mid);
		}
		return $this->contexts[$mid];
	}

	/**
	 * Contexts of a module, with translated titles. Includes webmaster-created and orphaned contexts.
	 *
	 * @return array<string, array{id: int, name: string, title: string, source: string, orphaned: bool}>
	 */
	public function getContexts(string $dirname): array {
		$mid = $this->getModuleId($dirname);
		if ($mid === null) {
			return [];
		}
		$ret = [];
		foreach ($this->contextsOf($mid) as $name => $context) {
			$context['title'] = self::translateTitle($context['title'], $name);
			$ret[$name] = $context;
		}
		return $ret;
	}

	/**
	 * Title of a context: a language constant name is translated, any other text is used as is.
	 */
	public static function translateTitle(string $title, string $name = ''): string {
		if ($title === '') {
			return $name;
		}
		if (preg_match('/^_[A-Z0-9_]+$/', $title) && defined($title)) {
			return (string) constant($title);
		}
		return $title;
	}

	/**
	 * The context that applies: the requested one if the module has it, otherwise 'default'.
	 */
	public function resolveContext(string $dirname, ?string $context = null): string {
		$context = $context === null ? '' : trim($context);
		if ($context === '' || $context === self::DEFAULT_CONTEXT) {
			return self::DEFAULT_CONTEXT;
		}
		$mid = $this->getModuleId($dirname);
		if ($mid !== null && isset($this->contextsOf($mid)[$context])) {
			return $context;
		}
		$this->notice(sprintf('Unknown upload context "%s" for module "%s", the "default" context is used.', $context, $dirname));
		return self::DEFAULT_CONTEXT;
	}

	/* ------------------------------------------------------------------
	 * Permissions
	 * ------------------------------------------------------------------ */

	/**
	 * Groups of the current user (the anonymous group for visitors).
	 *
	 * @return int[]
	 */
	public static function currentGroups(): array {
		if (class_exists('icms', false) && isset(\icms::$user) && is_object(\icms::$user)) {
			return array_map('intval', \icms::$user->getGroups());
		}
		return [defined('ICMS_GROUP_ANONYMOUS') ? (int) ICMS_GROUP_ANONYMOUS : 3];
	}

	/**
	 * Registry entries the groups may upload in a module and context, keyed by extension.
	 *
	 * @param int[]|null $groups defaults to the groups of the current user
	 * @return array<string, array{id: int, extension: string, types: string[], name: string, category: string}>
	 */
	public function getAllowed(string $dirname, ?string $context = null, ?array $groups = null): array {
		$ids = $this->permittedIds($dirname, $context, $groups);
		if (empty($ids)) {
			return [];
		}
		$ret = [];
		foreach ($this->getRegistry() as $extension => $entry) {
			if (isset($ids[$entry['id']])) {
				$ret[$extension] = $entry;
			}
		}
		ksort($ret);
		return $ret;
	}

	/**
	 * Whether the groups may upload a registry entry in a module and context.
	 *
	 * @param int[]|null $groups defaults to the groups of the current user
	 */
	public function isEntryPermitted(array $entry, string $dirname, ?string $context = null, ?array $groups = null): bool {
		return isset($this->permittedIds($dirname, $context, $groups)[$entry['id']]);
	}

	/**
	 * Whether the groups may upload an extension (pdf, .pdf) or a mime type (application/pdf)
	 * in a module and context.
	 *
	 * @param int[]|null $groups defaults to the groups of the current user
	 */
	public function isAllowed(string $extensionOrType, string $dirname, ?string $context = null, ?array $groups = null): bool {
		$extensionOrType = trim($extensionOrType);
		if (strpos($extensionOrType, '/') === false) {
			$entry = $this->getEntryForExtension($extensionOrType);
			return $entry !== null && $this->isEntryPermitted($entry, $dirname, $context, $groups);
		}
		foreach ($this->getAllowed($dirname, $context, $groups) as $entry) {
			if (self::acceptsType($entry, $extensionOrType)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Value for the accept attribute of a file input, for example ".gif,.jpg,.png".
	 *
	 * @param int[]|null $groups defaults to the groups of the current user
	 */
	public function getAcceptAttribute(string $dirname, ?string $context = null, ?array $groups = null): string {
		$extensions = [];
		foreach (array_keys($this->getAllowed($dirname, $context, $groups)) as $extension) {
			$extensions[] = '.' . $extension;
		}
		return implode(',', $extensions);
	}

	/**
	 * Permitted registry ids, as a set (id => true).
	 *
	 * @param int[]|null $groups
	 * @return array<int, bool>
	 */
	private function permittedIds(string $dirname, ?string $context, ?array $groups): array {
		$mid = $this->getModuleId($dirname);
		if ($mid === null) {
			return [];
		}
		$context = $this->resolveContext($dirname, $context);
		$groups = $groups === null ? self::currentGroups() : array_map('intval', $groups);
		sort($groups);
		$key = $mid . '|' . $context . '|' . implode(',', $groups);
		if (!isset($this->permitted[$key])) {
			$ids = $this->repository->getPermittedIds($mid, self::permissionName($context), $groups);
			$this->permitted[$key] = array_fill_keys(array_map('intval', $ids), true);
		}
		return $this->permitted[$key];
	}

	/**
	 * Report a notice in the debug output.
	 */
	protected function notice(string $message): void {
		if (class_exists('icms', false) && isset(\icms::$logger) && is_object(\icms::$logger)) {
			\icms::$logger->addExtra('Upload', $message);
		}
	}
}
