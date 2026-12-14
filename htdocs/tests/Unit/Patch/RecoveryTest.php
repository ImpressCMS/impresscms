<?php
/**
 * Tests for the per-run recovery script and its page.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\Patch;

use Icms\Patch\Applier;
use Icms\Patch\Inspector;
use Icms\Patch\Manifest;
use Icms\Patch\Package;
use Icms\Patch\Recovery;
use Icms\Patch\RecoveryPage;
use Icms\Patch\Run;
use Icms\Patch\Staging;
use Icms\Tests\Support\PatchFixture;
use PHPUnit\Framework\TestCase;

final class RecoveryTest extends TestCase
{
    use PatchFixture;

    /** @var Run */
    private $run;

    /** @var string */
    private $token;

    /** @var int */
    private $restored = 0;

    protected function setUp(): void
    {
        $this->createWorkDir();
        $this->writeSite(['index.php' => "<?php echo 'old';\n"]);
        $staging = Staging::forTrustPath($this->workDir . '/trust');
        $this->run = $staging->stage($this->buildPatch(['index.php' => ["<?php echo 'old';\n", "<?php echo 'new';\n"]]), 'test');
        $this->token = Recovery::install($this->run, $this->siteRoot(), 1000);
    }

    protected function tearDown(): void
    {
        $this->removeWorkDir();
    }

    private function scriptName(): string
    {
        return (string) Recovery::fileName($this->run);
    }

    /**
     * @param array<string, string> $post
     * @return array{status: int, html: string, selfDelete: bool}
     */
    private function request(string $method = 'GET', array $post = [], ?string $scriptName = null): array
    {
        $run = Run::load($this->run->dir());
        $page = new RecoveryPage($run, $this->siteRoot(), 'http://example.test', function (): void {
            $this->restored++;
        });

        return $page->handle($scriptName ?? $this->scriptName(), $method, $post);
    }

    private function applyFiles(): void
    {
        $package = Package::open($this->run->zipPath());
        $manifest = Manifest::fromJson((string) $package->read(Manifest::FILE_NAME));
        $applier = new Applier($this->siteRoot());
        $applier->prepare($this->run, $package, $manifest, (new Inspector($this->siteRoot()))->inspect($manifest, $package));
        $applier->swap($this->run);
        $package->close();
        $this->run->set('siteClosedBefore', false);
        $this->run->save();
    }

    public function testInstallWritesScriptAndFreezesLibrary(): void
    {
        $name = $this->scriptName();

        $this->assertMatchesRegularExpression('/^patch-recovery-[0-9a-f]{16}\.php$/', $name);
        $this->assertFileExists($this->siteRoot() . '/' . $name);
        $this->assertStringContainsString($this->run->id(), (string) file_get_contents($this->siteRoot() . '/' . $name));
        $this->assertFileExists($this->run->libDir() . '/autoload.php');
        $this->assertFileExists($this->run->libDir() . '/RecoveryPage.php');
        $this->assertSame(1000 + Recovery::LIFETIME, $this->run->get('expires'));
        $this->assertStringNotContainsString($this->token, (string) file_get_contents($this->run->dir() . '/state.json'));
    }

    public function testTokenCheck(): void
    {
        $this->assertTrue(Recovery::checkToken($this->run, $this->token));
        $this->assertFalse(Recovery::checkToken($this->run, 'wrong'));
        $this->assertFalse(Recovery::checkToken($this->run, ''));
    }

    public function testExpiredScriptDeletesItself(): void
    {
        $this->run->set('expires', time() - 1);
        $this->run->save();

        $result = $this->request();

        $this->assertSame(404, $result['status']);
        $this->assertTrue($result['selfDelete']);
    }

    public function testOtherScriptNameIsRefused(): void
    {
        $result = $this->request('GET', [], 'patch-recovery-0000000000000000.php');

        $this->assertSame(404, $result['status']);
    }

    public function testWrongTokenChangesNothing(): void
    {
        $this->run->set('expires', time() + 60);
        $this->run->save();
        $this->applyFiles();

        $result = $this->request('POST', ['token' => 'wrong', 'action' => 'rollback']);

        $this->assertSame(403, $result['status']);
        $this->assertFalse($result['selfDelete']);
        $this->assertSame("<?php echo 'new';\n", file_get_contents($this->siteRoot() . '/index.php'));
    }

    public function testRollbackAfterFilesApplied(): void
    {
        $this->run->set('expires', time() + 60);
        $this->run->save();
        $this->applyFiles();

        $page = $this->request();
        $this->assertStringContainsString('value="rollback"', $page['html']);
        $this->assertStringContainsString('value="reapply"', $page['html']);

        $result = $this->request('POST', ['token' => $this->token, 'action' => 'rollback']);

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['selfDelete']);
        $this->assertSame(1, $this->restored);
        $this->assertSame("<?php echo 'old';\n", file_get_contents($this->siteRoot() . '/index.php'));
        $this->assertFileDoesNotExist($this->siteRoot() . '/' . $this->scriptName());
        $this->assertSame(Run::ROLLED_BACK, Run::load($this->run->dir())->phase());
    }

    public function testNoFileRollbackOnceSystemUpdateStarted(): void
    {
        $this->run->set('expires', time() + 60);
        $this->run->save();
        $this->applyFiles();
        $this->run->setPhase(Run::DB_UPDATING);

        $page = $this->request();
        $this->assertStringNotContainsString('value="rollback"', $page['html']);
        $this->assertStringContainsString('op=patch', $page['html']);

        $result = $this->request('POST', ['token' => $this->token, 'action' => 'rollback']);
        $this->assertSame(500, $result['status']);
        $this->assertSame("<?php echo 'new';\n", file_get_contents($this->siteRoot() . '/index.php'));
    }

    public function testDiscardBeforeAnyChange(): void
    {
        $this->run->set('expires', time() + 60);
        $this->run->save();

        $result = $this->request('POST', ['token' => $this->token, 'action' => 'discard']);

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['selfDelete']);
        $this->assertSame(Run::DISCARDED, Run::load($this->run->dir())->phase());
    }

    public function testRemoveDeletesScript(): void
    {
        $this->assertTrue(Recovery::remove($this->run, $this->siteRoot()));
        $this->assertFileDoesNotExist($this->siteRoot() . '/' . $this->scriptName());
    }
}
