<?php
/**
 * Keeps the upload contexts of a module in line with its declaration
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		ICMS\File\Mimetype
 * @since		2.1
 */

namespace Icms\File\Mimetype;

/**
 * Creates, orphans and removes upload contexts when a module is installed, updated or uninstalled.
 *
 * A module declares its contexts in icms_version.php:
 * <code>
 * $modversion['upload_contexts'] = [
 *     'attachments' => [
 *         'title'     => '_MI_NEWS_UPLOAD_ATTACHMENTS',          // language constant name, or plain text
 *         'mimetypes' => ['pdf', 'zip', 'category:images'],     // registry extensions and/or categories
 *         'groups'    => [ICMS_GROUP_ADMIN, ICMS_GROUP_USERS],  // groups that get the defaults
 *     ],
 * ];
 * </code>
 *
 * Defaults are only granted when a context is created. Later module updates never change
 * the permissions of an existing context.
 *
 * Used by both copies of the module administration (system admin and installer).
 *
 * @package		ICMS\File\Mimetype
 */
class ContextSynchronizer {

	/** Title of a 'default' context that the module does not declare */
	public const DEFAULT_TITLE = '_CO_ICMS_UPLOADCONTEXT_DEFAULT';

	/** @var object|null upload context handler */
	private $contextHandler;

	/** @var object|null group permission handler */
	private $permissionHandler;

	/** @var Service */
	private $service;

	/** @var string[] */
	private $messages = [];

	/**
	 * @param object|null	$contextHandler		defaults to the system upload context handler
	 * @param object|null	$permissionHandler	defaults to the core group permission handler
	 * @param Service|null	$service
	 */
	public function __construct($contextHandler = null, $permissionHandler = null, ?Service $service = null) {
		$this->contextHandler = $contextHandler;
		$this->permissionHandler = $permissionHandler;
		$this->service = $service ?? Service::getInstance();
	}

	/**
	 * Create the declared contexts of a newly installed module and grant their defaults.
	 *
	 * @param object $module
	 * @return string[] messages for the installation log
	 */
	public function install($module): array {
		return $this->guard(function () use ($module) {
			return $this->synchronize($module, true);
		});
	}

	/**
	 * Create newly declared contexts, orphan contexts that are no longer declared,
	 * restore contexts that are declared again. Existing permissions are not changed.
	 *
	 * @param object $module
	 * @return string[] messages for the update log
	 */
	public function update($module): array {
		return $this->guard(function () use ($module) {
			return $this->synchronize($module, false);
		});
	}

	/**
	 * Remove all contexts of a module, and their permissions.
	 *
	 * @param object $module
	 * @return string[] messages for the uninstall log
	 */
	public function uninstall($module): array {
		return $this->guard(function () use ($module) {
			$this->messages = [];
			if (!$this->isAvailable()) {
				return $this->messages;
			}
			$this->contexts()->deleteByModule((int) $module->getVar('mid'));
			$this->service->clearCache();
			$this->messages[] = self::text('_MD_AM_UPLOADCONTEXTS_DELETED', 'Upload contexts deleted.');
			return $this->messages;
		});
	}

	/**
	 * Run a synchronisation step; a failure is reported, it never breaks the module administration.
	 *
	 * @return string[]
	 */
	private function guard(callable $step): array {
		try {
			return $step();
		} catch (\Throwable $e) {
			$this->messages[] = '<span style="color:#ff0000;">'
				. htmlspecialchars(self::text('_MD_AM_UPLOADCONTEXT_ERROR', 'Upload contexts could not be synchronised:') . ' ' . $e->getMessage(), ENT_QUOTES)
				. '</span>';
			return $this->messages;
		}
	}

	/**
	 * Normalise a declaration from icms_version.php.
	 *
	 * @param mixed $declaration	the 'upload_contexts' entry of the module definition
	 * @param array $registry		registry entries keyed by extension ({@see Service::getRegistry()})
	 * @param string[] $messages	receives a message for every skipped context or extension
	 * @return array<string, array{title: string, ids: int[], groups: int[]}>
	 */
	public static function parseDeclaration($declaration, array $registry, array &$messages = []): array {
		$ret = [];
		if (!is_array($declaration)) {
			return $ret;
		}
		foreach ($declaration as $name => $definition) {
			$name = (string) $name;
			if (!Service::isValidContextName($name)) {
				$messages[] = sprintf(self::text('_MD_AM_UPLOADCONTEXT_INVALID', 'Upload context %s skipped: invalid name.'), htmlspecialchars($name, ENT_QUOTES));
				continue;
			}
			$definition = is_array($definition) ? $definition : [];
			$ids = [];
			foreach ((array) ($definition['mimetypes'] ?? []) as $item) {
				$item = strtolower(trim((string) $item));
				if (strpos($item, 'category:') === 0) {
					$category = substr($item, strlen('category:'));
					foreach ($registry as $entry) {
						if ($entry['category'] === $category) {
							$ids[$entry['id']] = $entry['id'];
						}
					}
					continue;
				}
				$extension = ltrim($item, '.');
				if (isset($registry[$extension])) {
					$ids[$registry[$extension]['id']] = $registry[$extension]['id'];
				} else {
					$messages[] = sprintf(self::text('_MD_AM_UPLOADCONTEXT_UNKNOWNTYPE', 'Upload context %1$s: type %2$s is not in the mimetype registry and was skipped.'), $name, htmlspecialchars($extension, ENT_QUOTES));
				}
			}
			$ret[$name] = [
				'title' => isset($definition['title']) ? (string) $definition['title'] : '',
				'ids' => array_values($ids),
				'groups' => array_values(array_unique(array_map('intval', (array) ($definition['groups'] ?? [])))),
			];
		}
		return $ret;
	}

