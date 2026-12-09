<?php
/**
 * Version and descriptive information a theme declares in its composer.json
 *
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license		LICENSE.txt
 * @category	ICMS
 * @package		View
 * @subpackage	Theme
 */

namespace Icms\View\Theme;

/**
 * Value object with the metadata of one theme.
 *
 * Instances are created by {@see MetadataReader}. When the file could not be
 * used, {@see Metadata::isValid()} is false and {@see Metadata::getError()}
 * tells why; the version fields are then empty.
 */
final class Metadata {

	/** @var string Composer package name (vendor/name), empty when not declared */
	private $packageName;

	/** @var string Name to show in the admin area */
	private $displayName;

	/** @var string Version as declared, e.g. "1.2.0" or "2.0.0-beta1" */
	private $version;

	/** @var string Version in the normalised form used for comparisons */
	private $normalizedVersion;

	/** @var string */
	private $description;

	/** @var string[] */
	private $authors;

	/** @var string[] */
	private $licenses;

	/** @var string Screenshot path relative to the theme folder, empty when none */
	private $screenshot;

	/** @var string Why the metadata could not be used, empty when valid */
	private $error;

	/**
	 * @param string   $displayName
	 * @param string   $packageName
	 * @param string   $version
	 * @param string   $normalizedVersion
	 * @param string   $description
	 * @param string[] $authors
	 * @param string[] $licenses
	 * @param string   $screenshot
	 * @param string   $error
	 */
	private function __construct($displayName, $packageName, $version, $normalizedVersion, $description, array $authors, array $licenses, $screenshot, $error) {
		$this->displayName = (string) $displayName;
		$this->packageName = (string) $packageName;
		$this->version = (string) $version;
		$this->normalizedVersion = (string) $normalizedVersion;
		$this->description = (string) $description;
		$this->authors = $authors;
		$this->licenses = $licenses;
		$this->screenshot = (string) $screenshot;
		$this->error = (string) $error;
	}

	/**
	 * Metadata of a theme whose composer.json could be used
	 *
	 * @param string   $displayName
	 * @param string   $packageName
	 * @param string   $version
	 * @param string   $normalizedVersion
	 * @param string   $description
	 * @param string[] $authors
	 * @param string[] $licenses
	 * @param string   $screenshot
	 * @return self
	 */
	public static function valid($displayName, $packageName, $version, $normalizedVersion, $description, array $authors, array $licenses, $screenshot) {
		return new self($displayName, $packageName, $version, $normalizedVersion, $description, $authors, $licenses, $screenshot, '');
	}

	/**
	 * Metadata of a theme whose composer.json could not be used
	 *
	 * @param string $displayName
	 * @param string $error
	 * @return self
	 */
	public static function invalid($displayName, $error) {
		return new self($displayName, '', '', '', '', array(), array(), '', $error);
	}

	/**
	 * @return bool
	 */
	public function isValid() {
		return $this->error === '';
	}

	/**
	 * @return string
	 */
	public function getError() {
		return $this->error;
	}

	/**
	 * @return string
	 */
	public function getDisplayName() {
		return $this->displayName;
	}

	/**
	 * @return string
	 */
	public function getPackageName() {
		return $this->packageName;
	}

	/**
	 * @return string
	 */
	public function getVersion() {
		return $this->version;
	}

	/**
	 * @return string
	 */
	public function getNormalizedVersion() {
		return $this->normalizedVersion;
	}

	/**
	 * @return string
	 */
	public function getDescription() {
		return $this->description;
	}

	/**
	 * @return string[]
	 */
	public function getAuthors() {
		return $this->authors;
	}

	/**
	 * @return string[]
	 */
	public function getLicenses() {
		return $this->licenses;
	}

	/**
	 * @return string
	 */
	public function getScreenshot() {
		return $this->screenshot;
	}
}
