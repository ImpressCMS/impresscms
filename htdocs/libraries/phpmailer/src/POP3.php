<?php
/**
 * Deprecated, will be removed in ImpressCMS 3.0.
 *
 * PHPMailer is a Composer package (phpmailer/phpmailer) and is autoloaded:
 * use PHPMailer\PHPMailer\POP3 without including this file. It only keeps old require_once
 * calls of modules and themes working.
 */

defined('ICMS_ROOT_PATH') or die('ImpressCMS root path not defined');

class_exists('PHPMailer\\PHPMailer\\POP3') || interface_exists('PHPMailer\\PHPMailer\\POP3');
