<?php
/**
 * Localize the email functions
 * $Id: blauer-fisch $
 * The Chinese localization is solely for demonstration
 */
// Do not change the class name
class XoopsMailerLocal extends icms_messaging_EmailHandler {

	public function __construct() {
		parent::__construct();
		// The PHPMailer translation for this language code must exist in vendor/phpmailer/phpmailer/language/phpmailer.lang-<code>.php
		$this->SetLanguage("zh_cn");
	}

	// Multibyte languages are encouraged to make their proper method for encoding FromName
	public function encodeFromName($text) {
		// Activate the following line if needed
		// $text = "=?{$this->CharSet}?B?".base64_encode($text)."?=";
		return $text;
	}

	// Multibyte languages are encouraged to make their proper method for encoding Subject
	public function encodeSubject($text) {
		// Activate the following line if needed
		// $text = "=?{$this->CharSet}?B?".base64_encode($text)."?=";
		return $text;
	}
}
