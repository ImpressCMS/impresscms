<?php
/**
 * Verifies that Protector only stores request values every database accepts.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\Protector;

use PHPUnit\Framework\TestCase;

final class AsciiValueTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once ICMS_ROOT_PATH . '/install/modules/protector/trust_path/modules/protector/class/protector.php';
    }

    public function testAsciiIsUnchanged(): void
    {
        self::assertSame("/user.php?a=%C3%A9&b='x'", $this->ascii("/user.php?a=%C3%A9&b='x'"));
    }

    public function testOtherBytesArePercentEncoded(): void
    {
        self::assertSame('bob%FF', $this->ascii("bob\xFF"));
        self::assertSame('%C3%A9%F0%9F%98%80', $this->ascii("\xC3\xA9\xF0\x9F\x98\x80"));
    }

    public function testResultNeverExceedsTheMaximumLength(): void
    {
        self::assertSame(str_repeat('a', 254) . '%', $this->ascii(str_repeat('a', 254) . "\xC3\xA9"));
        self::assertSame(255, strlen($this->ascii(str_repeat("\xFF", 1000))));
        self::assertSame(255, strlen($this->ascii(str_repeat('a', 1000))));
    }

    private function ascii(string $value): string
    {
        $class = new \ReflectionClass('Protector');
        $method = $class->getMethod('asciiValue');
        $method->setAccessible(true);

        return $method->invoke($class->newInstanceWithoutConstructor(), $value, 255);
    }
}
