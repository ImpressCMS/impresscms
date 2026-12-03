<?php
/**
 * XOAUTH2 token provider: token format, request cache, rotated refresh tokens, errors.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\Messaging\OAuth\Token;

use Icms\Messaging\OAuth\Token\Provider;
use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Token\AccessToken;
use PHPMailer\PHPMailer\Exception;
use PHPUnit\Framework\TestCase;

require_once ICMS_LIBRARIES_PATH . '/phpmailer/src/Exception.php';
require_once ICMS_LIBRARIES_PATH . '/phpmailer/src/OAuthTokenProvider.php';
require_once ICMS_LIBRARIES_PATH . '/phpmailer/src/OAuth.php';

final class ProviderTest extends TestCase
{
    protected function setUp(): void
    {
        Provider::clearCache();
    }

    private function tokenProvider(AbstractProvider $provider, string $refreshToken = 'refresh-1', ?callable $onRotate = null): Provider
    {
        return new Provider([
            'provider' => $provider,
            'userName' => 'site@example.com',
            'clientId' => 'client',
            'clientSecret' => 'secret',
            'refreshToken' => $refreshToken,
        ], $onRotate);
    }

    public function testXoauth2StringAndRequestCache(): void
    {
        $provider = $this->createMock(AbstractProvider::class);
        $provider->expects(self::once())
            ->method('getAccessToken')
            ->with(self::anything(), ['refresh_token' => 'refresh-1'])
            ->willReturn(new AccessToken(['access_token' => 'access-1', 'expires_in' => 3600]));

        $first = $this->tokenProvider($provider)->getOauth64();
        $second = $this->tokenProvider($provider)->getOauth64();

        self::assertSame("user=site@example.com\001auth=Bearer access-1\001\001", base64_decode($first));
        self::assertSame($first, $second);
    }

    public function testExpiredTokenIsRefreshed(): void
    {
        $provider = $this->createMock(AbstractProvider::class);
        $provider->expects(self::exactly(2))
            ->method('getAccessToken')
            ->willReturnOnConsecutiveCalls(
                new AccessToken(['access_token' => 'old', 'expires_in' => 30]),
                new AccessToken(['access_token' => 'new', 'expires_in' => 3600])
            );

        $this->tokenProvider($provider)->getOauth64();
        self::assertStringContainsString('Bearer new', base64_decode($this->tokenProvider($provider)->getOauth64()));
    }

    public function testRotatedRefreshTokenIsReported(): void
    {
        $provider = $this->createMock(AbstractProvider::class);
        $provider->method('getAccessToken')
            ->willReturn(new AccessToken(['access_token' => 'access', 'expires_in' => 3600, 'refresh_token' => 'refresh-2']));
        $saved = [];

        $this->tokenProvider($provider, 'refresh-1', function (string $token) use (&$saved): void {
            $saved[] = $token;
        })->getOauth64();

        self::assertSame(['refresh-2'], $saved);
    }

    public function testUnchangedRefreshTokenIsNotReported(): void
    {
        $provider = $this->createMock(AbstractProvider::class);
        $provider->method('getAccessToken')
            ->willReturn(new AccessToken(['access_token' => 'access', 'expires_in' => 3600, 'refresh_token' => 'refresh-1']));

        $this->tokenProvider($provider, 'refresh-1', function (): void {
            self::fail('The refresh token did not change.');
        })->getOauth64();
        $this->addToAssertionCount(1);
    }

    public function testServiceErrorBecomesPhpMailerException(): void
    {
        $provider = $this->createMock(AbstractProvider::class);
        $provider->method('getAccessToken')->willThrowException(
            new IdentityProviderException('invalid_grant', 400, ['error' => 'invalid_grant', 'error_description' => 'Token has been revoked.'])
        );

        $tokenProvider = $this->tokenProvider($provider);
        try {
            $tokenProvider->getOauth64();
            self::fail('Expected a PHPMailer exception.');
        } catch (Exception $e) {
            self::assertStringContainsString('Token has been revoked.', $e->getMessage());
        }
        self::assertSame('OAuth: could not get an access token: Token has been revoked.', $tokenProvider->getLastError());
    }
}
