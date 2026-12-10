<?php
/**
 * Builds the OAuth2 provider used to send mail over SMTP with XOAUTH2.
 *
 * @copyright	The ImpressCMS Project - www.impresscms.org
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @category	ICMS
 * @package		Messaging
 * @subpackage	OAuth
 */

namespace Icms\Messaging\OAuth\Provider;

use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\GenericProvider;

/**
 * Knows the endpoints, scopes and SMTP servers of the supported mail services.
 *
 * Both services use League's GenericProvider with PKCE (S256), so no
 * service-specific packages are needed.
 */
class Factory
{
	const GOOGLE = 'google';
	const MICROSOFT = 'microsoft';

	/** Default tenant: personal Microsoft accounts and any Microsoft 365 organisation. */
	const DEFAULT_TENANT = 'common';

	/** Mail delivery method that uses this factory. */
	const MAIL_METHOD = 'smtpoauth';

	/**
	 * @return string[] supported service identifiers
	 */
	public static function services(): array
	{
		return [self::GOOGLE, self::MICROSOFT];
	}

	/**
	 * Create the OAuth2 provider for the configured service.
	 *
	 * @param array $mailerConfig the mailer preferences ($icmsConfigMailer)
	 * @param string|null $redirectUri override for the redirect URI (defaults to {@see redirectUri()})
	 * @throws \InvalidArgumentException for an unknown service
	 */
	public static function create(array $mailerConfig, ?string $redirectUri = null): AbstractProvider
	{
		$service = self::service($mailerConfig);
		$endpoints = self::endpoints($service, (string) ($mailerConfig['smtpoauth_tenant'] ?? ''));

		return new GenericProvider([
			'clientId' => trim((string) ($mailerConfig['smtpoauth_clientid'] ?? '')),
			'clientSecret' => trim((string) ($mailerConfig['smtpoauth_secret'] ?? '')),
			'redirectUri' => $redirectUri ?? self::redirectUri(),
			'urlAuthorize' => $endpoints['authorize'],
			'urlAccessToken' => $endpoints['token'],
			'urlResourceOwnerDetails' => $endpoints['userinfo'],
			'scopes' => self::scopes($service),
			'scopeSeparator' => ' ',
			'pkceMethod' => AbstractProvider::PKCE_METHOD_S256,
		]);
	}

	/**
	 * The configured service, validated.
	 *
	 * @throws \InvalidArgumentException
	 */
	public static function service(array $mailerConfig): string
	{
		$service = (string) ($mailerConfig['smtpoauth_provider'] ?? '');
		if (!in_array($service, self::services(), true)) {
			throw new \InvalidArgumentException(sprintf('Unknown OAuth mail service "%s".', $service));
		}
		return $service;
	}

	/**
	 * OAuth2 endpoints of a service.
	 *
	 * @return array{authorize: string, token: string, userinfo: string}
	 */
	public static function endpoints(string $service, string $tenant = ''): array
	{
		if ($service === self::GOOGLE) {
			return [
				'authorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
				'token' => 'https://oauth2.googleapis.com/token',
				'userinfo' => 'https://openidconnect.googleapis.com/v1/userinfo',
			];
		}
		if ($service === self::MICROSOFT) {
			$tenant = self::tenant($tenant);
			return [
				'authorize' => 'https://login.microsoftonline.com/' . $tenant . '/oauth2/v2.0/authorize',
				'token' => 'https://login.microsoftonline.com/' . $tenant . '/oauth2/v2.0/token',
				'userinfo' => 'https://graph.microsoft.com/oidc/userinfo',
			];
		}
		throw new \InvalidArgumentException(sprintf('Unknown OAuth mail service "%s".', $service));
	}

	/**
	 * Normalise a Microsoft tenant: a tenant ID, a domain, or common/organizations/consumers.
	 *
	 * @throws \InvalidArgumentException when the tenant contains characters that do not belong in a URL path segment
	 */
	public static function tenant(string $tenant): string
	{
		$tenant = trim($tenant);
		if ($tenant === '') {
			return self::DEFAULT_TENANT;
		}
		if (!preg_match('/^[A-Za-z0-9.-]+$/', $tenant)) {
			throw new \InvalidArgumentException(sprintf('Invalid Microsoft tenant "%s".', $tenant));
		}
		return $tenant;
	}

	/**
	 * Scopes that allow sending mail over SMTP and getting a refresh token.
	 *
	 * @return string[]
	 */
	public static function scopes(string $service): array
	{
		if ($service === self::GOOGLE) {
			return ['https://mail.google.com/'];
		}
		if ($service === self::MICROSOFT) {
			return ['https://outlook.office.com/SMTP.Send', 'offline_access'];
		}
		throw new \InvalidArgumentException(sprintf('Unknown OAuth mail service "%s".', $service));
	}

	/**
	 * Extra authorization request parameters a service needs to issue a refresh token.
	 *
	 * @return array<string, string>
	 */
	public static function authorizationParameters(string $service): array
	{
		if ($service === self::GOOGLE) {
			// Google only returns a refresh token for offline access, and only on (re)consent.
			return ['access_type' => 'offline', 'prompt' => 'consent'];
		}
		return ['prompt' => 'select_account'];
	}

	/**
	 * SMTP server of a service.
	 *
	 * @return array{host: string, port: int, secure: string}
	 */
	public static function smtpDefaults(string $service): array
	{
		if ($service === self::GOOGLE) {
			return ['host' => 'smtp.gmail.com', 'port' => 587, 'secure' => 'tls'];
		}
		if ($service === self::MICROSOFT) {
			return ['host' => 'smtp.office365.com', 'port' => 587, 'secure' => 'tls'];
		}
		throw new \InvalidArgumentException(sprintf('Unknown OAuth mail service "%s".', $service));
	}

	/**
	 * The redirect URI to register with Google or Microsoft Entra.
	 */
	public static function redirectUri(): string
	{
		return ICMS_URL . '/modules/system/admin.php?fct=preferences&op=oauthcallback';
	}

	/**
	 * Which mailer preferences apply to a delivery method; the others are hidden on the preferences page.
	 *
	 * The fields from, fromname, fromuid and mailmethod always apply and are not listed.
	 *
	 * @return array<string, string[]> every toggled field => the methods it applies to
	 */
	public static function fieldMap(): array
	{
		return [
			'sendmailpath' => ['sendmail'],
			'smtphost' => ['smtp', 'smtpauth'],
			'smtpuser' => ['smtpauth', self::MAIL_METHOD],
			'smtppass' => ['smtpauth'],
			'smtpsecure' => ['smtpauth'],
			'smtpauthport' => ['smtpauth'],
			'smtpoauth_provider' => [self::MAIL_METHOD],
			'smtpoauth_clientid' => [self::MAIL_METHOD],
			'smtpoauth_secret' => [self::MAIL_METHOD],
			'smtpoauth_tenant' => [self::MAIL_METHOD . ':' . self::MICROSOFT],
			'smtpoauth_refreshtoken' => [self::MAIL_METHOD],
		];
	}

	/**
	 * The toggled fields that are visible for a delivery method (and, for OAuth, a service).
	 *
	 * @return string[]
	 */
	public static function fieldsFor(string $method, string $service = ''): array
	{
		$visible = [];
		foreach (self::fieldMap() as $field => $methods) {
			if (in_array($method, $methods, true) || in_array($method . ':' . $service, $methods, true)) {
				$visible[] = $field;
			}
		}
		return $visible;
	}
}
