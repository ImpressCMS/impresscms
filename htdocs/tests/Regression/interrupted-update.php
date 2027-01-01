<?php
/**
 * Interrupts the update of the system module and checks that repeating it gives the same result.
 *
 * Puts a DISPOSABLE test installation back to database version 46 (ImpressCMS 2.0.0), updates it
 * once without interruption, and then kills the update in each of its steps and repeats it. All
 * tables of the installation are changed, so never run this against a site that matters.
 *
 *   php interrupted-update.php --env=/path/site.env
 *   php interrupted-update.php --env=/path/site.env --writes=1/10
 *
 * With --writes=N/OF the update is killed after every OF-th write, starting at write N, instead
 * of at the chosen places. This takes long.
 *
 * The system administration has a current module while it updates, the installer has none; the
 * script of the update behaves differently. Use --context=administration or --context=installer
 * to run only one of them.
 *
 * The env file holds ROOT, DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME and DB_PREFIX as KEY=value
 * lines (written by the local install script). On Windows, ROOT has to be a path PHP understands.
 *
 * @copyright	The ImpressCMS Project https://www.impresscms.org/
 * @license		https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit(1);
}

// -- the update itself, in a process of its own --------------------------------------------------------

if (($argv[1] ?? '') === 'worker') {
	[, , $root, $context, $log, $stop, $failAt, $throwAt] = $argv;
	// a page that visitors may see: the administrator is only set below
	$_SERVER = ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/index.php', 'SCRIPT_NAME' => '/index.php', 'PHP_SELF' => '/index.php',
		'HTTP_HOST' => 'localhost', 'SERVER_NAME' => 'localhost', 'REMOTE_ADDR' => '127.0.0.1', 'QUERY_STRING' => '',
		'HTTP_USER_AGENT' => 'ImpressCMS regression suite', 'SCRIPT_FILENAME' => $root . '/index.php'] + $_SERVER;
	chdir($root);
	ob_start();
	$xoopsOption['nocommon'] = true;
	require $root . '/mainfile.php';
	$_SERVER['HTTP_REFERER'] = XOOPS_URL . '/'; // without it the database is read-only
	require XOOPS_ROOT_PATH . '/include/common.php';
	require_once ICMS_ROOT_PATH . '/include/cp_functions.php';
	icms_loadLanguageFile('system', 'admin');
	icms_loadLanguageFile('system', 'modulesadmin', true);
	icms_loadLanguageFile('system', 'blocksadmin', true);
	icms::$user = icms::handler('icms_member')->getUser(1);
	// the system administration has a current module, the installer and the command line have none
	$icmsModule = icms::handler('icms_module')->get(1);
	icms::$module = $context === 'administration' ? $icmsModule : null;
	require_once ICMS_ROOT_PATH . '/modules/system/admin/modulesadmin/modulesadmin.php';
	$icmsAdminTpl = new icms_view_Tpl();

	\Icms\Event::attach('icms_db_IConnection', 'execute', static function ($parameters) use ($log, $stop, $failAt, $throwAt) {
		static $count = 0;
		$sql = preg_replace('/\s+/', ' ', trim($parameters['sql']));
		if (preg_match('/^(SELECT|SHOW|DESC|SET) /i', $sql)) {
			return;
		}
		file_put_contents($log, substr($sql, 0, 2000) . "\n", FILE_APPEND);
		if (++$count === (int) $stop) { // no shutdown functions, no destructors
			function_exists('posix_kill') ? posix_kill(getmypid(), 9) : exec('taskkill /F /PID ' . getmypid() . ' 2>&1');
		}
		if ($failAt !== '' && strpos($sql, $failAt) !== false) {
			throw new Exception('query of the test'); // the database class turns this into a failed query
		}
		if ($throwAt !== '' && strpos($sql, $throwAt) !== false) {
			throw new Error('error of the test');
		}
	});
	$messages = icms_module_update('system');
	ob_end_clean();
	echo strip_tags(str_replace('<br />', "\n", $messages)), "\nFINISHED\n";
	exit;
}

// -- preparation --------------------------------------------------------------------------------------

$args = getopt('', ['env:', 'writes:', 'context:']);
if (empty($args['env']) || !is_file($args['env'])) {
	fwrite(STDERR, "Usage: php interrupted-update.php --env=FILE [--context=administration|installer] [--writes=N/OF]\n");
	exit(2);
}
$env = [];
foreach (file($args['env'], FILE_IGNORE_NEW_LINES) as $line) {
	[$key, $value] = array_pad(explode('=', $line, 2), 2, '');
	$env[$key] = $value;
}
$prefix = $env['DB_PREFIX'] . '_';
$db = new PDO("mysql:host={$env['DB_HOST']};port={$env['DB_PORT']};dbname={$env['DB_NAME']};charset=utf8mb4", $env['DB_USER'], $env['DB_PASS'],
	[PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$writesFile = tempnam(sys_get_temp_dir(), 'icms');
register_shutdown_function('unlink', $writesFile);

$failed = 0;
$check = static function (string $name, bool $passed, string $details = '') use (&$failed): void {
	echo $passed ? 'ok      ' : 'FAILED  ', $name, $passed || $details === '' ? '' : "\n        $details", "\n";
	$failed += $passed ? 0 : 1;
};
$sql = static function (string $queries) use ($db, $prefix): void {
	foreach (explode(';', $queries) as $query) {
		trim($query) === '' || $db->exec(str_replace('#', $prefix, $query));
	}
};
$all = static function (string $query) use ($db, $prefix): array {
	return $db->query(str_replace('#', $prefix, $query))->fetchAll(PDO::FETCH_NUM);
};
$exists = static function (string $table) use ($all, $prefix): bool {
	return $all('SHOW TABLES LIKE ' . "'" . addcslashes($prefix . $table, '_') . "'") !== [];
};
/** Updates the system module. Returns the output and the writes to the database */
$update = static function (string $context, int $stop = 0, string $failAt = '', string $throwAt = '') use ($env, $writesFile): array {
	file_put_contents($writesFile, '');
	$process = proc_open([PHP_BINARY, '-d', 'display_errors=stdout', __FILE__, 'worker', $env['ROOT'], $context, $writesFile, (string) $stop, $failAt, $throwAt],
		[['pipe', 'r'], ['pipe', 'w'], ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w']], $pipes);
	$output = stream_get_contents($pipes[1]);
	proc_close($process);
	return [$output, file($writesFile, FILE_IGNORE_NEW_LINES)];
};
$version = static function () use ($all): int {
	return (int) $all("SELECT dbversion FROM #modules WHERE dirname = 'system'")[0][0];
};

// tables of an earlier run that was stopped: restore them first
$saved = [];
foreach ($all("SHOW TABLES LIKE '" . addcslashes($prefix, '_') . "zz\\_%'") as $row) {
	$saved[] = substr($row[0], strlen($prefix) + 3);
}
foreach ($saved as $table) {
	$sql("DROP TABLE IF EXISTS #$table; RENAME TABLE #zz_$table TO #$table");
}

// A new installation does not have the newest database version yet
for ($i = 0; $i < 3; $i++) {
	[$output] = $update('administration');
}
if (strpos($output, "\nFINISHED\n") === false || $version() < 52) {
	fwrite(STDERR, 'The system module could not be updated, now at version ' . $version() . "\n" . substr($output, -1500) . "\n");
	exit(1);
}

// what 2.0.0 left: no 2.1 tables and preferences, file types with module lists and the use_extension permission
$sql("DELETE o FROM #configoption o INNER JOIN #config c ON c.conf_id = o.conf_id WHERE c.conf_name = 'upload_contentcheck_missing';
	DELETE FROM #config WHERE conf_modid = 0 AND conf_name IN ('upload_contentcheck_missing', 'keepalive_enable');
	DROP TABLE IF EXISTS #autologin_tokens; DROP TABLE IF EXISTS #system_uploadcontext;
	DROP TABLE IF EXISTS #system_mimetype_legacy; DROP TABLE IF EXISTS #system_modulecatalog");
if ($all("SHOW COLUMNS FROM #system_mimetype LIKE 'category'")) {
	$sql("ALTER TABLE #system_mimetype DROP category, ADD dirname VARCHAR(255) NOT NULL DEFAULT ''");
}
$sql("UPDATE #system_mimetype SET dirname = 'system|content' WHERE mimetypeid % 3 = 0;
	DELETE FROM #system_mimetype WHERE mimetypeid % 20 = 0;
	DELETE FROM #group_permission WHERE gperm_name LIKE 'mime:%' OR gperm_name = 'use_extension';
	INSERT INTO #group_permission (gperm_groupid, gperm_itemid, gperm_modid, gperm_name) SELECT 1, mimetypeid, 1, 'use_extension' FROM #system_mimetype WHERE mimetypeid % 2 = 0;
	INSERT INTO #group_permission (gperm_groupid, gperm_itemid, gperm_modid, gperm_name) SELECT 2, mimetypeid, 1, 'use_extension' FROM #system_mimetype WHERE mimetypeid % 5 = 0;
	UPDATE #modules SET dbversion = 46, version = '2.0' WHERE dirname = 'system'");
$tables = [];
foreach ($all("SHOW TABLES LIKE '" . addcslashes($prefix, '_') . "%'") as $row) {
	$table = substr($row[0], strlen($prefix));
	$tables[] = $table;
	$sql("CREATE TABLE #zz_$table LIKE #$table; INSERT INTO #zz_$table SELECT * FROM #$table");
}
$added = ['autologin_tokens', 'system_uploadcontext', 'system_mimetype_legacy', 'system_modulecatalog'];
$reset = static function () use ($sql, $tables, $added): void {
	foreach (array_merge($tables, $added) as $table) {
		$sql("DROP TABLE IF EXISTS #$table");
	}
	foreach ($tables as $table) {
		$sql("CREATE TABLE #$table LIKE #zz_$table; INSERT INTO #$table SELECT * FROM #zz_$table");
	}
};

/** What the update may change, without the ids and times that differ each time */
$content = static function () use ($all, $exists, $prefix, $added): array {
	foreach ($added as $table) {
		if (!$exists($table)) {
			return ["no table $table"];
		}
	}
	$like = addcslashes($prefix, '_');
	$rows = [];
	foreach ([
		"SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE '$like%' AND TABLE_NAME NOT LIKE '{$like}zz\\_%'",
		'SELECT conf_modid, conf_catid, conf_name, conf_title, conf_value, conf_order FROM #config',
		'SELECT c.conf_name, o.confop_name, o.confop_value FROM #configoption o LEFT JOIN #config c ON c.conf_id = o.conf_id',
		"SELECT g.gperm_groupid, g.gperm_modid, g.gperm_name, IF(g.gperm_name LIKE 'mime:%', m.extension, g.gperm_itemid) FROM #group_permission g LEFT JOIN #system_mimetype m ON m.mimetypeid = g.gperm_itemid",
		'SELECT mid, name, title, source, orphaned FROM #system_uploadcontext',
		'SELECT extension, types, name, category FROM #system_mimetype',
		'SELECT * FROM #system_mimetype_legacy',
		'SELECT mid, name, version, dbversion, isactive FROM #modules',
		'SELECT b.bid, b.show_func, b.template, l.module_id, l.page_id FROM #newblocks b LEFT JOIN #block_module_link l ON l.block_id = b.bid',
		"SELECT t.tpl_module, t.tpl_file, t.tpl_type, IF(t.tpl_type = 'block', t.tpl_refid, 0), MD5(s.tpl_source) FROM #tplfile t LEFT JOIN #tplsource s ON s.tpl_id = t.tpl_id",
		'SELECT sat_name, sat_type, sat_code, sat_enabled, sat_interval FROM #system_autotasks',
	] as $number => $query) {
		foreach ($all($query) as $row) {
			$rows[] = $number . ' ' . json_encode($row);
		}
	}
	sort($rows);
	return $rows;
};
/** The differences, with the number of times that a row is missing or too many */
$difference = static function (array $is, array $expected): string {
	$counts = array_count_values($is);
	foreach (array_count_values($expected) as $row => $count) {
		$counts[$row] = ($counts[$row] ?? 0) - $count;
	}
	$counts = array_filter($counts);
	return count($counts) . ' rows differ: ' . json_encode(array_slice($counts, 0, 6), JSON_UNESCAPED_SLASHES);
};

// -- once without interruption, then with interruptions --------------------------------------------------

$contexts = isset($args['context']) ? [$args['context']] : ['administration', 'installer'];
foreach ($contexts as $context) {
	echo "\nUpdate as in the $context\n";
	$reset();
	[$output, $writes] = $update($context);
	$expected = $content();
	$check('the update completes', strpos($output, "\nFINISHED\n") !== false && $version() === 52 && preg_grep('/"keepalive_enable"/', $expected)
		&& preg_grep('/"mime:default"/', $expected) && count(preg_grep('/^2 .*upload_contentcheck_missing/', $expected)) === 2, 'version ' . $version() . ' ' . substr($output, -800));

	// writes are counted from 1, lines from 0: the key of a line is the number of the write before it
	$stops = [];
	$find = static function (string $name, string $pattern, int $which = 0, int $offset = 0) use (&$stops, $writes): void {
		$lines = array_keys(preg_grep($pattern, $writes));
		$stops[$name] = isset($lines[$which]) ? $lines[$which] + $offset : 0;
	};
	if (isset($args['writes'])) {
		[$first, $every] = array_map('intval', explode('/', $args['writes'] . '/1'));
		for ($i = max(1, $first); $i <= count($writes); $i += max(1, $every)) {
			$stops["after write $i of " . count($writes) . ': ' . substr($writes[$i - 1], 0, 80)] = $i;
		}
	} else {
		$find('while templates are replaced', '/^INSERT INTO \S+_tplfile/', 3);
		$find('after the backup table is created', '/^CREATE TABLE \S+_system_mimetype_legacy/', 0, 1);
		$find('while the old file types are saved', '/^INSERT .*_system_mimetype_legacy/', 4);
		$find('after the old module lists are dropped', '/^ALTER TABLE \S+_system_mimetype`? DROP/', 0, 1);
		foreach (range(47, 52) as $number) {
			$find("before version $number is stored", "/^UPDATE \S+_modules`? SET.* dbversion = $number\\b/", $number === 52 ? count(preg_grep("/^UPDATE \S+_modules`? SET.* dbversion = 52\\b/", $writes)) - 1 : 0);
		}
		$find('after the autologin table is created', '/^CREATE TABLE \S+_autologin_tokens/', 0, 1);
		$find('while file types are updated', '/^UPDATE \S+_system_mimetype/', 10);
		$find('while the permissions of the first context are copied', '/^INSERT INTO \S+_group_permission.*mime:/', 3);
		$find('while the permissions of the default context are copied', '/^INSERT INTO \S+_group_permission.*mime:default/', 20);
		$find('after the old permissions are deleted', '/^DELETE FROM \S+_group_permission.*use_extension/', 0, 1);
		$find('between a preference and its options', '/^INSERT INTO \S+_config\b.*upload_contentcheck_missing/', 0, 1);
		$find('after version 52 is stored', '/^UPDATE \S+_modules`? SET.* dbversion = 52\b/', count(preg_grep("/^UPDATE \S+_modules`? SET.* dbversion = 52\\b/", $writes)) - 1, 1);
	}
	foreach ($stops as $name => $stop) {
		if ($stop === 0) {
			$check("killed $name", false, 'this write was not found');
			continue;
		}
		$reset();
		[$output, $done] = $update($context, $stop);
		$killed = strpos($output, "\nFINISHED\n") === false && count($done) === $stop;
		$after = $version();
		[$output] = $update($context);
		$is = $content();
		$check("killed $name and repeated: the same result", $killed && strpos($output, "\nFINISHED\n") !== false && $is === $expected,
			($killed ? "killed at version $after. " : 'not killed. ') . $difference($is, $expected));
	}
}

// -- failures that have to stop the update -----------------------------------------------------------------

if (!isset($args['writes'])) {
	echo "\nFailures\n";
	$repeated = static function () use ($update, $content, $expected, $difference, $check): void {
		$update('administration');
		$is = $content();
		$check('and repeating it gives the same result', $is === $expected, $difference($is, $expected));
	};
	$reset();
	[$output] = $update('administration', 0, '', 'CREATE TABLE `' . $prefix . 'autologin_tokens`');
	$check('an error in step 50 ends the update at version 49 with a report', $version() === 49 && strpos($output, "\nFINISHED\n") !== false,
		'version ' . $version() . ' ' . substr($output, -300));
	$repeated();

	foreach (['CREATE TABLE `' => 'a failure to create the backup table', 'INSERT INTO ' => 'a failure to fill the backup table'] as $query => $name) {
		$reset();
		$update('administration', 0, $query . $prefix . 'system_mimetype_legacy');
		$lists = $all("SHOW COLUMNS FROM #system_mimetype LIKE 'dirname'") ? $all("SELECT COUNT(*) FROM #system_mimetype WHERE dirname <> ''")[0][0] : 0;
		$check("$name stops the update before the old module lists are dropped", $lists > 0 && $version() === 46, "$lists lists, version " . $version());
		$repeated();
	}

	$reset();
	$update('administration', 0, "'mime:avatars'");
	$check('a failure to store a permission stops the update at version 51', $version() === 51, 'version ' . $version());
	$repeated();
}

$reset();
$update('administration');
foreach ($tables as $table) {
	$sql("DROP TABLE #zz_$table");
}
echo $failed === 0 ? "\nAll checks passed\n" : "\n$failed checks failed\n";
exit($failed === 0 ? 0 : 1);
