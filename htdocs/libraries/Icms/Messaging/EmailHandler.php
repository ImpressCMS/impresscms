<?php
/**
 * Class for handling email, extending PHPMailer to email the users
 *
 * @copyright   Copyright (c) 2000 XOOPS.org
 * @copyright   (c) 2007-2008 The ImpressCMS Project - www.impresscms.org
 * @license     http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @category    ICMS
 * @package     Messaging
 * @subpackage  Email
 * @author      Jochen Bünagel (job@buennagel.com)
 */

namespace Icms\Messaging;

use Icms\Messaging\OAuth\Provider\Factory as OAuthFactory;
use Icms\Messaging\OAuth\Token\Provider as OAuthTokenProvider;
use Icms\Messaging\OAuth\Token\Store as OAuthTokenStore;
use PHPMailer\PHPMailer\PHPMailer;

defined('ICMS_ROOT_PATH') or die('ImpressCMS root path not defined');

require_once ICMS_LIBRARIES_PATH . '/phpmailer/src/Exception.php';
require_once ICMS_LIBRARIES_PATH . '/phpmailer/src/PHPMailer.php';
require_once ICMS_LIBRARIES_PATH . '/phpmailer/src/SMTP.php';
require_once ICMS_LIBRARIES_PATH . '/phpmailer/src/OAuthTokenProvider.php';
require_once ICMS_LIBRARIES_PATH . '/phpmailer/src/OAuth.php';

/**
 * Mailer class (formerly icms_messaging_EmailHandler).
 *
 * @category    ICMS
 * @package     Core
 * @subpackage  Mail
 */
class EmailHandler extends PHPMailer
{
    /**
     * "from" address
     *
     * @var string
     * @access private
     */
    public $From = "";

    /**
     * "from" name
     *
     * @var string
     * @access private
     */
    public $FromName = "";

    /**
     * Method to be used when sending the mail.
     *
     * @var string
     * @access private
     */
    public $Mailer = "mail";

    /**
     * Path to sendmail program.
     *
     * @var string
     * @access private
     */
    public $Sendmail = "/usr/sbin/sendmail";

    /**
     * SMTP Host.
     *
     * @var string
     * @access private
     */
    public $Host = "";

    /**
     * Connection prefix.
     * Options are "", "ssl" or "tls".
     *
     * @var string
     */
    public $SMTPSecure = "";

    /**
     * Does your SMTP host require SMTPAuth authentication?
     *
     * @var bool
     * @access private
     */
    public $SMTPAuth = false;

    /**
     * Username for authentication with your SMTP host.
     *
     * @var string
     * @access private
     */
    public $Username = "";

    /**
     * Password for SMTPAuth.
     *
     * @var string
     * @access private
     */
    public $Password = "";

    /**
     * SMTP Port to use.
     *
     * @var int
     * @access private
     */
    public $Port = 25;

    /**
     * Constructor.
     */
    public function __construct()
    {
        global $icmsConfig, $icmsConfigMailer;
        $this->From = $icmsConfigMailer['from'];
        if ($this->From == '') {
            $this->From = $icmsConfig['adminmail'];
        }
        $this->Sender = $this->From;

        if ($icmsConfigMailer["mailmethod"] == "smtpauth") {
            $this->Mailer = "smtp";
            $this->SMTPAuth = true;
            $this->SMTPSecure = $icmsConfigMailer['smtpsecure'];
            $this->Host = implode(';', $icmsConfigMailer['smtphost']);
            $this->Username = $icmsConfigMailer['smtpuser'];
            $this->Password = $icmsConfigMailer['smtppass'];
            $this->Port = $icmsConfigMailer['smtpauthport'];
        } elseif ($icmsConfigMailer["mailmethod"] == OAuthFactory::MAIL_METHOD) {
            $this->configureOAuth($icmsConfigMailer);
        } else {
            $this->Mailer = $icmsConfigMailer['mailmethod'];
            $this->SMTPAuth = false;
            $this->Sendmail = $icmsConfigMailer['sendmailpath'];
            $this->Host = implode(';', $icmsConfigMailer['smtphost']);
        }
        $this->CharSet = strtolower(_CHARSET);
        $this->SetLanguage('en', ICMS_LIBRARIES_PATH . "/phpmailer/language/");
        $this->PluginDir = ICMS_LIBRARIES_PATH . "/phpmailer/";
    }

