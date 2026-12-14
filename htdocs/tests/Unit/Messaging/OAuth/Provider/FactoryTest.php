<?php
/**
 * Endpoints, scopes, SMTP servers and preference visibility of the OAuth mailer.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\Messaging\OAuth\Provider;

use Icms\Messaging\OAuth\Provider\Factory;
use League\OAuth2\Client\Provider\GenericProvider;
use PHPUnit\Framework\TestCase;

final class FactoryTest extends TestCase
{
    private function config(string $service, string $tenant = ''): array
    {
        return [
            'smtpoauth_provider' => $service,
            'smtpoauth_clientid' => ' client-id ',
            'smtpoauth_secret' => 'secret',
            'smtpoauth_tenant' => $tenant,
        ];
    }

    private function query(string $url): array
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        return $query;
    }

    public function testGoogleAuthorizationUrl(): void
    {
        $provider = Factory::create($this->config(Factory::GOOGLE));
        self::assertInstanceOf(GenericProvider::class, $provider);

        $url = $provider->getAuthorizationUrl();
        self::assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $url);
        $query = $this->query($url);
        self::assertSame('client-id', $query['client_id']);
        self::assertSame('https://mail.google.com/', $query['scope']);
        self::assertSame('S256', $query['code_challenge_method']);
        self::assertSame(Factory::redirectUri(), $query['redirect_uri']);
        self::assertSame('http://localhost/modules/system/admin.php?fct=preferences&op=oauthcallback', Factory::redirectUri());
    }

    public function testMicrosoftUsesCommonTenantByDefault(): void
    {
        $url = Factory::create($this->config(Factory::MICROSOFT))->getAuthorizationUrl();
        self::assertStringStartsWith('https://login.microsoftonline.com/common/oauth2/v2.0/authorize?', $url);
        self::assertSame('https://outlook.office.com/SMTP.Send offline_access', $this->query($url)['scope']);
    }

    public function testMicrosoftTenantIsUsedInEndpoints(): void
    {
        $endpoints = Factory::endpoints(Factory::MICROSOFT, ' contoso.onmicrosoft.com ');
        self::assertSame('https://login.microsoftonline.com/contoso.onmicrosoft.com/oauth2/v2.0/token', $endpoints['token']);
    }

    public function testInvalidTenantIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Factory::tenant('evil.com/../x?');
    }

    public function testUnknownServiceIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Factory::create($this->config('yahoo'));
    }

    public function testGoogleAsksForOfflineAccess(): void
    {
        self::assertSame(['access_type' => 'offline', 'prompt' => 'consent'], Factory::authorizationParameters(Factory::GOOGLE));
    }

    public function testSmtpServers(): void
    {
        self::assertSame(['host' => 'smtp.gmail.com', 'port' => 587, 'secure' => 'tls'], Factory::smtpDefaults(Factory::GOOGLE));
        self::assertSame(['host' => 'smtp.office365.com', 'port' => 587, 'secure' => 'tls'], Factory::smtpDefaults(Factory::MICROSOFT));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string[]}>
     */
    public static function fieldsProvider(): array
    {
        return [
            'mail' => ['mail', '', []],
            'sendmail' => ['sendmail', '', ['sendmailpath']],
            'smtp' => ['smtp', '', ['smtphost']],
            'smtpauth' => ['smtpauth', '', ['smtphost', 'smtpuser', 'smtppass', 'smtpsecure', 'smtpauthport']],
            'oauth google' => ['smtpoauth', 'google', ['smtpuser', 'smtpoauth_provider', 'smtpoauth_clientid', 'smtpoauth_secret', 'smtpoauth_refreshtoken']],
            'oauth microsoft' => ['smtpoauth', 'microsoft', ['smtpuser', 'smtpoauth_provider', 'smtpoauth_clientid', 'smtpoauth_secret', 'smtpoauth_tenant', 'smtpoauth_refreshtoken']],
        ];
    }

    /** @dataProvider fieldsProvider */
    public function testFieldsForMethod(string $method, string $service, array $expected): void
    {
        self::assertSame($expected, Factory::fieldsFor($method, $service));
    }
}
