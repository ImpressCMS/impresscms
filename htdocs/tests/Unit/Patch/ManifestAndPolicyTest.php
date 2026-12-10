<?php
/**
 * Tests for the manifest reader, the path policy and the hasher.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\Patch;

use Icms\Patch\Hasher;
use Icms\Patch\Manifest;
use Icms\Patch\PatchException;
use Icms\Patch\PathPolicy;
use Icms\Patch\Problem;
use PHPUnit\Framework\TestCase;

final class ManifestAndPolicyTest extends TestCase
{
    private function manifestJson(array $overrides = []): string
    {
        return (string) json_encode(array_replace([
            'format' => 1,
            'type' => 'patch',
            'from' => ['version' => 'A', 'build' => 130, 'dbversion' => 51, 'commit' => 'a'],
            'to' => ['version' => 'B', 'build' => 131, 'dbversion' => 52, 'commit' => 'b'],
            'files' => [
                'index.php' => ['sha256' => str_repeat('a', 64), 'from' => str_repeat('b', 64), 'text' => true],
                'new.php' => ['sha256' => str_repeat('c', 64), 'from' => null, 'text' => true],
                'old.gif' => ['sha256' => null, 'from' => str_repeat('d', 64), 'text' => false],
            ],
        ], $overrides));
    }

    public function testReadsValidManifest(): void
    {
        $manifest = Manifest::fromJson($this->manifestJson());

        $this->assertSame('patch', $manifest->type());
        $this->assertSame(130, $manifest->from()['build']);
        $this->assertSame(52, $manifest->to()['dbversion']);
        $this->assertCount(3, $manifest->files());
        $this->assertNull($manifest->file('old.gif')['sha256']);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function invalidManifests(): array
    {
        return [
            'not json' => ['{', Problem::BAD_MANIFEST],
            'unknown format' => [json_encode(['format' => 2]), Problem::UNKNOWN_FORMAT],
            'missing build' => [json_encode(['format' => 1, 'type' => 'patch', 'from' => [], 'to' => ['build' => 1], 'files' => []]), Problem::BAD_MANIFEST],
            'bad hash' => [json_encode(['format' => 1, 'type' => 'patch', 'from' => ['build' => 1], 'to' => ['build' => 1], 'files' => ['a' => ['sha256' => 'x', 'from' => null, 'text' => true]]]), Problem::BAD_MANIFEST],
            'both hashes null' => [json_encode(['format' => 1, 'type' => 'patch', 'from' => ['build' => 1], 'to' => ['build' => 1], 'files' => ['a' => ['sha256' => null, 'from' => null, 'text' => true]]]), Problem::BAD_MANIFEST],
        ];
    }

    /**
     * @dataProvider invalidManifests
     */
    public function testRejectsInvalidManifest(string $json, string $code): void
    {
        try {
            Manifest::fromJson($json);
            $this->fail('No exception thrown');
        } catch (PatchException $e) {
            $this->assertSame($code, $e->problem()->code());
        }
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function paths(): array
    {
        return [
            'plain' => ['modules/system/admin.php', true],
            'root file' => ['index.php', true],
            'traversal' => ['../evil.php', false],
            'inner traversal' => ['a/../../evil.php', false],
            'absolute' => ['/etc/passwd', false],
            'drive letter' => ['C:/evil.php', false],
            'backslash' => ['a\\b.php', false],
            'empty segment' => ['a//b.php', false],
            'dot segment' => ['./a.php', false],
            'control character' => ["a\nb.php", false],
        ];
    }

    /**
     * @dataProvider paths
     */
    public function testPathSafety(string $path, bool $safe): void
    {
        $this->assertSame($safe, PathPolicy::isSafe($path));
    }

    public function testForbiddenPaths(): void
    {
        $this->assertTrue(PathPolicy::isForbidden('mainfile.php'));
        $this->assertTrue(PathPolicy::isForbidden('install/index.php'));
        $this->assertTrue(PathPolicy::isForbidden('composer.lock'));
        $this->assertTrue(PathPolicy::isForbidden('composer.json'));
        $this->assertFalse(PathPolicy::isForbidden('installer.php'));
        $this->assertFalse(PathPolicy::isForbidden('modules/install/x.php'));
    }

    public function testTextHashIgnoresLineEndings(): void
    {
        $this->assertSame(Hasher::hash("a\nb\n", true), Hasher::hash("a\r\nb\r\n", true));
        $this->assertNotSame(Hasher::hash("a\nb\n", false), Hasher::hash("a\r\nb\r\n", false));
        $this->assertTrue(Hasher::isText("<?php echo 1;\n"));
        $this->assertFalse(Hasher::isText("GIF89a\0\0"));
    }
}
