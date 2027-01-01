<?php

declare(strict_types=1);

namespace Icms\Tests\Unit\Db;

use Icms\Db\Legacy\Updater\Handler;
use PHPUnit\Framework\TestCase;

/**
 * Which database version moduleUpgrade() stores.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class UpdaterHandlerTest extends TestCase
{
    /**
     * @dataProvider versions
     */
    public function testStoresTheVersionUnlessTheStepsOfTheSystemModuleDo(string $dirname, int $from, array $stored): void
    {
        foreach (['_DATABASEUPDATER_CURRENTVER', '_DATABASEUPDATER_LATESTVER', '_DATABASEUPDATER_UPDATE_UPDATING_DATABASE'] as $text) {
            defined($text) || define($text, '%s');
        }
        define(strtoupper($dirname) . '_DB_VERSION', 52);
        ini_set('error_log', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null'); // events

        $module = new class($dirname, $from) {
            public $modinfo = ['object_items' => []];
            private $dirname;
            private $version;

            public function __construct(string $dirname, int $version)
            {
                $this->dirname = $dirname;
                $this->version = $version;
            }

            public function getVar(string $name)
            {
                return $name === 'dirname' ? $this->dirname : $this->version;
            }

            public function getDbversion(): int
            {
                return $this->version;
            }
        };
        $updater = new class extends Handler {
            public $stored = [];

            public function __construct()
            {
                // no database
            }

            public function updateModuleDBVersion($newDBVersion, $dirname)
            {
                $this->stored[] = [$dirname, $newDBVersion];
                return true;
            }
        };

        self::assertTrue($updater->moduleUpgrade($module, true));
        self::assertSame($stored, $updater->stored);
    }

    public function versions(): array
    {
        return [
            'update of the system module' => ['system', 46, []],
            'new system module' => ['system', 0, [['system', 52]]],
            'update of another module' => ['news', 3, [['news', 52]]],
            'new other module' => ['news', 0, [['news', 52]]],
        ];
    }
}
