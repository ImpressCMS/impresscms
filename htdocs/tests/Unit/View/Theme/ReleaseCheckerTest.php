<?php
/**
 * Verifies the Packagist release lookup with a stubbed HTTP fetcher.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\View\Theme;

use Icms\View\Theme\ReleaseChecker;
use PHPUnit\Framework\TestCase;

final class ReleaseCheckerTest extends TestCase
{
    /** @var string */
    private $cacheDir;

    /** @var int */
    private $now = 100000;

    /** @var string[] */
    private $requested = [];

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/icms-releases-' . bin2hex(random_bytes(6));
        mkdir($this->cacheDir, 0777, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->cacheDir . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->cacheDir);
    }

    private function checker(?string $body): ReleaseChecker
    {
        return new ReleaseChecker(
            $this->cacheDir,
            function (string $url) use ($body) {
                $this->requested[] = $url;
                return $body;
            },
            function () {
                return $this->now;
            }
        );
    }

    private static function response(array $versions): string
    {
        $releases = [];
        foreach ($versions as $version) {
            $releases[] = ['name' => 'vendor/fancy', 'version' => $version];
        }
        return json_encode(['packages' => ['vendor/fancy' => $releases]]);
    }

    public function testReturnsTheHighestStableVersion(): void
    {
        $checker = $this->checker(self::response(['1.2.0', '1.10.0', '1.9.3', '2.0.0-beta1', 'dev-main']));

        self::assertSame('1.10.0', $checker->latestStable('vendor/fancy'));
        self::assertSame(['https://repo.packagist.org/p2/vendor/fancy.json'], $this->requested);
    }

    public function testOnlyUnstableReleasesGiveNull(): void
    {
        self::assertNull($this->checker(self::response(['1.0.0-rc1', 'dev-main']))->latestStable('vendor/fancy'));
    }

    public function testFailureGivesNull(): void
    {
        self::assertNull($this->checker(null)->latestStable('vendor/fancy'));
    }

    public function testGarbageResponseGivesNull(): void
    {
        self::assertNull($this->checker('<html>oops</html>')->latestStable('vendor/fancy'));
    }

    public function testResultIsCachedForADay(): void
    {
        $checker = $this->checker(self::response(['1.0.0']));
        $checker->latestStable('vendor/fancy');

        $this->now += 86399;
        self::assertSame('1.0.0', $checker->latestStable('vendor/fancy'));
        self::assertCount(1, $this->requested);

        $this->now += 2;
        $checker->latestStable('vendor/fancy');
        self::assertCount(2, $this->requested);
    }

    public function testFailureIsCachedToo(): void
    {
        $checker = $this->checker(null);
        $checker->latestStable('vendor/fancy');
        $checker->latestStable('vendor/fancy');

        self::assertCount(1, $this->requested);
    }

    /**
     * @dataProvider invalidNames
     */
    public function testInvalidPackageNamesAreNeverRequested(string $name): void
    {
        self::assertNull($this->checker(self::response(['1.0.0']))->latestStable($name));
        self::assertSame([], $this->requested);
    }

    public static function invalidNames(): array
    {
        return [
            'no vendor' => ['fancy'],
            'traversal' => ['vendor/../x'],
            'query' => ['vendor/fancy?x=1'],
            'uppercase' => ['Vendor/Fancy'],
            'empty' => [''],
        ];
    }
}
