<?php
/**
 * Persists the OAuth2 refresh token of the mailer.
 *
 * @copyright	The ImpressCMS Project - www.impresscms.org
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @category	ICMS
 * @package		Messaging
 * @subpackage	OAuth
 */

namespace Icms\Messaging\OAuth\Token;

use Icms\Db\Criteria\Compo;
use Icms\Db\Criteria\Item;

/**
 * Reads and writes the smtpoauth_refreshtoken mailer preference.
 */
class Store
{
	const CONFIG_NAME = 'smtpoauth_refreshtoken';

	/**
	 * Save (or, with an empty string, clear) the refresh token.
	 *
	 * The value is written as-is: tokens must not pass through the input
	 * filters of setConfValueForInput(), which could alter them.
	 *
	 * @return bool whether the token was saved
	 */
	public static function save(string $refreshToken): bool
	{
		$handler = \icms::handler('icms_config');
		$criteria = new Compo(new Item('conf_modid', 0));
		$criteria->add(new Item('conf_catid', ICMS_CONF_MAILER));
		$criteria->add(new Item('conf_name', self::CONFIG_NAME));
		$items = $handler->getConfigs($criteria);
		if (empty($items)) {
			return false;
		}
		$item = reset($items);
		$item->setVar('conf_value', $refreshToken);
		if (!$handler->insertConfig($item)) {
			return false;
		}
		if (isset($GLOBALS['icmsConfigMailer']) && is_array($GLOBALS['icmsConfigMailer'])) {
			$GLOBALS['icmsConfigMailer'][self::CONFIG_NAME] = $refreshToken;
		}
		return true;
	}
}
