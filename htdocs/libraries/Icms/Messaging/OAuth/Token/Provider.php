<?php
/**
 * XOAUTH2 token provider for PHPMailer.
 *
 * @copyright	The ImpressCMS Project - www.impresscms.org
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @category	ICMS
 * @package		Messaging
 * @subpackage	OAuth
 */

namespace Icms\Messaging\OAuth\Token;

use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Token\AccessTokenInterface;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\OAuth;

/**
 * PHPMailer's League-based OAuth token provider, with two additions:
 *
 * - access tokens are cached for the rest of the request, so sending many
 *   mails (every new mailer instance) refreshes the token only once;
 * - when the service hands out a new refresh token (Microsoft rotates them),
 *   the new one is passed to a callback so it can be saved.
 */
class Provider extends OAuth
{
	/** Seconds before expiry at which a cached access token is no longer used. */
	const EXPIRY_MARGIN = 60;

	/** @var array<string, AccessTokenInterface> access tokens by client and refresh token */
	private static $cache = [];

	/** @var callable|null receives a rotated refresh token */
	private $onRefreshTokenRotated;

	/**
	 * @param array $options provider, userName, clientSecret, clientId and refreshToken (see PHPMailer\PHPMailer\OAuth)
	 * @param callable|null $onRefreshTokenRotated called with the new refresh token when the service rotates it
	 */
	public function __construct($options, ?callable $onRefreshTokenRotated = null)
	{
		parent::__construct($options);
		$this->onRefreshTokenRotated = $onRefreshTokenRotated;
	}

	/**
	 * Forget all cached access tokens.
	 */
	public static function clearCache(): void
	{
		self::$cache = [];
	}

	/**
	 * The XOAUTH2 string for the SMTP AUTH command.
	 *
	 * PHPMailer only catches its own exceptions while sending, so failures of
	 * the token request are converted; Send() then reports them in ErrorInfo.
	 *
	 * @return string
	 * @throws Exception when no access token can be obtained
	 */
	public function getOauth64()
	{
		$this->lastError = '';
		try {
			return parent::getOauth64();
		} catch (IdentityProviderException $e) {
			$body = $e->getResponseBody();
			$detail = is_array($body) && !empty($body['error_description']) ? $body['error_description'] : $e->getMessage();
			$this->lastError = 'OAuth: could not get an access token: ' . $detail;
			throw new Exception($this->lastError, 0, $e);
		} catch (Exception $e) {
			$this->lastError = $e->getMessage();
			throw $e;
		} catch (\Throwable $e) {
			$this->lastError = 'OAuth: could not get an access token: ' . $e->getMessage();
			throw new Exception($this->lastError, 0, $e);
		}
	}

	/** @var string why the last access token request failed */
	private $lastError = '';

	/**
	 * Why the last access token request failed, or an empty string.
	 *
	 * PHPMailer replaces the exception message with a generic "SMTP connect()
	 * failed", so the mailer reads the reason from here.
	 */
	public function getLastError(): string
	{
		return $this->lastError;
	}

	/**
	 * Get an access token, from the request cache when it is still valid.
	 *
	 * @return AccessTokenInterface
	 */
	protected function getToken()
	{
		$key = hash('sha256', $this->oauthClientId . "\0" . $this->oauthRefreshToken);
		if (isset(self::$cache[$key]) && self::isUsable(self::$cache[$key])) {
			return self::$cache[$key];
		}

		$token = parent::getToken();
		self::$cache[$key] = $token;

		$rotated = (string) $token->getRefreshToken();
		if ($rotated !== '' && $rotated !== $this->oauthRefreshToken) {
			$this->oauthRefreshToken = $rotated;
			self::$cache[hash('sha256', $this->oauthClientId . "\0" . $rotated)] = $token;
			if ($this->onRefreshTokenRotated !== null) {
				call_user_func($this->onRefreshTokenRotated, $rotated);
			}
		}

		return $token;
	}

	private static function isUsable(AccessTokenInterface $token): bool
	{
		$expires = $token->getExpires();
		return $expires === null || $expires - self::EXPIRY_MARGIN > time();
	}
}
