<?php
/**
 * Verifies that the Protector boot files check for a database class that exists.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\Protector;

use PHPUnit\Framework\TestCase;

final class BootClassNameTest extends TestCase
{
    /**
     * @dataProvider bootFiles
     */
    public function testReferencedDatabaseClassExists(string $file): void
    {
        $source = (string) file_get_contents(ICMS_ROOT_PATH . '/install/modules/protector/trust_path/modules/protector/include/' . $file);

        self::assertSame(1, preg_match("/'(Icms\\\\Db\\\\[^']+)'/", $source, $matches));
        self::assertTrue(class_exists($matches[1]), $matches[1]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function bootFiles(): array
    {
        return [
            'precheck' => ['precheck.inc.php'],
            'postcheck' => ['postcheck.inc.php'],
        ];
    }
}
