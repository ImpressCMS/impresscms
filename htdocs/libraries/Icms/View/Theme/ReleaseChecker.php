<?php
/**
 * Looks up the latest published release of a theme package on Packagist
 *
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license		LICENSE.txt
 * @category	ICMS
 * @package		View
 * @subpackage	Theme
 */

namespace Icms\View\Theme;

use Composer\Semver\Comparator;
use Composer\Semver\VersionParser;

/**
 * Finds the latest stable version of a Composer package on Packagist.
 *
 * Results, including failures, are cached so that an overview page makes at
 * most one request per package per cache lifetime and a slow or unreachable
 * Packagist does not slow down every page load.
 */
final class ReleaseChecker {

	/** Metadata endpoint; the package name is appended with ".json" */
	const URL = 'https://repo.packagist.org/p2/';

	/** Seconds a result stays valid */
	const CACHE_LIFETIME = 86400;

	/** Seconds to wait for Packagist */
	const TIMEOUT = 3;

	/** @var string */
	private $cacheDir;

	/** @var callable Returns the response body for a URL, or null on failure */
	private $fetcher;

	/** @var callable Returns the current unix time */
	private $clock;

	/**
	 * @param string        $cacheDir Existing, writable directory for the cache files
	 * @param callable|null $fetcher  function (string $url): ?string; defaults to an HTTP request
	 * @param callable|null $clock    Returns the current unix time; defaults to time()
	 */
	public function __construct($cacheDir, $fetcher = null, $clock = null) {
		$this->cacheDir = rtrim((string) $cacheDir, '/\\');
		$this->fetcher = $fetcher !== null ? $fetcher : array(__CLASS__, 'httpGet');
		$this->clock = $clock !== null ? $clock : 'time';
	}

	/**
	 * Is the string a valid Composer package name (vendor/name)
	 *
	 * @param string $name
	 * @return bool
	 */
	public static function isPackageName($name) {
		return is_string($name)
			&& preg_match('#^[a-z0-9]([_.-]?[a-z0-9]+)*/[a-z0-9](([_.]|-{1,2})?[a-z0-9]+)*$#', $name) === 1;
	}

	/**
	 * Latest stable version of a package
	 *
	 * @param string $package Composer package name
	 * @return string|null null when unknown: invalid name, Packagist unreachable, no stable release
	 */
	public function latestStable($package) {
		if (!self::isPackageName($package)) {
			return null;
		}
		$now = (int) call_user_func($this->clock);
		$cacheFile = $this->cacheDir . '/theme_release_' . sha1($package) . '.json';

		if (is_file($cacheFile)) {
			$cached = json_decode((string) @file_get_contents($cacheFile), true);
			if (is_array($cached) && isset($cached['time']) && $cached['time'] > $now - self::CACHE_LIFETIME && $cached['time'] <= $now) {
				return (isset($cached['version']) && is_string($cached['version'])) ? $cached['version'] : null;
			}
		}

		$version = null;
		$body = call_user_func($this->fetcher, self::URL . $package . '.json');
		if (is_string($body)) {
			$version = self::highestStable($package, $body);
		}
		@file_put_contents($cacheFile, json_encode(array('time' => $now, 'version' => $version)), LOCK_EX);
		return $version;
	}

	/**
	 * Pick the highest stable version out of a Packagist metadata response
	 *
	 * @param string $package
	 * @param string $body JSON response
	 * @return string|null
	 */
	private static function highestStable($package, $body) {
		$data = json_decode($body, true);
		if (!is_array($data) || !isset($data['packages'][$package]) || !is_array($data['packages'][$package])) {
			return null;
		}
		$best = null;
		foreach ($data['packages'][$package] as $release) {
			if (!is_array($release) || !isset($release['version']) || !is_string($release['version'])) {
				continue;
			}
			$version = $release['version'];
			try {
				if (VersionParser::parseStability($version) !== 'stable') {
					continue;
				}
				if ($best === null || Comparator::greaterThan($version, $best)) {
					$best = $version;
				}
			} catch (\UnexpectedValueException $e) {
				continue;
			}
		}
		return $best;
	}

	/**
	 * Default fetcher: HTTP GET with a short timeout
	 *
	 * @param string $url
	 * @return string|null
	 */
	public static function httpGet($url) {
		if (function_exists('curl_init')) {
			$ch = curl_init($url);
			curl_setopt_array($ch, array(
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_MAXREDIRS => 3,
				CURLOPT_CONNECTTIMEOUT => self::TIMEOUT,
				CURLOPT_TIMEOUT => self::TIMEOUT,
				CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
				CURLOPT_USERAGENT => 'ImpressCMS',
			));
			$body = curl_exec($ch);
			$code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
			curl_close($ch);
			return ($body !== false && $code === 200) ? (string) $body : null;
		}
		$context = stream_context_create(array('http' => array(
			'timeout' => self::TIMEOUT,
			'user_agent' => 'ImpressCMS',
		)));
		$body = @file_get_contents($url, false, $context);
		return $body === false ? null : $body;
	}
}
