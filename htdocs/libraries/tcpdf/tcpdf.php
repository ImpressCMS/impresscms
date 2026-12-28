<?php
/**
 * Loads TCPDF with the ImpressCMS settings
 *
 * TCPDF is a Composer package (tecnickcom/tcpdf) and is autoloaded. Include
 * this file (ICMS_PDF_LIB_PATH . '/tcpdf.php') before you use the TCPDF class,
 * so it uses the settings in config/tcpdf_config.php instead of those of the
 * package.
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		ICMS\PDF
 */

defined('ICMS_ROOT_PATH') or die('ImpressCMS root path not defined');

require_once __DIR__ . '/config/tcpdf_config.php';
class_exists('TCPDF');
