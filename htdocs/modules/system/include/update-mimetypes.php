<?php
/**
 * System module update: from the global mimetype permission (use_extension, dirname)
 * to upload permissions per module, context and group (dbversion 52, ImpressCMS 2.1 beta 2)
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		System
 * @subpackage	Mimetypes
 * @since		2.1
 */

defined('ICMS_ROOT_PATH') or die('ImpressCMS root path not defined');

use Icms\File\Mimetype\Service;

/*
 * The module administration includes the update script *before* it runs the automatic IPF
 * upgrade of the module's tables, and that upgrade drops system_mimetype.dirname. The backup
 * therefore runs when this file is included (update.php includes it at load time): this is
 * the last moment the old module lists still exist. It only acts while the dirname column exists.
 */
if (isset(icms::$xoopsDB) && is_object(icms::$xoopsDB)) {
	$GLOBALS['icms_mimetype_upgrade_messages'] = icms_mimetype_upgrade_backup();
}

/**
 * Keep the old module lists and grants before the automatic IPF upgrade drops the dirname column.
 *
 * The backup table system_mimetype_legacy has one row per registry entry, with its old module
 * list and the groups that held use_extension on it. It allows a downgrade and is used by
 * {@link icms_mimetype_upgrade_migrate()}. It will be removed in the next major version.
 *
 * @return string[] messages
 * @throws \RuntimeException when the old settings cannot be saved: the update must stop before it drops them
 */
