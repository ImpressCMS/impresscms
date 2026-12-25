<?php

/**
 * Localize the mail functions
 *
 * The English localization is solely for demonstration
 */
// Do not change the class name
class XoopsMailerLocal extends icms_messaging_EmailHandler {

	function __construct() {
		parent::__construct();
		// It is supposed no need to change the charset
		$this->CharSet = strtolower(_CHARSET);
		// The PHPMailer translation for this language code must exist in vendor/phpmailer/phpmailer/language/phpmailer.lang-<code>.php
		$this->SetLanguage("nl");
	}

	// Multibyte languages are encouraged to make their proper method for encoding FromName
	function encodeFromName($text) {
		// Activate the following line if needed
		// $text = "=?{$this->CharSet}?B?".base64_encode($text)."?=";
		return $text;
	}

	// Multibyte languages are encouraged to make their proper method for encoding Subject
	function encodeSubject($text) {
		// Activate the following line if needed
		// $text = "=?{$this->CharSet}?B?".base64_encode($text)."?=";
		return $text;
	}
}
