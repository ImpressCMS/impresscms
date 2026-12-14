<?php
/**
 * Autoloader for the frozen copy of Icms\Patch that a recovery script loads
 * from <trust path>/var/patch/<run>/lib/, without the CMS or Composer.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'Icms\\Patch\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
