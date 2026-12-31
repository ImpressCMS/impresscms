<?php
/**
 * icms_loadLanguageFile() completes a translation with the English constants it
 * lacks. Constants and functions can not be removed from a process, so every
 * scenario runs in a PHP process of its own.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\Core;

use PHPUnit\Framework\TestCase;

final class LanguageFallbackTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = str_replace('\\', '/', sys_get_temp_dir()) . '/icms-language-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        $this->remove($this->root);
    }

    public function testEnglishFillsTheMissingConstantsWithoutWarnings(): void
    {
        $this->write('language/english/a.php', "define('_T_BOTH', 'en'); define('_T_ONLY_EN', 'en');");
        $this->write('language/nederlands/a.php', "define('_T_BOTH', 'nl');");

        $result = $this->load("icms_loadLanguageFile('core', 'a'); \$out = [_T_BOTH, _T_ONLY_EN];");

        $this->assertSame(['nl', 'en'], $result['out']);
        $this->assertSame([], $result['errors']);
    }

    public function testEnglishIsUsedWhenTheTranslatedFileIsMissing(): void
    {
        $this->write('modules/demo/language/english/admin/a.php', "define('_T_ONLY_EN', 'en');");

        $result = $this->load("icms_loadLanguageFile('demo', 'a', true); \$out = _T_ONLY_EN;");

        $this->assertSame('en', $result['out']);
        $this->assertSame([], $result['errors']);
    }

    public function testMissingFilesAreIgnored(): void
    {
        $result = $this->load("icms_loadLanguageFile('demo', 'nothing'); \$out = 'alive';");

        $this->assertSame('alive', $result['out']);
        $this->assertSame([], $result['errors']);
    }

    public function testFileThatDeclaresAClassIsNotLoadedTwice(): void
    {
        $this->write('language/english/mailer.php', "class T_Mailer { const LANG = 'en'; }");
        $this->write('language/nederlands/mailer.php', "class T_Mailer { const LANG = 'nl'; }");

        $result = $this->load("icms_loadLanguageFile('core', 'mailer'); \$out = T_Mailer::LANG;");

        $this->assertSame('nl', $result['out']);
        $this->assertSame([], $result['errors']);
    }

    public function testOtherErrorsStillReachTheErrorHandler(): void
    {
        $this->write('language/english/a.php', "define('_T_BOTH', 'en'); trigger_error('from english', E_USER_WARNING);");
        $this->write('language/nederlands/a.php', "define('_T_BOTH', 'nl'); define('_T_BOTH', 'twice');");

        $result = $this->load("icms_loadLanguageFile('core', 'a'); trigger_error('after', E_USER_NOTICE); \$out = _T_BOTH;");

        $this->assertSame('nl', $result['out']);
        $this->assertCount(3, $result['errors']);
        $this->assertStringContainsString('_T_BOTH already defined', $result['errors'][0]);
        $this->assertSame(['from english', 'after'], array_slice($result['errors'], 1));
    }

    public function testVariablesInALanguageFileDoNotDisturbTheFallback(): void
    {
        $this->write('language/english/a.php', "define('_T_ONLY_EN', 'en');");
        $this->write('language/nederlands/a.php', '$filename = $fallback = $translated = null;');

        $result = $this->load("icms_loadLanguageFile('core', 'a'); \$out = _T_ONLY_EN;");

        $this->assertSame('en', $result['out']);
    }

    /**
     * The files of the installer are covered separately.
     */
    public function testCoreLanguageFilesAreValidUtf8(): void
    {
        $invalid = [];
        foreach (['/language', '/modules/system/language'] as $directory) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator(ICMS_ROOT_PATH . $directory, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($files as $file) {
                if (in_array($file->getExtension(), ['php', 'tpl', 'js', 'html', 'txt'], true)
                    && !mb_check_encoding((string) file_get_contents($file->getPathname()), 'UTF-8')
                ) {
                    $invalid[] = $file->getPathname();
                }
            }
        }

        $this->assertSame([], $invalid);
    }

    /**
     * @return array{out: mixed, errors: string[]}
     */
    private function load(string $code): array
    {
        $this->write('run.php', "define('ICMS_ROOT_PATH', __DIR__);"
            . "\$icmsConfig = ['language' => 'nederlands']; \$errors = []; \$out = null;"
            . 'set_error_handler(function ($no, $message) use (&$errors) { $errors[] = $message; return true; });'
            . 'require ' . var_export(ICMS_ROOT_PATH . '/include/functions.php', true) . ';'
            . $code
            . "echo '@@', json_encode(['out' => \$out, 'errors' => \$errors]);");

        $output = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($this->root . '/run.php') . ' 2>&1');
        $position = strrpos($output, '@@');
        $this->assertNotFalse($position, $output);

        return json_decode(substr($output, $position + 2), true);
    }

    private function write(string $path, string $code): void
    {
        $path = $this->root . '/' . $path;
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        file_put_contents($path, "<?php\n" . $code . "\n");
    }

    private function remove(string $path): void
    {
        if (is_dir($path)) {
            foreach (array_diff((array) scandir($path), ['.', '..']) as $entry) {
                $this->remove($path . '/' . $entry);
            }
            rmdir($path);
        } elseif (is_file($path)) {
            unlink($path);
        }
    }
}
