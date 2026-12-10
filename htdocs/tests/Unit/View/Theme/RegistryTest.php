<?php
/**
 * Verifies theme discovery, status detection and updates of the theme registry.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\View\Theme;

use Icms\Tests\Support\ArrayRecordStore;
use Icms\View\Theme\Registry;
use Icms\View\Theme\Status;
use PHPUnit\Framework\TestCase;

final class RegistryTest extends TestCase
{
    /** @var string */
    private $root;

    /** @var ArrayRecordStore */
    private $store;

    /** @var int */
    private $now = 1000;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/icms-themes-' . bin2hex(random_bytes(6));
        mkdir($this->root, 0777, true);
        $this->store = new ArrayRecordStore();
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
    }

    private function removeTree(string $path): void
    {
        if (is_dir($path)) {
            foreach (scandir($path) as $item) {
                if ($item !== '.' && $item !== '..') {
                    $this->removeTree($path . '/' . $item);
                }
            }
            rmdir($path);
        } elseif (is_file($path)) {
            unlink($path);
        }
    }

    private function theme(string $dir, array $files = ['theme.html' => ''], ?string $version = null, array $extra = []): void
    {
        mkdir($this->root . '/' . $dir, 0777, true);
        foreach ($files as $name => $content) {
            file_put_contents($this->root . '/' . $dir . '/' . $name, $content);
        }
        if ($version !== null) {
            $this->setVersion($dir, $version, $extra);
        }
    }

    private function setVersion(string $dir, string $version, array $extra = []): void
    {
        file_put_contents(
            $this->root . '/' . $dir . '/composer.json',
            json_encode(array_merge(['type' => 'impresscms-theme', 'version' => $version], $extra))
        );
    }

    private function registry(?callable $afterUpdate = null): Registry
    {
        return new Registry($this->store, $this->root, $afterUpdate, function () {
            return $this->now;
        });
    }

    /**
     * @dataProvider templateFiles
     */
    public function testEachTemplateFileMakesAFolderATheme(string $file): void
    {
        $this->theme('one', [$file => '']);

        self::assertSame(['one'], $this->registry()->discover());
    }

    public static function templateFiles(): array
    {
        return [
            ['theme.html'],
            ['theme.html.tpl'],
            ['theme_admin.html'],
            ['theme_admin.html.tpl'],
        ];
    }

    public function testFoldersWithoutTemplateAndPlainFilesAreIgnored(): void
    {
        $this->theme('plain', ['style.css' => '']);
        $this->theme('real', ['theme.html' => '']);
        file_put_contents($this->root . '/index.html', '');

        self::assertSame(['real'], $this->registry()->discover());
    }

    public function testThemesOutsideTheThemesFolderAreNotSeen(): void
    {
        $this->theme('front');
        // a sibling of the themes folder (like modules/system/themes) is not scanned
        mkdir($this->root . '/../icms-sibling-' . basename($this->root), 0777, true);
        $sibling = realpath($this->root . '/../icms-sibling-' . basename($this->root));
        file_put_contents($sibling . '/theme.html', '');

        try {
            self::assertSame(['front'], $this->registry()->discover());
        } finally {
            unlink($sibling . '/theme.html');
            rmdir($sibling);
        }
    }

    public function testNewThemeIsRegisteredAtItsDeclaredVersion(): void
    {
        $this->theme('fancy', ['theme.html' => ''], '1.0.0');

        $entries = $this->registry()->synchronise();

        self::assertSame(Status::UP_TO_DATE, $entries['fancy']->status);
        self::assertSame(['version' => '1.0.0', 'last_update' => 1000], $this->store->records['fancy']);
    }

    public function testThemeWithoutMetadataIsRegisteredWithoutVersion(): void
    {
        $this->theme('legacy');

        $entries = $this->registry()->synchronise();

        self::assertSame(Status::NO_METADATA, $entries['legacy']->status);
        self::assertSame('', $this->store->records['legacy']['version']);
    }

    public function testInvalidMetadataIsReportedAndRecordedWithoutVersion(): void
    {
        $this->theme('broken', ['theme.html' => '', 'composer.json' => '{"type":"impresscms-theme","version":"nope"}']);

        $entries = $this->registry()->synchronise();

        self::assertSame(Status::INVALID_METADATA, $entries['broken']->status);
        self::assertSame('', $this->store->records['broken']['version']);
    }

    public function testNewerFilesMakeAnUpdateAvailable(): void
    {
        $this->theme('fancy', ['theme.html' => ''], '1.0.0');
        $this->registry()->synchronise();
        $this->setVersion('fancy', '1.1.0');

        self::assertSame(Status::UPDATE_AVAILABLE, $this->registry()->synchronise()['fancy']->status);
    }

    public function testOlderFilesAreADowngrade(): void
    {
        $this->theme('fancy', ['theme.html' => ''], '2.0.0');
        $this->registry()->synchronise();
        $this->setVersion('fancy', '1.5.0');

        self::assertSame(Status::DOWNGRADED, $this->registry()->synchronise()['fancy']->status);
    }

    public function testPrereleaseIsLowerThanItsRelease(): void
    {
        $this->theme('fancy', ['theme.html' => ''], '2.0.0');
        $this->registry()->synchronise();
        $this->setVersion('fancy', '2.0.0-beta1');

        self::assertSame(Status::DOWNGRADED, $this->registry()->synchronise()['fancy']->status);
    }

    public function testThemeThatGainsMetadataNeedsAnUpdate(): void
    {
        $this->theme('legacy');
        $this->registry()->synchronise();
        $this->setVersion('legacy', '1.0.0');

        self::assertSame(Status::UPDATE_AVAILABLE, $this->registry()->synchronise()['legacy']->status);
    }

    public function testRemovedFolderIsMissingAndRecordCanBeForgotten(): void
    {
        $this->theme('gone', ['theme.html' => ''], '1.0.0');
        $registry = $this->registry();
        $registry->synchronise();
        $this->removeTree($this->root . '/gone');

        self::assertSame(Status::MISSING, $registry->synchronise()['gone']->status);
        self::assertTrue($registry->forget('gone'));
        self::assertArrayNotHasKey('gone', $this->store->records);
    }

    public function testForgetRefusesAThemeThatStillExists(): void
    {
        $this->theme('here', ['theme.html' => ''], '1.0.0');
        $registry = $this->registry();
        $registry->synchronise();

        self::assertFalse($registry->forget('here'));
        self::assertArrayHasKey('here', $this->store->records);
    }

    public function testUpdateWithoutScriptRecordsTheNewVersion(): void
    {
        $this->theme('fancy', ['theme.html' => ''], '1.0.0');
        $this->registry()->synchronise();
        $this->setVersion('fancy', '1.1.0');
        $this->now = 2000;
        $cleared = [];

        $result = $this->registry(function ($dir) use (&$cleared) {
            $cleared[] = $dir;
        })->update('fancy');

        self::assertTrue($result->isSuccess());
        self::assertSame(['version' => '1.1.0', 'last_update' => 2000], $this->store->records['fancy']);
        self::assertSame(['fancy'], $cleared);
    }

    public function testUpdateScriptReceivesThePreviousVersionAndItsMessagesAreReturned(): void
    {
        $script = '<?php return function (string $previous, array &$messages): bool {'
            . ' $GLOBALS["icms_theme_test_previous"] = $previous; $messages[] = "migrated"; return true; };';
        $this->theme('fancy', ['theme.html' => '', 'theme_update.php' => $script], '1.0.0');
        $this->registry()->synchronise();
        $this->setVersion('fancy', '1.1.0');

        $result = $this->registry()->update('fancy');

        self::assertTrue($result->isSuccess());
        self::assertSame(['migrated'], $result->getMessages());
        self::assertSame('1.0.0', $GLOBALS['icms_theme_test_previous']);
        self::assertSame('1.1.0', $this->store->records['fancy']['version']);
        unset($GLOBALS['icms_theme_test_previous']);
    }

    public function testFailingScriptKeepsTheRecord(): void
    {
        $script = '<?php return function (string $previous, array &$messages): bool { $messages[] = "no"; return false; };';
        $this->theme('fancy', ['theme.html' => '', 'theme_update.php' => $script], '1.0.0');
        $this->registry()->synchronise();
        $this->setVersion('fancy', '1.1.0');
        $cleared = false;

        $result = $this->registry(function () use (&$cleared) {
            $cleared = true;
        })->update('fancy');

        self::assertFalse($result->isSuccess());
        self::assertSame(['no'], $result->getMessages());
        self::assertSame('1.0.0', $this->store->records['fancy']['version']);
        self::assertFalse($cleared);
        self::assertSame(Status::UPDATE_AVAILABLE, $this->registry()->synchronise()['fancy']->status);
    }

    public function testScriptThatThrowsKeepsTheRecord(): void
    {
        $script = '<?php return function (string $previous, array &$messages): bool { throw new \RuntimeException("boom"); };';
        $this->theme('fancy', ['theme.html' => '', 'theme_update.php' => $script], '1.0.0');
        $this->registry()->synchronise();
        $this->setVersion('fancy', '1.1.0');

        $result = $this->registry()->update('fancy');

        self::assertFalse($result->isSuccess());
        self::assertSame(['boom'], $result->getMessages());
        self::assertSame('1.0.0', $this->store->records['fancy']['version']);
    }

    public function testScriptThatDoesNotReturnAFunctionFails(): void
    {
        $this->theme('fancy', ['theme.html' => '', 'theme_update.php' => '<?php return 5;'], '1.0.0');
        $this->registry()->synchronise();
        $this->setVersion('fancy', '1.1.0');

        $result = $this->registry()->update('fancy');

        self::assertFalse($result->isSuccess());
        self::assertSame('1.0.0', $this->store->records['fancy']['version']);
    }

    public function testUpdateIsRefusedWhenNoUpdateIsAvailable(): void
    {
        $this->theme('fancy', ['theme.html' => ''], '1.0.0');
        $registry = $this->registry();
        $registry->synchronise();

        self::assertFalse($registry->update('fancy')->isSuccess());
        self::assertFalse($registry->update('does-not-exist')->isSuccess());
    }

    public function testFailureToRecordTheVersionIsAFailure(): void
    {
        $this->theme('fancy', ['theme.html' => ''], '1.0.0');
        $this->registry()->synchronise();
        $this->setVersion('fancy', '1.1.0');
        $this->store->failSave = true;

        self::assertFalse($this->registry()->update('fancy')->isSuccess());
    }
}
