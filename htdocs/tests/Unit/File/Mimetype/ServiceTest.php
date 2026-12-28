<?php
/**
 * Upload permission rules of the mimetype service.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace File\Mimetype;

use Icms\File\Mimetype\Service;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/InMemoryRepository.php';

final class ServiceTest extends TestCase
{
    private const WEBMASTERS = 1;
    private const REGISTERED = 2;
    private const ANONYMOUS = 3;

    private const NEWS = 5;
    private const FORUM = 6;

    /** @var InMemoryRepository */
    private $repository;

    /** @var Service */
    private $service;

    protected function setUp(): void
    {
        $repository = new InMemoryRepository();
        $repository->addEntry(1, 'pdf', 'application/pdf application/x-pdf', 'documents');
        $repository->addEntry(2, 'zip', 'application/zip application/x-zip', 'archives');
        $repository->addEntry(3, 'png', 'image/png application/x-png', 'images');
        $repository->addEntry(4, 'jpg', 'image/jpeg image/pjpeg', 'images');
        $repository->addEntry(5, 'exe', 'application/x-msdownload', 'other');
        $repository->modules = ['news' => self::NEWS, 'forum' => self::FORUM];

        $repository->addContext(self::NEWS, 'default');
        $repository->addContext(self::NEWS, 'attachments', 'module', false, '_TEST_UNDEFINED_TITLE');
        $repository->addContext(self::NEWS, 'press_kit', 'admin', false, 'Press kit');
        $repository->addContext(self::FORUM, 'default');
        $repository->addContext(self::FORUM, 'attachments');

        $repository->grant(self::NEWS, 'attachments', self::REGISTERED, 1);
        $repository->grant(self::NEWS, 'attachments', self::REGISTERED, 2);
        $repository->grant(self::NEWS, 'default', self::REGISTERED, 3);
        $repository->grant(self::FORUM, 'attachments', self::REGISTERED, 2);

        $this->repository = $repository;
        $this->service = new Service($repository);
    }

    public function testRegistryLookupIsCaseInsensitive(): void
    {
        $entry = $this->service->getEntryForFilename('Report.PDF');

        self::assertNotNull($entry);
        self::assertSame('pdf', $entry['extension']);
        self::assertSame('application/pdf', Service::canonicalType($entry));
        self::assertNull($this->service->getEntryForFilename('archive.rar'));
        self::assertNull($this->service->getEntryForFilename('README'));
    }

    public function testRightsDifferPerModule(): void
    {
        $groups = [self::REGISTERED];

        self::assertTrue($this->service->isAllowed('pdf', 'news', 'attachments', $groups));
        self::assertFalse($this->service->isAllowed('pdf', 'forum', 'attachments', $groups));
        self::assertTrue($this->service->isAllowed('zip', 'forum', 'attachments', $groups));
    }

    public function testWebmastersHaveNoBypass(): void
    {
        self::assertFalse($this->service->isAllowed('pdf', 'news', 'attachments', [self::WEBMASTERS]));
        self::assertTrue($this->service->isAllowed('pdf', 'news', 'attachments', [self::WEBMASTERS, self::REGISTERED]));
    }

    public function testAnonymousWithoutPermissionIsRefused(): void
    {
        self::assertSame([], $this->service->getAllowed('news', 'attachments', [self::ANONYMOUS]));
    }

    public function testUnknownContextFallsBackToDefault(): void
    {
        $groups = [self::REGISTERED];

        self::assertSame('default', $this->service->resolveContext('news', 'gallery'));
        self::assertSame('default', $this->service->resolveContext('news', null));
        self::assertSame('press_kit', $this->service->resolveContext('news', 'press_kit'));
        self::assertSame(['png'], array_keys($this->service->getAllowed('news', 'gallery', $groups)));
        self::assertSame(['png'], array_keys($this->service->getAllowed('news', null, $groups)));
    }

    public function testUnknownModuleAllowsNothing(): void
    {
        self::assertSame([], $this->service->getAllowed('nosuchmodule', 'default', [self::REGISTERED]));
        self::assertSame([], $this->service->getContexts('nosuchmodule'));
    }

    public function testIsAllowedAcceptsExtensionsAndMimeTypes(): void
    {
        $groups = [self::REGISTERED];

        self::assertTrue($this->service->isAllowed('.PDF', 'news', 'attachments', $groups));
        self::assertTrue($this->service->isAllowed('application/x-pdf', 'news', 'attachments', $groups));
        self::assertFalse($this->service->isAllowed('image/png', 'news', 'attachments', $groups));
        self::assertFalse($this->service->isAllowed('rar', 'news', 'attachments', $groups));
    }

    public function testAcceptAttributeListsOnlyAllowedExtensions(): void
    {
        self::assertSame('.pdf,.zip', $this->service->getAcceptAttribute('news', 'attachments', [self::REGISTERED]));
        self::assertSame('', $this->service->getAcceptAttribute('news', 'attachments', [self::ANONYMOUS]));
    }

    public function testCodeListMatchesAnyAcceptedType(): void
    {
        $png = $this->service->getEntryForExtension('png');
        $pdf = $this->service->getEntryForExtension('pdf');

        self::assertTrue(Service::matchesCodeList($png, ['image/gif', 'application/x-png']));
        self::assertFalse(Service::matchesCodeList($png, ['image/gif', 'image/x-png']));
        self::assertTrue(Service::matchesCodeList($png, ['IMAGE/PNG']));
        self::assertFalse(Service::matchesCodeList($pdf, ['image/gif', 'image/jpeg', 'image/png']));
    }

    public function testContextListingIncludesAdminContextsWithTitles(): void
    {
        $contexts = $this->service->getContexts('news');

        self::assertSame(['default', 'attachments', 'press_kit'], array_keys($contexts));
        self::assertSame('admin', $contexts['press_kit']['source']);
        self::assertSame('Press kit', $contexts['press_kit']['title']);
        // an undefined language constant is shown as is, an empty title falls back to the name
        self::assertSame('_TEST_UNDEFINED_TITLE', $contexts['attachments']['title']);
        self::assertSame('default', $contexts['default']['title']);
    }

    public function testContextNameValidation(): void
    {
        self::assertTrue(Service::isValidContextName('press_kit'));
        self::assertTrue(Service::isValidContextName(str_repeat('a', 40)));
        self::assertFalse(Service::isValidContextName(str_repeat('a', 41)));
        self::assertFalse(Service::isValidContextName('Attachments-2024'));
        self::assertFalse(Service::isValidContextName(''));
    }

    public function testPermissionName(): void
    {
        self::assertSame('mime:attachments', Service::permissionName('attachments'));
    }

    public function testSplitTypesRemovesDuplicatesAndWhitespace(): void
    {
        self::assertSame(['a/b', 'c/d'], Service::splitTypes("  a/b\n c/d  a/b "));
        self::assertSame([], Service::splitTypes('   '));
    }

    public function testContentDetection(): void
    {
        if (!class_exists('finfo')) {
            self::markTestSkipped('fileinfo is not available');
        }
        $file = tempnam(sys_get_temp_dir(), 'icms');
        file_put_contents($file, "%PDF-1.4\n%\xe2\xe3\xcf\xd3\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n");
        try {
            $detected = $this->service->detectContentType($file);
            self::assertSame('application/pdf', $detected);
            self::assertTrue(Service::acceptsType($this->service->getEntryForExtension('pdf'), $detected));
            self::assertFalse(Service::acceptsType($this->service->getEntryForExtension('jpg'), $detected));
        } finally {
            unlink($file);
        }
    }

    public function testContentDetectionCanBeDisabled(): void
    {
        $this->service->setContentDetectionAvailable(false);

        self::assertFalse($this->service->isContentDetectionAvailable());
        self::assertNull($this->service->detectContentType(__FILE__));
    }
}
