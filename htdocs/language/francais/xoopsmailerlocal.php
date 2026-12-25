<?php

// fonctions mail
// traduction CPascalWeb
// Ne pas modifiez le nom de la classe
class XoopsMailerLocal extends icms_messaging_EmailHandler {

	function __construct() {
		parent::__construct();
		// Il est pas n�cessaire de modifier le jeu de caract�res
		$this->CharSet = strtolower(_CHARSET);
		// la traduction PHPMailer de ce code de langue doit exister dans vendor/phpmailer/phpmailer/language/phpmailer.lang-<code>.php
		$this->SetLanguage("fr");
	}

	// Multi-langues l'encodage du nom
	function encodeFromName($text) {
		// Activez la ligne suivante si n�cessaire
		// $text = "=?{$this->CharSet}?B?".base64_encode($text)."?=";
		return $text;
	}

	// Multi-langues l'encodage Sujet
	function encodeSubject($text) {
		// Activez la ligne suivante si n�cessaire
		// $text = "=?{$this->CharSet}?B?".base64_encode($text)."?=";
		return $text;
	}
}
