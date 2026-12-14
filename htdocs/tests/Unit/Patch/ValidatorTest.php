<?php
/**
 * Tests for validating a patch package before it touches the site.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\Patch;

use Icms\Patch\Package;
use Icms\Patch\PatchException;
use Icms\Patch\Problem;
use Icms\Patch\Validator;
use Icms\Tests\Support\PatchFixture;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    use PatchFixture;

    protected function setUp(): void
    {
        $this->createWorkDir();
    }

    protected function tearDown(): void
    {
        $this->removeWorkDir();
    }

    /**
     * @return string[]
     */
    private function codes(string $zip, int $installedBuild = 130): array
    {
        $package = Package::open($zip);
        $problems = (new Validator())->validate($package, $installedBuild);
        $package->close();

        return array_map(static function (Problem $problem): string {
            return $problem->code();
        }, $problems);
    }

    public function testValidPatchHasNoProblems(): void
    {
        $zip = $this->buildPatch(['a.php' => ['old', 'new'], 'b.php' => [null, 'added'], 'c.php' => ['gone', null]]);

        $this->assertSame([], $this->codes($zip));
    }

    public function testRejectsFileThatIsNotAZip(): void
    {
        file_put_contents($this->workDir . '/not.zip', 'plain text');

        $this->expectException(PatchException::class);
        Package::open($this->workDir . '/not.zip');
    }

    public function testRejectsFullPackageWithoutManifest(): void
    {
        $zip = $this->buildPatch(['a.php' => [null, 'x']], [], [], false);

        $this->assertSame([Problem::NOT_A_PATCH], $this->codes($zip));
    }

    public function testRejectsOtherManifestType(): void
    {
        $zip = $this->buildPatch(['a.php' => [null, 'x']], ['type' => 'full']);

        $this->assertSame([Problem::NOT_A_PATCH], $this->codes($zip));
    }

    public function testRejectsZipSlip(): void
    {
        $zip = $this->buildPatch(['a.php' => ['old', 'new']], [], ['../../evil.php' => '<?php']);

        $this->assertContains(Problem::UNSAFE_PATH, $this->codes($zip));
    }

    public function testRejectsSymlinkEntry(): void
    {
        $zipPath = $this->buildPatch(['a.php' => ['old', 'new']]);
        $zip = new \ZipArchive();
        $zip->open($zipPath);
        $zip->addFromString('link.php', '/etc/passwd');
        $zip->setExternalAttributesName('link.php', \ZipArchive::OPSYS_UNIX, 0120777 << 16);
        $zip->close();

        $this->assertContains(Problem::SYMLINK, $this->codes($zipPath));
    }

    public function testRejectsForbiddenPaths(): void
    {
        $zip = $this->buildPatch(['mainfile.php' => ['old', 'new'], 'install/index.php' => [null, 'x']]);

        $codes = $this->codes($zip);
        $this->assertContains(Problem::FORBIDDEN_PATH, $codes);
        $this->assertNotContains(Problem::MISSING_FILE, $codes);
    }

    public function testRejectsCorruptFile(): void
    {
        $zip = $this->buildPatch(['a.php' => ['old', 'new']], [], []);
        $archive = new \ZipArchive();
        $archive->open($zip);
        $archive->addFromString('a.php', 'tampered');
        $archive->close();

        $this->assertSame([Problem::CORRUPT_FILE], $this->codes($zip));
    }

    public function testRejectsUnlistedAndMissingFiles(): void
    {
        $zip = $this->buildPatch(['a.php' => ['old', 'new']], [], ['extra.php' => 'x']);
        $archive = new \ZipArchive();
        $archive->open($zip);
        $archive->deleteName('a.php');
        $archive->close();

        $codes = $this->codes($zip);
        $this->assertContains(Problem::UNLISTED_FILE, $codes);
        $this->assertContains(Problem::MISSING_FILE, $codes);
    }

    public function testRejectsPatchForAnotherBuild(): void
    {
        $zip = $this->buildPatch(['a.php' => ['old', 'new']]);

        $this->assertSame([Problem::WRONG_VERSION], $this->codes($zip, 129));
    }

    public function testRejectsDowngrade(): void
    {
        $zip = $this->buildPatch(['a.php' => ['old', 'new']]);

        $this->assertSame([Problem::DOWNGRADE], $this->codes($zip, 132));
    }
}