function icms_mimetype_upgrade_backup() {
	$db = icms::$xoopsDB;
	$messages = array();
	$mimetypeTable = new icms_db_legacy_updater_Table('system_mimetype');
	$backupTable = new icms_db_legacy_updater_Table('system_mimetype_legacy');
	// only a 2.0 registry (with the dirname column) has something to keep
	if (!$mimetypeTable->exists() || !$mimetypeTable->fieldExists('dirname')) {
		return $messages;
	}
	// an interrupted update can leave the table without all its rows: the missing ones are added below
	if (!$backupTable->exists()) {
		$backupTable->setStructure("mimetypeid int(11) NOT NULL default '0',
			extension varchar(60) NOT NULL default '',
			dirname varchar(255) NOT NULL default '',
			use_extension_groups varchar(255) NOT NULL default '',
			PRIMARY KEY (mimetypeid)");
		if (!$backupTable->createTable()) {
			throw new \RuntimeException('The table system_mimetype_legacy could not be created.');
		}
	}

	$saved = array();
	$result = $db->query('SELECT mimetypeid FROM ' . $db->prefix('system_mimetype_legacy'));
	while ($result && ($row = $db->fetchArray($result))) {
		$saved[(int) $row['mimetypeid']] = TRUE;
	}

	$grants = array();
	$result = $db->query('SELECT gperm_itemid, gperm_groupid FROM ' . $db->prefix('group_permission')
		. " WHERE gperm_name = 'use_extension'");
	if (!$result) {
		throw new \RuntimeException('The old mimetype permissions could not be read.');
	}
	while (($row = $db->fetchArray($result))) {
		$grants[(int) $row['gperm_itemid']][] = (int) $row['gperm_groupid'];
	}

	$result = $db->query('SELECT mimetypeid, extension, dirname FROM ' . $db->prefix('system_mimetype'));
	if (!$result) {
		throw new \RuntimeException('The old mimetype module lists could not be read.');
	}
	while (($row = $db->fetchArray($result))) {
		$id = (int) $row['mimetypeid'];
		if (isset($saved[$id])) {
			continue;
		}
		$inserted = $db->queryF('INSERT INTO ' . $db->prefix('system_mimetype_legacy') . ' (mimetypeid, extension, dirname, use_extension_groups) VALUES ('
			. $id . ', ' . $db->quoteString((string) $row['extension']) . ', '
			. $db->quoteString((string) $row['dirname']) . ', '
			. $db->quoteString(isset($grants[$id]) ? implode(',', array_unique($grants[$id])) : '') . ')');
		if (!$inserted) {
			throw new \RuntimeException('The old mimetype module lists could not be saved in system_mimetype_legacy.');
		}
	}
	$messages[] = 'Saved the old mimetype module lists and permissions in system_mimetype_legacy.';
	return $messages;
}

/**
 * Move to the registry with categories, upload contexts and mime:<context> permissions.
 *
 * @param	object	$module	the system module
 * @return	string[] messages
 */
function icms_mimetype_upgrade_migrate($module) {
	$db = icms::$xoopsDB;
	$messages = array();
	$gperm_handler = icms::handler('icms_member_groupperm');

	// 1. the registry: categories, content-detection aliases (only added) and missing entries
	$defaults = include ICMS_ROOT_PATH . '/modules/system/include/mimetype_registry.php';
	$mimetypeTable = new icms_db_legacy_updater_Table('system_mimetype');
	if (!$mimetypeTable->fieldExists('category')) {
		$db->queryF('ALTER TABLE ' . $db->prefix('system_mimetype') . " ADD `category` varchar(20) NOT NULL default 'other'");
	}
	$existing = array();
	$result = $db->query('SELECT mimetypeid, extension, types, category FROM ' . $db->prefix('system_mimetype'));
	while ($result && ($row = $db->fetchArray($result))) {
		$existing[strtolower(trim($row['extension']))] = $row;
	}
	$added = 0;
	foreach ($defaults as $extension => $default) {
		list($types, $name, $category) = $default;
		if (isset($existing[$extension])) {
			$row = $existing[$extension];
			$merged = Service::splitTypes($row['types'] . ' ' . $types);
			$sets = array('extension = ' . $db->quoteString($extension), 'types = ' . $db->quoteString(implode(' ', $merged)));
			if ($row['category'] === '' || $row['category'] === 'other') {
				$sets[] = 'category = ' . $db->quoteString($category);
			}
			$db->queryF('UPDATE ' . $db->prefix('system_mimetype') . ' SET ' . implode(', ', $sets) . ' WHERE mimetypeid = ' . (int) $row['mimetypeid']);
		} else {
			$db->queryF('INSERT INTO ' . $db->prefix('system_mimetype') . ' (extension, types, name, category) VALUES ('
				. $db->quoteString($extension) . ', ' . $db->quoteString($types) . ', ' . $db->quoteString($name) . ', ' . $db->quoteString($category) . ')');
			$added++;
		}
	}
	$messages[] = sprintf('Mimetype registry updated: categories and content-detection aliases set, %d entries added.', $added);

	// registry ids by extension, after the additions
	$ids = array();
	$result = $db->query('SELECT mimetypeid, extension FROM ' . $db->prefix('system_mimetype'));
	while ($result && ($row = $db->fetchArray($result))) {
		$ids[strtolower(trim($row['extension']))] = (int) $row['mimetypeid'];
	}

	// 2. the context table, with its unique key (the automatic upgrade creates the table without it)
	$contextTable = new icms_db_legacy_updater_Table('system_uploadcontext');
	if (!$contextTable->exists()) {
		$contextTable->setStructure("contextid int(11) NOT NULL auto_increment,
			mid smallint(5) unsigned NOT NULL default '0',
			name varchar(40) NOT NULL default '',
			title varchar(255) NOT NULL default '',
			source varchar(10) NOT NULL default 'module',
			orphaned tinyint(1) unsigned NOT NULL default '0',
			PRIMARY KEY (contextid),
			UNIQUE KEY mid_name (mid, name)");
		$contextTable->createTable();
	} else {
		$result = $db->query('SHOW INDEX FROM ' . $db->prefix('system_uploadcontext') . " WHERE Key_name = 'mid_name'");
		if (!$result || $db->getRowsNum($result) === 0) {
			$db->queryF('ALTER TABLE ' . $db->prefix('system_uploadcontext') . ' ADD UNIQUE KEY mid_name (mid, name)');
		}
	}

	// 3. the old grants: registry id => groups, and registry id => module list
	$legacyGrants = array();
	$legacyModules = array();
	$backupTable = new icms_db_legacy_updater_Table('system_mimetype_legacy');
	if ($backupTable->exists()) {
		$result = $db->query('SELECT mimetypeid, dirname, use_extension_groups FROM ' . $db->prefix('system_mimetype_legacy'));
		while ($result && ($row = $db->fetchArray($result))) {
			$id = (int) $row['mimetypeid'];
			$groups = array_filter(array_map('intval', explode(',', (string) $row['use_extension_groups'])));
			if ($groups) {
				$legacyGrants[$id] = $groups;
			}
			$legacyModules[$id] = array_filter(array_map('trim', explode('|', (string) $row['dirname'])));
		}
	}
	$legacyGroups = array();
	foreach ($legacyGrants as $groups) {
		$legacyGroups = array_merge($legacyGroups, $groups);
	}
	$legacyGroups = array_values(array_unique($legacyGroups));
	if (empty($legacyGroups)) {
		$legacyGroups = array(ICMS_GROUP_ADMIN, ICMS_GROUP_USERS);
	}
	// modules a webmaster named in at least one old module list
	$configuredModules = array();
	foreach ($legacyModules as $dirnames) {
		$configuredModules = array_merge($configuredModules, $dirnames);
	}
	$configuredModules = array_unique($configuredModules);

	$contextHandler = icms_getModuleHandler('uploadcontext', 'system');
	// A context that exists is skipped, so it is stored after its permissions: an interrupted update never
	// leaves a context without them. Permissions that such an update left without a context are replaced.
	$createContext = function ($mid, $name, $title, array $grants) use ($contextHandler, $gperm_handler) {
		if ($contextHandler->getByName($mid, $name)) {
			return;
		}
		$permission = Service::permissionName($name);
		$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item('gperm_modid', $mid));
		$criteria->add(new icms_db_criteria_Item('gperm_name', $permission));
		$stored = $gperm_handler->deleteAll($criteria);
		foreach ($grants as $id => $groups) {
			foreach ($groups as $group) {
				$stored = $stored && $gperm_handler->addRight($permission, $id, $group, $mid);
			}
		}
		$context = $contextHandler->create();
		$context->setVar('mid', $mid);
		$context->setVar('name', $name);
		$context->setVar('title', $title);
		$context->setVar('source', 'module');
		$context->setVar('orphaned', 0);
		if (!$stored || !$contextHandler->insert($context, TRUE)) {
			throw new \RuntimeException('The upload context ' . $name . ' of module ' . $mid . ' could not be created with its permissions.');
		}
	};

	// 4. system contexts: the types each core upload accepted until now, for the groups that held use_extension
	$systemMid = (int) $module->getVar('mid');
	$declared = $module->getInfo('upload_contexts');
	$declared = is_array($declared) ? $declared : array();
	foreach ($declared as $name => $definition) {
		if ($name === Service::DEFAULT_CONTEXT) {
			continue;
		}
		$grants = array();
		foreach ((array) $definition['mimetypes'] as $extension) {
			if (isset($ids[$extension])) {
				$grants[$ids[$extension]] = $legacyGroups;
			}
		}
		$createContext($systemMid, $name, isset($definition['title']) ? $definition['title'] : '', $grants);
	}

	// 5. a default context for every installed module, with the old grants. A module named in an old
	//    module list keeps exactly those entries; a module no list named gets all old grants, because
	//    until now it could upload whatever its code allowed.
	$modules = icms::handler('icms_module')->getObjects(NULL, TRUE);
	foreach ($modules as $mid => $mod) {
		$dirname = $mod->getVar('dirname');
		$title = ($mid == $systemMid && isset($declared[Service::DEFAULT_CONTEXT]['title']))
			? $declared[Service::DEFAULT_CONTEXT]['title']
			: '_CO_ICMS_UPLOADCONTEXT_DEFAULT';
		$restricted = in_array($dirname, $configuredModules, TRUE);
		$grants = array();
		foreach ($legacyGrants as $id => $groups) {
			if ($restricted && !in_array($dirname, isset($legacyModules[$id]) ? $legacyModules[$id] : array(), TRUE)) {
				continue;
			}
			$grants[$id] = $groups;
		}
		$createContext((int) $mid, Service::DEFAULT_CONTEXT, $title, $grants);
	}
	$messages[] = 'Upload contexts created and the old mimetype permissions copied to them.';

	// 6. the old permission and module list are gone
	$gperm_handler->deleteAll(new icms_db_criteria_Item('gperm_name', 'use_extension'));
	if ($mimetypeTable->fieldExists('dirname')) {
		$db->queryF('ALTER TABLE ' . $db->prefix('system_mimetype') . ' DROP `dirname`');
	}

	// 7. contexts that nobody may upload to: report them, the webmaster decides
	$empty = array();
	foreach ($modules as $mid => $mod) {
		foreach ($contextHandler->getByModule($mid) as $name => $context) {
			$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item('gperm_modid', (int) $mid));
			$criteria->add(new icms_db_criteria_Item('gperm_name', Service::permissionName($name)));
			if ($gperm_handler->getCount($criteria) == 0) {
				$empty[] = $mod->getVar('dirname') . '/' . $name;
			}
		}
	}
	if ($empty) {
		$messages[] = '<span style="color:orange;">Upload contexts without any permission (nobody can upload there): '
			. htmlspecialchars(implode(', ', $empty), ENT_QUOTES)
			. '. Set their permissions in System &raquo; Mime types &raquo; Upload permissions.</span>';
	}

	Service::getInstance()->clearCache();
	return $messages;
}
