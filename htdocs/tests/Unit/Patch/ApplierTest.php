<?php
/**
 * Tests for inspecting the site and applying, re-applying and rolling back a patch.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\Patch;

use Icms\Patch\Applier;
use Icms\Patch\Inspector;
use Icms\Patch\Manifest;
use Icms\Patch\Package;
use Icms\Patch\PatchException;
use Icms\Patch\Problem;
use Icms\Patch\Run;
use Icms\Patch\Staging;
use Icms\Tests\Support\PatchFixture;
use PHPUnit\Framework\TestCase;

final class ApplierTest extends TestCase
{
    use PatchFixture;

    /** @var array<string, array{0: ?string, 1: ?string}> */
    private const CHANGES = [
        'index.php' => ["<?php echo 'old';\n", "<?php echo 'new';\n"],
        'modules/news/new.php' => [null, "<?php // added\n"],
        'images/old.gif' => ["GIF89a\0old", null],
        'lib/gone/only.php' => ["<?php // only file in dir\n", null],
    ];

    protected function setUp(): void
    {
        $this->createWorkDir();
        $this->writeSite([
            'index.php' => "<?php echo 'old';\n",
            'images/old.gif' => "GIF89a\0old",
            'lib/gone/only.php' => "<?php // only file in dir\n",
            'untouched.php' => "<?php // not in patch\n",
        ]);
    }

    protected function tearDown(): void
    {
        $this->removeWorkDir();
    }

    /**
     * @return array{0: Run, 1: Package, 2: Manifest}
     */
    private function stage(array $changes = self::CHANGES): array
    {
        $staging = Staging::forTrustPath($this->workDir . '/trust');
        $run = $staging->stage($this->buildPatch($changes), 'test');
        $package = Package::open($run->zipPath());
        $manifest = Manifest::fromJson((string) $package->read(Manifest::FILE_NAME));

        return [$run, $package, $manifest];
    }

    private function inspector(): Inspector
    {
        return new Inspector($this->siteRoot(), $this->workDir . '/trust');
    }

    private function site(string $path): ?string
    {
        $file = $this->siteRoot() . '/' . $path;

        return is_file($file) ? (string) file_get_contents($file) : null;
    }

    public function testPlanClassifiesFiles(): void
    {
        [, $package, $manifest] = $this->stage();
        $plan = $this->inspector()->inspect($manifest, $package);

        $this->assertSame(['modules/news/new.php'], $plan->add);
        $this->assertSame(['index.php'], $plan->modify);
        $this->assertSame(['images/old.gif', 'lib/gone/only.php'], $plan->delete);
        $this->assertTrue($plan->isApplicable());
    }

    public function testLocallyModifiedFilesBlock(): void
    {
        $this->writeSite(['index.php' => "<?php echo 'customized';\n", 'images/old.gif' => 'changed']);
        [$run, $package, $manifest] = $this->stage();
        $plan = $this->inspector()->inspect($manifest, $package);

        $this->assertSame(['index.php', 'images/old.gif'], $plan->modified);
        $this->assertFalse($plan->isApplicable());

        try {
            (new Applier($this->siteRoot()))->prepare($run, $package, $manifest, $plan);
            $this->fail('No exception thrown');
        } catch (PatchException $e) {
            $this->assertSame(Problem::LOCALLY_MODIFIED, $e->problem()->code());
        }
        $this->assertSame("<?php echo 'customized';\n", $this->site('index.php'));
        $this->assertSame(Run::STAGED, $run->phase());
    }

    public function testMissingFileThatThePatchModifiesBlocks(): void
    {
        unlink($this->siteRoot() . '/index.php');
        [, $package, $manifest] = $this->stage();

        $this->assertSame(['index.php'], $this->inspector()->inspect($manifest, $package)->modified);
    }

    public function testCrlfLineEndingsMatchSource(): void
    {
        $this->writeSite(['index.php' => "<?php echo 'old';\r\n"]);
        [, $package, $manifest] = $this->stage();

        $this->assertSame(['index.php'], $this->inspector()->inspect($manifest, $package)->modify);
    }

    public function testPrepareChangesNoSiteFile(): void
    {
        [$run, $package, $manifest] = $this->stage();
        $applier = new Applier($this->siteRoot());
        $applier->prepare($run, $package, $manifest, $this->inspector()->inspect($manifest, $package));

        $this->assertSame(Run::PREPARED, $run->phase());
        $this->assertSame("<?php echo 'old';\n", $this->site('index.php'));
        $this->assertNull($this->site('modules/news/new.php'));
        $this->assertSame("<?php echo 'old';\n", file_get_contents($run->backupDir() . '/index.php'));
        $this->assertSame("GIF89a\0old", file_get_contents($run->backupDir() . '/images/old.gif'));
        foreach ($run->get('pending') as $temporary) {
            $this->assertStringEndsWith('.tmp', $temporary);
            $this->assertStringNotContainsString('.php', basename($temporary));
            $this->assertFileExists($this->siteRoot() . '/' . $temporary);
        }
    }

    public function testApply(): void
    {
        [$run, $package, $manifest] = $this->stage();
        $applier = new Applier($this->siteRoot());
        $applier->prepare($run, $package, $manifest, $this->inspector()->inspect($manifest, $package));
        $applier->swap($run);

        $this->assertSame(Run::FILES_APPLIED, $run->phase());
        $this->assertSame("<?php echo 'new';\n", $this->site('index.php'));
        $this->assertSame("<?php // added\n", $this->site('modules/news/new.php'));
        $this->assertNull($this->site('images/old.gif'));
        $this->assertDirectoryDoesNotExist($this->siteRoot() . '/lib');
        $this->assertSame("<?php // not in patch\n", $this->site('untouched.php'));
        $this->assertSame([], glob($this->siteRoot() . '/{,*/,*/*/}.icms-patch-*', GLOB_BRACE));

        $plan = $this->inspector()->inspect($manifest, $package);
        $this->assertCount(4, $plan->skip, 'Everything is already applied');
    }

    public function testReapplyAfterPartialSwap(): void
    {
        [$run, $package, $manifest] = $this->stage();
        $applier = new Applier($this->siteRoot());
        $applier->prepare($run, $package, $manifest, $this->inspector()->inspect($manifest, $package));

        // Simulate a process that died after renaming only index.php.
        $pending = $run->get('pending');
        rename($this->siteRoot() . '/' . $pending['index.php'], $this->siteRoot() . '/index.php');
        $run->setPhase(Run::SWAPPING);

        $plan = $applier->reapply($run, $package, $manifest, $this->inspector());

        $this->assertContains('index.php', $plan->skip);
        $this->assertSame(Run::FILES_APPLIED, $run->phase());
        $this->assertSame("<?php echo 'new';\n", $this->site('index.php'));
        $this->assertSame("<?php // added\n", $this->site('modules/news/new.php'));
        $this->assertNull($this->site('images/old.gif'));
        $this->assertSame("<?php echo 'old';\n", file_get_contents($run->backupDir() . '/index.php'), 'The first backup is kept');
    }

    public function testRollbackRestoresTheSite(): void
    {
        [$run, $package, $manifest] = $this->stage();
        $applier = new Applier($this->siteRoot());
        $applier->prepare($run, $package, $manifest, $this->inspector()->inspect($manifest, $package));
        $applier->swap($run);

        $applier->rollback($run);

        $this->assertSame(Run::ROLLED_BACK, $run->phase());
        $this->assertSame("<?php echo 'old';\n", $this->site('index.php'));
        $this->assertSame("GIF89a\0old", $this->site('images/old.gif'));
        $this->assertSame("<?php // only file in dir\n", $this->site('lib/gone/only.php'));
        $this->assertNull($this->site('modules/news/new.php'));
        $this->assertDirectoryDoesNotExist($this->siteRoot() . '/modules');
    }

    public function testRollbackAfterPrepareRemovesTemporaryFiles(): void
    {
        [$run, $package, $manifest] = $this->stage();
        $applier = new Applier($this->siteRoot());
        $applier->prepare($run, $package, $manifest, $this->inspector()->inspect($manifest, $package));

        $applier->rollback($run);

        $this->assertSame("<?php echo 'old';\n", $this->site('index.php'));
        $this->assertSame([], glob($this->siteRoot() . '/{,*/,*/*/}.icms-patch-*', GLOB_BRACE));
        $this->assertDirectoryDoesNotExist($this->siteRoot() . '/modules');
    }

    public function testDiscardRemovesTemporaryFiles(): void
    {
        [$run, $package, $manifest] = $this->stage();
        $applier = new Applier($this->siteRoot());
        $applier->prepare($run, $package, $manifest, $this->inspector()->inspect($manifest, $package));

        $applier->discard($run);

        $this->assertSame(Run::DISCARDED, $run->phase());
        $this->assertSame([], glob($this->siteRoot() . '/{,*/,*/*/}.icms-patch-*', GLOB_BRACE));
        $this->assertDirectoryDoesNotExist($this->siteRoot() . '/modules');
    }

    public function testOnlyOneActiveRun(): void
    {
        $this->stage();

        try {
            $this->stage();
            $this->fail('No exception thrown');
        } catch (PatchException $e) {
            $this->assertSame(Problem::RUN_ACTIVE, $e->problem()->code());
        }
    }

    public function testWrongPhaseIsRefused(): void
    {
        [$run] = $this->stage();

        $this->expectException(PatchException::class);
        (new Applier($this->siteRoot()))->swap($run);
    }
}