    /**
     * Send over SMTP with XOAUTH2 (Gmail, Outlook / Microsoft 365).
     *
     * The SMTP server comes from the service; the mailbox is smtpuser. When the
     * mailer is not connected yet, sending fails with a message in ErrorInfo.
     *
     * @param array $mailerConfig the mailer preferences
     */
    protected function configureOAuth(array $mailerConfig)
    {
        $this->Mailer = "smtp";
        $this->SMTPAuth = true;
        $this->AuthType = 'XOAUTH2';
        $this->Username = $mailerConfig['smtpuser'];
        try {
            $service = OAuthFactory::service($mailerConfig);
            $smtp = OAuthFactory::smtpDefaults($service);
            $this->Host = $smtp['host'];
            $this->Port = $smtp['port'];
            $this->SMTPSecure = $smtp['secure'];
            if (empty($mailerConfig['smtpoauth_refreshtoken'])) {
                throw new \RuntimeException('The site mailer is not connected to a mailbox yet. Connect it in the mail preferences.');
            }
            $this->setOAuth(new OAuthTokenProvider([
                'provider' => OAuthFactory::create($mailerConfig),
                'userName' => $mailerConfig['smtpuser'],
                'clientId' => trim((string) $mailerConfig['smtpoauth_clientid']),
                'clientSecret' => trim((string) $mailerConfig['smtpoauth_secret']),
                'refreshToken' => $mailerConfig['smtpoauth_refreshtoken'],
            ], [OAuthTokenStore::class, 'save']));
        } catch (\Throwable $e) {
            // Keep the mailer usable; Send() reports the reason through ErrorInfo.
            $this->oauthError = 'OAuth: ' . $e->getMessage();
        }
    }

    /**
     * @var string why the OAuth mailer could not be configured
     */
    protected $oauthError = '';

    /**
     * Refuse to send when the OAuth mailer could not be configured.
     *
     * {@inheritdoc}
     */
    public function preSend()
    {
        if ($this->oauthError !== '') {
            $this->setError($this->oauthError);
            if ($this->exceptions) {
                throw new \PHPMailer\PHPMailer\Exception($this->oauthError);
            }
            return false;
        }
        return parent::preSend();
    }

    /**
     * Report why getting an OAuth access token failed instead of PHPMailer's
     * generic "SMTP connect() failed".
     *
     * {@inheritdoc}
     */
    public function postSend()
    {
        try {
            $sent = parent::postSend();
        } catch (\PHPMailer\PHPMailer\Exception $e) {
            $reason = $this->oauthTokenError();
            throw $reason !== '' ? new \PHPMailer\PHPMailer\Exception($reason, 0, $e) : $e;
        }
        if (!$sent && ($reason = $this->oauthTokenError()) !== '') {
            $this->ErrorInfo = $reason;
        }
        return $sent;
    }

    /**
     * @return string why the OAuth token provider could not get an access token
     */
    private function oauthTokenError(): string
    {
        $oauth = $this->getOAuth();
        return $oauth instanceof OAuthTokenProvider ? $oauth->getLastError() : '';
    }

    /**
     * Formats an address correctly.
     */
    public function AddrFormat($addr)
    {
        if (empty($addr[1])) {
            return $addr[0];
        }
        return sprintf('%s <%s>', '=?' . $this->CharSet . '?B?' . base64_encode($addr[1]) . '?=', $addr[0]);
    }

    // to be overidden by lang specific mail class, if needed
    public function encodeFromName($text)
    {
        return $text;
    }

    // to be overidden by lang specific mail class, if needed
    public function encodeSubject($text)
    {
        return $text;
    }

    // to be overidden by lang specific mail class, if needed
    public function encodeBody(&$text)
    {
        return $text;
    }
}