	/**
	 * @param object $module
	 * @param bool $install
	 * @return string[]
	 */
	private function synchronize($module, bool $install): array {
		$this->messages = [];
		if (!$this->isAvailable()) {
			return $this->messages;
		}
		$mid = (int) $module->getVar('mid');
		$declared = self::parseDeclaration($module->getInfo('upload_contexts'), $this->service->getRegistry(), $this->messages);
		$existing = $this->contexts()->getByModule($mid);

		foreach ($declared as $name => $definition) {
			if (isset($existing[$name])) {
				$context = $existing[$name];
				// declared again (or now declared by the module): keep the permissions
				if ((int) $context->getVar('orphaned') !== 0 || $context->getVar('source', 'n') !== 'module') {
					$context->setVar('orphaned', 0);
					$context->setVar('source', 'module');
					if ($definition['title'] !== '') {
						$context->setVar('title', $definition['title']);
					}
					$this->contexts()->insert($context, true);
					$this->messages[] = sprintf(self::text('_MD_AM_UPLOADCONTEXT_RESTORED', 'Upload context %s is declared again.'), $name);
				}
				continue;
			}
			if ($this->createContext($mid, $name, $definition['title'])) {
				foreach ($definition['groups'] as $group) {
					foreach ($definition['ids'] as $id) {
						$this->permissions()->addRight(Service::permissionName($name), $id, $group, $mid);
					}
				}
				$this->messages[] = sprintf(self::text('_MD_AM_UPLOADCONTEXT_CREATED', 'Upload context %s created.'), $name);
			}
		}

		if (!$install) {
			foreach ($existing as $name => $context) {
				if ($name === Service::DEFAULT_CONTEXT || isset($declared[$name])) {
					continue;
				}
				if ($context->getVar('source', 'n') === 'module' && (int) $context->getVar('orphaned') === 0) {
					$context->setVar('orphaned', 1);
					$this->contexts()->insert($context, true);
					$this->messages[] = sprintf(self::text('_MD_AM_UPLOADCONTEXT_ORPHANED', 'Upload context %s is no longer declared by the module and is now orphaned. Its permissions are kept.'), $name);
				}
			}
		}

		if (!isset($declared[Service::DEFAULT_CONTEXT]) && !isset($existing[Service::DEFAULT_CONTEXT])) {
			if ($this->createContext($mid, Service::DEFAULT_CONTEXT, self::DEFAULT_TITLE)) {
				$this->copyTemplatePermissions($mid);
				$this->messages[] = sprintf(self::text('_MD_AM_UPLOADCONTEXT_CREATED', 'Upload context %s created.'), Service::DEFAULT_CONTEXT);
			}
		}

		$this->service->clearCache();
		return $this->messages;
	}

	/**
	 * Give the 'default' context of a module the permissions of the system module's 'default' context.
	 */
	private function copyTemplatePermissions(int $mid): void {
		$systemMid = $this->service->getModuleId('system');
		if ($systemMid === null || $systemMid === $mid) {
			return;
		}
		$name = Service::permissionName(Service::DEFAULT_CONTEXT);
		$criteria = new \Icms\Db\Criteria\Compo(new \Icms\Db\Criteria\Item('gperm_modid', $systemMid));
		$criteria->add(new \Icms\Db\Criteria\Item('gperm_name', $name));
		foreach ($this->permissions()->getObjects($criteria) as $permission) {
			$this->permissions()->addRight($name, (int) $permission->getVar('gperm_itemid'), (int) $permission->getVar('gperm_groupid'), $mid);
		}
	}

	private function createContext(int $mid, string $name, string $title): bool {
		$context = $this->contexts()->create();
		$context->setVar('mid', $mid);
		$context->setVar('name', $name);
		$context->setVar('title', $title);
		$context->setVar('source', 'module');
		$context->setVar('orphaned', 0);
		if (!$this->contexts()->insert($context, true)) {
			$this->messages[] = sprintf(self::text('_MD_AM_UPLOADCONTEXT_FAILED', 'Upload context %s could not be created.'), $name)
				. ' ' . implode(' ', (array) $context->getErrors());
			return false;
		}
		return true;
	}

	/**
	 * Whether the upload context table exists (it does not before the system module update has run).
	 */
	private function isAvailable(): bool {
		$handler = $this->contexts();
		if (!$handler) {
			return false;
		}
		$db = \icms::$xoopsDB;
		$result = $db->queryF("SHOW TABLES LIKE '" . $db->prefix('system_uploadcontext') . "'");
		return $result && $db->getRowsNum($result) > 0;
	}

	private function contexts() {
		if ($this->contextHandler === null) {
			$this->contextHandler = \icms_getModuleHandler('uploadcontext', 'system', null, true);
		}
		return $this->contextHandler;
	}

	private function permissions() {
		if ($this->permissionHandler === null) {
			$this->permissionHandler = \icms::handler('icms_member_groupperm');
		}
		return $this->permissionHandler;
	}

	/**
	 * Translated message, with an English fallback when the language file is not loaded.
	 */
	private static function text(string $constant, string $fallback): string {
		return defined($constant) ? (string) constant($constant) : $fallback;
	}
}
