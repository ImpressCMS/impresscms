<?php
/**
 * Verifies how a theme's composer.json is turned into metadata.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\View\Theme;

use Icms\View\Theme\MetadataReader;
use PHPUnit\Framework\TestCase;

final class MetadataReaderTest extends TestCase
{
    /** @var string */
    private $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/icms-theme-' . bin2hex(random_bytes(6));
        mkdir($this->dir . '/mytheme', 0777, true);
    }

    protected function tearDown(): void
    {
        @unlink($this->dir . '/mytheme/composer.json');
        @rmdir($this->dir . '/mytheme');
        @rmdir($this->dir);
    }

    private function write(string $contents): string
    {
        file_put_contents($this->dir . '/mytheme/composer.json', $contents);
        return $this->dir . '/mytheme';
    }

    public function testReadsAValidFile(): void
    {
        $path = $this->write(json_encode([
            'name' => 'vendor/fancy',
            'type' => 'impresscms-theme',
            'version' => '1.2.0',
            'description' => 'A theme',
            'license' => 'GPL-2.0-or-later',
            'authors' => [['name' => 'Jane'], ['name' => 'John']],
            'extra' => ['impresscms' => ['name' => 'Fancy', 'screenshot' => 'img/shot.png']],
        ]));

        $meta = MetadataReader::read($path);

        self::assertNotNull($meta);
        self::assertTrue($meta->isValid());
        self::assertSame('1.2.0', $meta->getVersion());
        self::assertSame('1.2.0.0', $meta->getNormalizedVersion());
        self::assertSame('vendor/fancy', $meta->getPackageName());
        self::assertSame('Fancy', $meta->getDisplayName());
        self::assertSame('A theme', $meta->getDescription());
        self::assertSame(['Jane', 'John'], $meta->getAuthors());
        self::assertSame(['GPL-2.0-or-later'], $meta->getLicenses());
        self::assertSame('img/shot.png', $meta->getScreenshot());
    }

    public function testReturnsNullWithoutFile(): void
    {
        self::assertNull(MetadataReader::read($this->dir . '/mytheme'));
    }

    public function testReturnsNullForAnotherPackageType(): void
    {
        $path = $this->write('{"type":"library","version":"1.0.0"}');
        self::assertNull(MetadataReader::read($path));
    }

    public function testInvalidJsonIsReportedNotThrown(): void
    {
        $meta = MetadataReader::read($this->write('{not json'));

        self::assertNotNull($meta);
        self::assertFalse($meta->isValid());
        self::assertStringContainsString('not valid JSON', $meta->getError());
        self::assertSame('mytheme', $meta->getDisplayName());
    }

    public function testInvalidVersionIsReported(): void
    {
        $meta = MetadataReader::read($this->write('{"type":"impresscms-theme","version":"banana"}'));

        self::assertNotNull($meta);
        self::assertFalse($meta->isValid());
        self::assertStringContainsString('banana', $meta->getError());
    }

    public function testMissingVersionIsReported(): void
    {
        $meta = MetadataReader::read($this->write('{"type":"impresscms-theme"}'));

        self::assertNotNull($meta);
        self::assertFalse($meta->isValid());
        self::assertStringContainsString('version', $meta->getError());
    }

    public function testDefaultsWithoutImpressCmsBlock(): void
    {
        $meta = MetadataReader::read($this->write('{"type":"impresscms-theme","version":"2.0.0-beta1"}'));

        self::assertNotNull($meta);
        self::assertTrue($meta->isValid());
        self::assertSame('mytheme', $meta->getDisplayName());
        self::assertSame('', $meta->getPackageName());
        self::assertSame('', $meta->getScreenshot());
        self::assertSame([], $meta->getAuthors());
        self::assertSame([], $meta->getLicenses());
    }

    /**
     * @dataProvider unsafeScreenshots
     */
    public function testUnsafeScreenshotPathIsDropped(string $screenshot): void
    {
        $path = $this->write(json_encode([
            'type' => 'impresscms-theme',
            'version' => '1.0.0',
            'extra' => ['impresscms' => ['screenshot' => $screenshot]],
        ]));

        $meta = MetadataReader::read($path);

        self::assertNotNull($meta);
        self::assertSame('', $meta->getScreenshot());
    }

    public static function unsafeScreenshots(): array
    {
        return [
            'parent folder' => ['../../secret.png'],
            'absolute' => ['/etc/passwd'],
            'url' => ['http://example.com/x.png'],
            'windows drive' => ['C:\x.png'],
        ];
    }
}
