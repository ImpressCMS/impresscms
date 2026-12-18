<?php
/**
 * Dependencies between core configuration items
 *
 * Returns, per config category, the conditions under which a config item is
 * relevant. Items whose conditions do not hold are hidden on the preferences
 * page (their stored value is kept).
 *
 * Format:
 *   [confcat_id => [conf_name => [['field' => other_conf_name, 'values' => [value, ...]], ...]]]
 *
 * - All conditions of an item must hold (AND); one of the listed values is enough (OR).
 * - Values are compared as strings; a yes/no field has the values '1' and '0'.
 * - When the controlling field is itself hidden, the dependent item is hidden
 *   too, so conditions can be chained.
 *
 * Modules declare the same conditions with a 'depends' key in their
 * $modversion['config'][] entries.
 *
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		System
 * @subpackage	Preferences
 */

defined('ICMS_ROOT_PATH') or die('ImpressCMS root path not defined');

$whenLdap = ['field' => 'auth_method', 'values' => ['ldap', 'ads']];
$whenProvisioning = ['field' => 'ldap_provisionning', 'values' => ['1']];
$whenSmtpAuth = ['field' => 'mailmethod', 'values' => ['smtpauth']];

return [
	ICMS_CONF_METAFOOTER => [
		'google_analytics' => [['field' => 'use_google_analytics', 'values' => ['1']]],
	],

	ICMS_CONF_CENSOR => [
		'censor_words' => [['field' => 'censor_enable', 'values' => ['1']]],
		'censor_replace' => [['field' => 'censor_enable', 'values' => ['1']]],
	],

	// see Icms\Messaging\EmailHandler::__construct()
	ICMS_CONF_MAILER => [
		'smtphost' => [['field' => 'mailmethod', 'values' => ['smtp', 'smtpauth']]],
		'smtpuser' => [$whenSmtpAuth],
		'smtppass' => [$whenSmtpAuth],
		'smtpsecure' => [$whenSmtpAuth],
		'smtpauthport' => [$whenSmtpAuth],
		'sendmailpath' => [['field' => 'mailmethod', 'values' => ['sendmail']]],
	],

	// see Icms\Auth\Factory, Icms\Auth\Ldap, Icms\Auth\Ads and Icms\Auth\Provisionning
	ICMS_CONF_AUTH => [
		'ldap_port' => [$whenLdap],
		'ldap_server' => [$whenLdap],
		'ldap_base_dn' => [$whenLdap],
		'ldap_manager_dn' => [$whenLdap],
		'ldap_manager_pass' => [$whenLdap],
		'ldap_version' => [$whenLdap],
		'ldap_users_bypass' => [$whenLdap],
		'ldap_loginname_asdn' => [$whenLdap],
		'ldap_loginldap_attr' => [$whenLdap],
		'ldap_filter_person' => [$whenLdap],
		'ldap_domain_name' => [['field' => 'auth_method', 'values' => ['ads']]],
		'ldap_use_TLS' => [$whenLdap],
		'ldap_provisionning' => [$whenLdap],
		'ldap_provisionning_group' => [$whenProvisioning],
		'ldap_provisionning_upd' => [$whenProvisioning],
		'ldap_mail_attr' => [$whenProvisioning],
		'ldap_givenname_attr' => [$whenProvisioning],
		'ldap_surname_attr' => [$whenProvisioning],
		'ldap_field_mapping' => [$whenProvisioning],
	],
];
