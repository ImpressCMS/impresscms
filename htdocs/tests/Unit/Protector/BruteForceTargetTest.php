<?php
/**
 * Verifies which login name Protector counts a login attempt for.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\Protector;

use PHPUnit\Framework\TestCase;

final class BruteForceTargetTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once ICMS_ROOT_PATH . '/install/modules/protector/trust_path/modules/protector/class/protector.php';
    }

    public function testFormLoginIsCountedForThePostedName(): void
    {
        self::assertSame('alice', $this->target(true, 'alice', ''));
    }

    public function testFormLoginTakesPrecedenceOverTheCookie(): void
    {
        self::assertSame('alice', $this->target(true, 'alice', 'bob'));
        self::assertSame('alice', $this->target(true, 'alice', 'deleted'));
        self::assertSame('deleted', $this->target(true, 'deleted', ''));
    }

    public function testAutologinIsCountedForTheCookieName(): void
    {
        self::assertSame('bob', $this->target(false, '', 'bob'));
    }

    public function testRemovedCookieIsNotCounted(): void
    {
        self::assertNull($this->target(false, '', 'deleted'));
    }

    private function target(bool $isFormLogin, string $postedName, string $cookieName): ?string
    {
        $class = new \ReflectionClass('Protector');
        $method = $class->getMethod('bruteForceTarget');
        $method->setAccessible(true);

        return $method->invoke($class->newInstanceWithoutConstructor(), $isFormLogin, $postedName, $cookieName);
    }
}
