<?php
/**
 * Consent flow: pending request in the session, state check, code exchange.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Unit\Messaging\OAuth\Consent;

use Icms\Messaging\OAuth\Consent\Flow;
use Icms\Messaging\OAuth\Provider\Factory;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Provider\GenericProvider;
use League\OAuth2\Client\Token\AccessToken;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class FlowTest extends TestCase
{
    /** @var array */
    private $session = [];

    /**
     * @return GenericProvider&MockObject
     */
    private function provider(): GenericProvider
    {
        $endpoints = Factory::endpoints(Factory::MICROSOFT);
        return $this->getMockBuilder(GenericProvider::class)
            ->setConstructorArgs([[
                'clientId' => 'client',
                'clientSecret' => 'secret',
                'redirectUri' => Factory::redirectUri(),
                'urlAuthorize' => $endpoints['authorize'],
                'urlAccessToken' => $endpoints['token'],
                'urlResourceOwnerDetails' => $endpoints['userinfo'],
                'scopes' => Factory::scopes(Factory::MICROSOFT),
                'scopeSeparator' => ' ',
                'pkceMethod' => 'S256',
            ]])
            ->onlyMethods(['getAccessToken'])
            ->getMock();
    }

    private function startedFlow(GenericProvider $provider): array
    {
        $flow = new Flow($provider, Factory::MICROSOFT, $this->session);
        $url = $flow->start();
        return [$flow, $url, $this->session[Flow::SESSION_KEY]['state']];
    }

    public function testStartStoresPendingRequest(): void
    {
        [, $url, $state] = $this->startedFlow($this->provider());

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        self::assertSame($state, $query['state']);
        self::assertSame('select_account', $query['prompt']);
        self::assertSame(Factory::MICROSOFT, $this->session[Flow::SESSION_KEY]['service']);
        self::assertNotEmpty($this->session[Flow::SESSION_KEY]['pkce']);
    }

    public function testCompleteExchangesCodeWithPkceVerifier(): void
    {
        $provider = $this->provider();
        [$flow, , $state] = $this->startedFlow($provider);
        $verifier = $this->session[Flow::SESSION_KEY]['pkce'];
        $provider->setPkceCode(null);

        $provider->expects(self::once())
            ->method('getAccessToken')
            ->with('authorization_code', ['code' => 'the-code'])
            ->willReturnCallback(function () use ($provider, $verifier) {
                self::assertSame($verifier, $provider->getPkceCode());
                return new AccessToken(['access_token' => 'a', 'refresh_token' => 'refresh', 'expires_in' => 3600]);
            });

        self::assertSame('refresh', $flow->complete(['state' => $state, 'code' => 'the-code']));
        self::assertArrayNotHasKey(Flow::SESSION_KEY, $this->session, 'the request can be completed only once');
    }

    public function testWrongStateIsRefused(): void
    {
        [$flow] = $this->startedFlow($this->provider());
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('state mismatch');
        $flow->complete(['state' => 'forged', 'code' => 'x']);
    }

    public function testCallbackWithoutPendingRequestIsRefused(): void
    {
        $flow = new Flow($this->provider(), Factory::MICROSOFT, $this->session);
        $this->expectException(\RuntimeException::class);
        $flow->complete(['state' => '', 'code' => 'x']);
    }

    public function testExpiredRequestIsRefused(): void
    {
        [$flow, , $state] = $this->startedFlow($this->provider());
        $this->session[Flow::SESSION_KEY]['time'] = time() - Flow::LIFETIME - 1;
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('expired');
        $flow->complete(['state' => $state, 'code' => 'x']);
    }

    public function testRefusedConsentShowsServiceError(): void
    {
        [$flow, , $state] = $this->startedFlow($this->provider());
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('access_denied: The user &lt;b&gt;declined&lt;/b&gt;');
        $flow->complete(['state' => $state, 'error' => 'access_denied', 'error_description' => 'The user <b>declined</b>']);
    }

    public function testTokenEndpointErrorIsReported(): void
    {
        $provider = $this->provider();
        [$flow, , $state] = $this->startedFlow($provider);
        $provider->method('getAccessToken')->willThrowException(
            new IdentityProviderException('invalid_client', 401, ['error' => 'invalid_client', 'error_description' => 'Invalid client secret.'])
        );
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid client secret.');
        $flow->complete(['state' => $state, 'code' => 'x']);
    }

    public function testMissingRefreshTokenIsReported(): void
    {
        $provider = $this->provider();
        [$flow, , $state] = $this->startedFlow($provider);
        $provider->method('getAccessToken')->willReturn(new AccessToken(['access_token' => 'a', 'expires_in' => 3600]));
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('refresh token');
        $flow->complete(['state' => $state, 'code' => 'x']);
    }
}
