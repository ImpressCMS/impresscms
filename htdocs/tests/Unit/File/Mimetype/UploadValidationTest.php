<?php
/**
 * Validation order and outcomes of the media upload handler.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace File\Mimetype;

use Icms\File\MediaUploadHandler;
use Icms\File\Mimetype\Service;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/InMemoryRepository.php';

final class UploadValidationTest extends TestCase
{
    private const ANONYMOUS = 3;
    private const NEWS = 5;

    private const PDF = "%PDF-1.4\n%\xe2\xe3\xcf\xd3\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";

    /** @var InMemoryRepository */
    private $repository;

    /** @var Service */
    private $service;

    /** @var string[] */
    private $files = [];

    public static function setUpBeforeClass(): void
    {
        foreach ([
            '_ER_UP_UNKNOWNFILETYPEREJECTED' => 'unknown',
            '_ER_UP_CONTENTMISMATCH' => 'mismatch %s %s',
            '_ER_UP_CONTENTCHECKUNAVAILABLE' => 'unavailable',
            '_ER_UP_DENIEDTYPE' => 'denied %s',
            '_ER_UP_NOTPERMITTED' => 'notpermitted %s',
            '_ER_UP_NOTSUPPORTED' => 'notsupported %s',
        ] as $name => $value) {
            if (!defined($name)) {
                define($name, $value);
            }
        }
    }

    protected function setUp(): void
    {
        $repository = new InMemoryRepository();
        $repository->addEntry(1, 'pdf', 'application/pdf', 'documents');
        $repository->addEntry(2, 'jpg', 'image/jpeg image/pjpeg', 'images');
        $repository->addEntry(3, 'php', 'text/x-php application/x-httpd-php', 'other');
        $repository->addEntry(4, 'txt', 'text/plain', 'text');
        $repository->modules = ['news' => self::NEWS];
        $repository->addContext(self::NEWS, 'default');
        $repository->addContext(self::NEWS, 'attachments');
        foreach ([1, 2, 3, 4] as $id) {
            $repository->grant(self::NEWS, 'attachments', self::ANONYMOUS, $id);
        }
        $this->repository = $repository;
        $this->service = new Service($repository);
        unset($GLOBALS['icmsConfig']);
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        unset($GLOBALS['icmsConfig']);
    }

    private function uploader(string $name, string $content, array $codeList = [], string $context = 'attachments'): MediaUploadHandler
    {
        $file = tempnam(sys_get_temp_dir(), 'icms');
        file_put_contents($file, $content);
        $this->files[] = $file;

        $uploader = new MediaUploadHandler(sys_get_temp_dir(), $codeList);
        $uploader->setMimetypeService($this->service);
        $uploader->setUploadContext('news', $context);
        foreach (['mediaName' => $name, 'mediaTmpName' => $file, 'mediaType' => 'application/octet-stream'] as $property => $value) {
            $reflection = new \ReflectionProperty(MediaUploadHandler::class, $property);
            $reflection->setAccessible(true);
            $reflection->setValue($uploader, $value);
        }
        return $uploader;
    }

    private static function errors(MediaUploadHandler $uploader): array
    {
        return $uploader->getErrors(false);
    }

    private function requireFileinfo(): void
    {
        if (!class_exists('finfo')) {
            self::markTestSkipped('fileinfo is not available');
        }
    }

    public function testPermittedFileWithMatchingContentIsAccepted(): void
    {
        $this->requireFileinfo();
        $uploader = $this->uploader('report.pdf', self::PDF);

        self::assertTrue($uploader->checkMimeType());
        self::assertSame([], self::errors($uploader));
    }

    public function testUnknownExtensionIsRefused(): void
    {
        $uploader = $this->uploader('archive.rar', 'Rar!');

        self::assertFalse($uploader->checkMimeType());
        self::assertSame(['unknown'], self::errors($uploader));
    }

    public function testRenamedFileIsRefusedOnContent(): void
    {
        $this->requireFileinfo();
        $uploader = $this->uploader('photo.jpg', self::PDF);

        self::assertFalse($uploader->checkMimeType());
        self::assertSame(['mismatch .jpg application/pdf'], self::errors($uploader));
    }

    public function testDeniedTypeIsRefusedDespitePermission(): void
    {
        $this->service->setContentDetectionAvailable(false);
        $uploader = $this->uploader('shell.php', '<?php echo 1;');

        self::assertFalse($uploader->checkMimeType());
        self::assertSame(['denied .php'], self::errors($uploader));
    }

    public function testTypeWithoutPermissionIsRefused(): void
    {
        $this->requireFileinfo();
        $uploader = $this->uploader('report.pdf', self::PDF, [], 'default');

        self::assertFalse($uploader->checkMimeType());
        self::assertSame(['notpermitted .pdf'], self::errors($uploader));
    }

    public function testPermittedTypeOutsideTheCodeListIsRefused(): void
    {
        $this->requireFileinfo();
        $uploader = $this->uploader('report.pdf', self::PDF, ['image/gif', 'image/jpeg', 'image/png']);

        self::assertFalse($uploader->checkMimeType());
        self::assertSame(['notsupported .pdf'], self::errors($uploader));
    }

    public function testCodeListMatchesAnyAcceptedType(): void
    {
        $this->service->setContentDetectionAvailable(false);
        $uploader = $this->uploader('photo.jpg', 'not inspected', ['image/pjpeg']);

        self::assertTrue($uploader->checkMimeType());
    }

    public function testFallbackWithoutContentDetection(): void
    {
        $this->service->setContentDetectionAvailable(false);
        $GLOBALS['icmsConfig'] = ['upload_contentcheck_missing' => 'fallback'];
        $uploader = $this->uploader('report.pdf', 'not a pdf at all');

        self::assertTrue($uploader->checkMimeType());
    }

    public function testRejectWithoutContentDetection(): void
    {
        $this->service->setContentDetectionAvailable(false);
        $GLOBALS['icmsConfig'] = ['upload_contentcheck_missing' => 'reject'];
        $uploader = $this->uploader('report.pdf', self::PDF);

        self::assertFalse($uploader->checkMimeType());
        self::assertSame(['unavailable'], self::errors($uploader));
    }

    public function testUnknownContextUsesDefault(): void
    {
        $this->service->setContentDetectionAvailable(false);
        $this->repository->grant(self::NEWS, 'default', self::ANONYMOUS, 4);
        $uploader = $this->uploader('notes.txt', 'hello', [], 'gallery');

        self::assertTrue($uploader->checkMimeType());
    }
}
