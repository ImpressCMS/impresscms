<?php
/**
 * Reads the composer.json of a theme
 *
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license		LICENSE.txt
 * @category	ICMS
 * @package		View
 * @subpackage	Theme
 */

namespace Icms\View\Theme;

use Composer\Semver\VersionParser;

/**
 * Reads theme metadata from composer.json.
 *
 * The file is only parsed as JSON; nothing from the theme folder is executed.
 */
final class MetadataReader {

	/** Value of "type" that marks a composer.json as theme metadata */
	const PACKAGE_TYPE = 'impresscms-theme';

	/** Name of the metadata file */
	const FILE_NAME = 'composer.json';

	/**
	 * Read the metadata of the theme in a folder
	 *
	 * @param string $themePath Absolute path of the theme folder
	 * @return Metadata|null null when the theme has no composer.json of type impresscms-theme
	 */
	public static function read($themePath) {
		$themePath = rtrim((string) $themePath, '/\\');
		$file = $themePath . '/' . self::FILE_NAME;
		if (!is_file($file)) {
			return null;
		}
		$displayName = basename($themePath);

		$json = @file_get_contents($file);
		if ($json === false) {
			return Metadata::invalid($displayName, 'composer.json could not be read');
		}
		$data = json_decode($json, true);
		if (!is_array($data)) {
			return Metadata::invalid($displayName, 'composer.json is not valid JSON: ' . json_last_error_msg());
		}
		if (!isset($data['type']) || $data['type'] !== self::PACKAGE_TYPE) {
			return null;
		}

		$extra = (isset($data['extra']['impresscms']) && is_array($data['extra']['impresscms'])) ? $data['extra']['impresscms'] : array();
		if (isset($extra['name']) && is_string($extra['name']) && trim($extra['name']) !== '') {
			$displayName = trim($extra['name']);
		}

		if (!isset($data['version']) || !is_string($data['version']) || trim($data['version']) === '') {
			return Metadata::invalid($displayName, 'composer.json does not declare a version');
		}
		$version = trim($data['version']);
		try {
			$normalized = (new VersionParser())->normalize($version);
		} catch (\UnexpectedValueException $e) {
			return Metadata::invalid($displayName, 'The version "' . $version . '" is not a valid version');
		}

		return Metadata::valid(
			$displayName,
			(isset($data['name']) && is_string($data['name'])) ? $data['name'] : '',
			$version,
			$normalized,
			(isset($data['description']) && is_string($data['description'])) ? $data['description'] : '',
			self::authorNames(isset($data['authors']) ? $data['authors'] : array()),
			self::stringList(isset($data['license']) ? $data['license'] : array()),
			self::safeRelativePath(isset($extra['screenshot']) ? $extra['screenshot'] : '')
		);
	}

	/**
	 * @param mixed $authors
	 * @return string[]
	 */
	private static function authorNames($authors) {
		$names = array();
		if (is_array($authors)) {
			foreach ($authors as $author) {
				if (is_array($author) && isset($author['name']) && is_string($author['name']) && $author['name'] !== '') {
					$names[] = $author['name'];
				}
			}
		}
		return $names;
	}

	/**
	 * @param mixed $value A string or a list of strings
	 * @return string[]
	 */
	private static function stringList($value) {
		if (is_string($value)) {
			$value = array($value);
		}
		return is_array($value) ? array_values(array_filter($value, 'is_string')) : array();
	}

	/**
	 * Accept only a plain relative path inside the theme folder
	 *
	 * @param mixed $path
	 * @return string The path, or an empty string when it is not safe to use
	 */
	private static function safeRelativePath($path) {
		if (!is_string($path) || $path === '' || $path[0] === '/' || $path[0] === '\\' || strpos($path, ':') !== false) {
			return '';
		}
		foreach (preg_split('#[/\\\\]#', $path) as $segment) {
			if ($segment === '..') {
				return '';
			}
		}
		return $path;
	}
}
