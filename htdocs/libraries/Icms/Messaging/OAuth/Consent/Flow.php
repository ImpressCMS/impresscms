<?php
/**
 * OAuth2 authorization code flow that connects the site mailer to a mailbox.
 *
 * @copyright	The ImpressCMS Project - www.impresscms.org
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @category	ICMS
 * @package		Messaging
 * @subpackage	OAuth
 */

namespace Icms\Messaging\OAuth\Consent;

use Icms\Messaging\OAuth\Provider\Factory;
use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;

/**
 * Starts the consent request and turns the callback into a refresh token.
 *
 * The pending request (state, PKCE verifier, service) is kept in the session
 * array passed in, so the callback can only complete a request this session
 * started, and only once.
 */
class Flow
{
	/** Session key of the pending consent request. */
	const SESSION_KEY = 'icms_mailer_oauth';

	/** Seconds the admin has to complete the consent screen. */
	const LIFETIME = 900;

	/** @var AbstractProvider */
	private $provider;

	/** @var string */
	private $service;

	/** @var array */
	private $session;

	/**
	 * @param AbstractProvider $provider provider built by {@see Factory::create()}
	 * @param string $service Factory::GOOGLE or Factory::MICROSOFT
	 * @param array $session the session storage, usually $_SESSION
	 */
	public function __construct(AbstractProvider $provider, string $service, array &$session)
	{
		$this->provider = $provider;
		$this->service = $service;
		$this->session = &$session;
	}

	/**
	 * Build the flow for the current mailer preferences, on $_SESSION.
	 */
	public static function fromConfig(array $mailerConfig): self
	{
		return new self(Factory::create($mailerConfig), Factory::service($mailerConfig), $_SESSION);
	}

	/**
	 * Start a consent request.
	 *
	 * @return string the URL of the consent screen to redirect the admin to
	 */
	public function start(): string
	{
		$url = $this->provider->getAuthorizationUrl(
			['scope' => Factory::scopes($this->service)] + Factory::authorizationParameters($this->service)
		);
		$this->session[self::SESSION_KEY] = [
			'state' => $this->provider->getState(),
			'pkce' => $this->provider->getPkceCode(),
			'service' => $this->service,
			'time' => time(),
		];
		return $url;
	}

	/**
	 * Complete the consent request with the query of the callback.
	 *
	 * @param array $query the callback's query parameters, usually $_GET
	 * @return string the refresh token
	 * @throws \RuntimeException when the request is unknown, expired, forged, refused or fails
	 */
	public function complete(array $query): string
	{
		$pending = $this->session[self::SESSION_KEY] ?? null;
		unset($this->session[self::SESSION_KEY]);

		if (!is_array($pending) || empty($pending['state'])) {
			throw new \RuntimeException('There is no pending connection request. Start again from the mail preferences.');
		}
		if (!hash_equals((string) $pending['state'], (string) ($query['state'] ?? ''))) {
			throw new \RuntimeException('The connection request could not be verified (state mismatch). Start again.');
		}
		if (time() - (int) $pending['time'] > self::LIFETIME) {
			throw new \RuntimeException('The connection request has expired. Start again.');
		}
		if (($pending['service'] ?? '') !== $this->service) {
			throw new \RuntimeException('The mail service was changed during the connection request. Start again.');
		}
		if (!empty($query['error'])) {
			$description = trim((string) ($query['error_description'] ?? ''));
			throw new \RuntimeException(self::clean((string) $query['error']) . ($description !== '' ? ': ' . self::clean($description) : ''));
		}
		$code = (string) ($query['code'] ?? '');
		if ($code === '') {
			throw new \RuntimeException('The service did not return an authorization code.');
		}

		if (!empty($pending['pkce'])) {
			$this->provider->setPkceCode((string) $pending['pkce']);
		}
		try {
			$token = $this->provider->getAccessToken('authorization_code', ['code' => $code]);
		} catch (IdentityProviderException $e) {
			$body = $e->getResponseBody();
			$detail = is_array($body) && !empty($body['error_description']) ? $body['error_description'] : $e->getMessage();
			throw new \RuntimeException(self::clean((string) $detail), 0, $e);
		}

		$refreshToken = (string) $token->getRefreshToken();
		if ($refreshToken === '') {
			throw new \RuntimeException('The service did not return a refresh token. Remove the app\'s access from the account and connect again.');
		}
		return $refreshToken;
	}

	/**
	 * Strip markup and control characters from text that comes from the service or the query string.
	 */
	private static function clean(string $text): string
	{
		return htmlspecialchars(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text), ENT_QUOTES, 'UTF-8');
	}
}
