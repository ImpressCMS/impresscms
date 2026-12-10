<?php
/**
 * The release package carries vendor/ in the web root. The installer and every
 * system module update move it into the trust path with
 * Filesystem::moveVendorToTrust(); on an upgrade the uploaded copy replaces the
 * one already in the trust path.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\Core;

use Icms\Core\Filesystem;
use PHPUnit\Framework\TestCase;

final class VendorMoveTest extends TestCase
{
    private string $base;
    private string $root;
    private string $trust;

    protected function setUp(): void
    {
        $this->base = str_replace('\\', '/', sys_get_temp_dir()) . '/icms-vendor-move-' . bin2hex(random_bytes(4));
        $this->root = $this->base . '/htdocs';
        $this->trust = $this->base . '/trust';
        mkdir($this->root, 0777, true);
        mkdir($this->trust, 0777, true);
        file_put_contents($this->root . '/composer.json', json_encode(['config' => ['vendor-dir' => 'vendor']]));
    }

    protected function tearDown(): void
    {
        $this->remove($this->base);
    }

    public function testFreshInstallMovesVendorIntoTrustPath(): void
    {
        $this->makeVendor($this->root . '/vendor', 'v1', ['lib/a.php']);

        $result = Filesystem::moveVendorToTrust($this->root, $this->trust);

        $this->assertSame('ok', $result['status'], $result['message']);
        $this->assertDirectoryDoesNotExist($this->root . '/vendor');
        $this->assertFileExists($this->trust . '/vendor/lib/a.php');
    }

    public function testUploadedVendorReplacesTheTrustPathCopy(): void
    {
        $this->makeVendor($this->trust . '/vendor', 'v1', ['lib/a.php', 'lib/removed.php']);
        $this->makeVendor($this->root . '/vendor', 'v2', ['lib/a.php', 'lib/added.php']);

        $result = Filesystem::moveVendorToTrust($this->root, $this->trust);

        $this->assertSame('ok', $result['status'], $result['message']);
        $this->assertDirectoryDoesNotExist($this->root . '/vendor');
        $this->assertStringContainsString('v2', (string) file_get_contents($this->trust . '/vendor/autoload.php'));
        $this->assertFileExists($this->trust . '/vendor/lib/added.php');
        $this->assertFileDoesNotExist($this->trust . '/vendor/lib/removed.php');
    }

    public function testIdenticalUploadOnlyRemovesTheWebRootCopy(): void
    {
        $this->makeVendor($this->trust . '/vendor', 'v1', ['lib/a.php']);
        $this->makeVendor($this->root . '/vendor', 'v1', ['lib/a.php']);

        $result = Filesystem::moveVendorToTrust($this->root, $this->trust);

        $this->assertSame('skipped', $result['status'], $result['message']);
        $this->assertDirectoryDoesNotExist($this->root . '/vendor');
        $this->assertFileExists($this->trust . '/vendor/lib/a.php');
    }

    /**
     * @param list<string> $files
     */
    private function makeVendor(string $vendor, string $version, array $files): void
    {
        mkdir($vendor . '/composer', 0777, true);
        file_put_contents($vendor . '/autoload.php', "<?php\n// {$version}\nreturn require __DIR__ . '/composer/autoload_real.php';\n");
        file_put_contents($vendor . '/composer/autoload_real.php', "<?php\n// {$version}\n");
        file_put_contents(
            $vendor . '/composer/autoload_psr4.php',
            "<?php\n\$vendorDir = dirname(__DIR__);\n\$baseDir = dirname(\$vendorDir);\n\nreturn array('Icms\\\\' => array(\$baseDir . '/libraries/Icms'));\n"
        );
        foreach ($files as $file) {
            @mkdir(dirname($vendor . '/' . $file), 0777, true);
            file_put_contents($vendor . '/' . $file, "<?php\n// {$version} {$file}\n");
        }
    }

    private function remove(string $path): void
    {
        if (is_dir($path) && !is_link($path)) {
            foreach (scandir($path) ?: [] as $item) {
                if ($item !== '.' && $item !== '..') {
                    $this->remove($path . '/' . $item);
                }
            }
            rmdir($path);
        } elseif (file_exists($path) || is_link($path)) {
            unlink($path);
        }
    }
}
