<?php
/**
 * Which paths a patch may contain.
 *
 * Paths are relative to the web root and use forward slashes, as in a zip.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class PathPolicy
{
    /** Files in the zip root that describe the package and are never applied. */
    public const METADATA = ['PATCH-MANIFEST.json', 'DELETED-FILES.txt'];

    /**
     * A relative path without traversal, drive letters, backslashes or control characters.
     */
    public static function isSafe(string $path): bool
    {
        if ($path === '' || $path[0] === '/' || strpbrk($path, "\\:") !== false || preg_match('/[\x00-\x1f\x7f]/', $path)) {
            return false;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }

        return true;
    }

    /**
     * The installer, the site configuration and the Composer files are never patched.
     */
    public static function isForbidden(string $path): bool
    {
        $lower = strtolower($path);

        return $lower === 'mainfile.php'
            || $lower === 'install'
            || strpos($lower, 'install/') === 0
            || $lower === 'composer.json'
            || $lower === 'composer.lock';
    }
}
