<?php
/**
 * ImpressCMS settings for TCPDF
 *
 * TCPDF is a Composer package (tecnickcom/tcpdf). These settings replace the
 * configuration file of the package, so they have to be loaded before the
 * TCPDF class: libraries/tcpdf/tcpdf.php does that.
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		ICMS\PDF
 */

defined('ICMS_ROOT_PATH') or die('ImpressCMS root path not defined');

if (defined('K_TCPDF_EXTERNAL_CONFIG')) {
	// Settings already loaded (or replaced by a module)
	return;
}

/**
 * Where the font of a language (_PDF_LOCAL_FONT in language/<language>/global.php) is.
 *
 * A site can add fonts made with TCPDF's tools/tcpdf_addfont.php to
 * libraries/tcpdf/fonts; the fonts of the package are used too.
 *
 * @return array|null	the font family and the path of its definition file when the font
 *						is in libraries/tcpdf/fonts (null for a font of the package), or null
 *						when the language sets no font or the font does not exist
 */
function icms_pdf_local_font() {
	static $font = false;
	if ($font !== false) {
		return $font;
	}
	$font = null;
	$family = defined('_PDF_LOCAL_FONT') ? strtolower(trim((string) _PDF_LOCAL_FONT)) : '';
	if ($family === '' || !preg_match('/^[a-z0-9_]+$/', $family)) {
		return $font;
	}
	if (is_file(ICMS_PDF_LIB_PATH . '/fonts/' . $family . '.php')) {
		$font = array($family, ICMS_PDF_LIB_PATH . '/fonts/' . $family . '.php');
	} elseif (
		class_exists('Composer\InstalledVersions')
		&& \Composer\InstalledVersions::isInstalled('tecnickcom/tcpdf')
		&& is_file(\Composer\InstalledVersions::getInstallPath('tecnickcom/tcpdf') . '/fonts/' . $family . '.php')
	) {
		$font = array($family, null);
	}
	return $font;
}

// The TCPDF constructor loads PDF_FONT_NAME_MAIN, before a font from
// libraries/tcpdf/fonts can be added: only a font of the package can go here.
// include/pdf.php adds the site's font and uses it.
$icmsPdfFont = icms_pdf_local_font();
$icmsPdfFontFamily = ($icmsPdfFont === null || $icmsPdfFont[1] !== null) ? 'dejavusans' : $icmsPdfFont[0];
unset($icmsPdfFont);

// Do not load the configuration file of the package
define('K_TCPDF_EXTERNAL_CONFIG', true);

// The header logo is images/logo.gif of the site
define('K_PATH_IMAGES', ICMS_ROOT_PATH . '/images/');
define('K_PATH_CACHE', ICMS_CACHE_PATH . '/');
define('K_BLANK_IMAGE', '_blank.png');

define('PDF_PAGE_FORMAT', 'A4');
define('PDF_PAGE_ORIENTATION', 'P');
define('PDF_CREATOR', 'TCPDF');
define('PDF_AUTHOR', 'TCPDF');
define('PDF_HEADER_TITLE', 'TCPDF Example');
define('PDF_HEADER_STRING', "by Nicola Asuni - Tecnick.com\nwww.tcpdf.org");
define('PDF_HEADER_LOGO', 'logo.gif');
define('PDF_HEADER_LOGO_WIDTH', 30);
define('PDF_UNIT', 'mm');
define('PDF_MARGIN_HEADER', 5);
define('PDF_MARGIN_FOOTER', 10);
define('PDF_MARGIN_TOP', 27);
define('PDF_MARGIN_BOTTOM', 25);
define('PDF_MARGIN_LEFT', 15);
define('PDF_MARGIN_RIGHT', 15);
define('PDF_FONT_NAME_MAIN', $icmsPdfFontFamily);
define('PDF_FONT_SIZE_MAIN', 10);
define('PDF_FONT_NAME_DATA', $icmsPdfFontFamily);
define('PDF_FONT_SIZE_DATA', 8);
define('PDF_FONT_MONOSPACED', 'courier');
define('PDF_IMAGE_SCALE_RATIO', 1.25);
define('HEAD_MAGNIFICATION', 1.1);
define('K_CELL_HEIGHT_RATIO', 1.25);
define('K_TITLE_MAGNIFICATION', 1.3);
define('K_SMALL_RATIO', 2 / 3);
define('K_THAI_TOPCHARS', true);
define('K_TCPDF_CALLS_IN_HTML', false);
define('K_TCPDF_THROW_EXCEPTION_ERROR', false);
define('K_TIMEZONE', 'UTC');

unset($icmsPdfFontFamily);
