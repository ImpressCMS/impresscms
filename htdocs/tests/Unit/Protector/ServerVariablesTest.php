<?php
/**
 * Verifies how Protector reads the client address and other server variables.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\Protector;

use PHPUnit\Framework\TestCase;

final class ServerVariablesTest extends TestCase
{
    /** @var array<string, mixed> */
    private $server;

    public static function setUpBeforeClass(): void
    {
        require_once ICMS_ROOT_PATH . '/install/modules/protector/trust_path/modules/protector/class/protector.php';
    }

    protected function setUp(): void
    {
        $this->server = $_SERVER;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
    }

    public function testClientAddressIsReadFromTheServerVariables(): void
    {
        $_SERVER['REMOTE_ADDR'] = '192.0.2.10';
        self::assertSame('192.0.2.10', $this->call('remoteAddress'));

        $_SERVER['REMOTE_ADDR'] = '2001:db8::1';
        self::assertSame('2001:db8::1', $this->call('remoteAddress'));
    }

    public function testMissingOrInvalidClientAddressIsEmpty(): void
    {
        unset($_SERVER['REMOTE_ADDR']);
        self::assertSame('', $this->call('remoteAddress'));

        $_SERVER['REMOTE_ADDR'] = 'unknown';
        self::assertSame('', $this->call('remoteAddress'));
    }

    public function testServerValueIsCappedToTheColumnLength(): void
    {
        $_SERVER['REQUEST_URI'] = '/' . str_repeat('a', 300);
        self::assertSame(255, strlen($this->call('serverValue', 'REQUEST_URI')));

        unset($_SERVER['REQUEST_URI']);
        self::assertSame('', $this->call('serverValue', 'REQUEST_URI'));
    }

    private function call(string $name, string ...$arguments): string
    {
        $class = new \ReflectionClass('Protector');
        $method = $class->getMethod($name);
        $method->setAccessible(true);

        return $method->invoke($class->newInstanceWithoutConstructor(), ...$arguments);
    }
}
