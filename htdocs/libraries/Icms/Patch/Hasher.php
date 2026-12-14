<?php
/**
 * Checksums as used in PATCH-MANIFEST.json.
 *
 * Text files are hashed with CRLF normalized to LF, so a file uploaded over
 * FTP in ASCII mode still matches; binary files are hashed as they are. Keep
 * in sync with the hashing in bin/build-package.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class Hasher
{
    /**
     * Git's own heuristic: text when there is no NUL byte in the first 8000 bytes.
     */
    public static function isText(string $content): bool
    {
        return strpos(substr($content, 0, 8000), "\0") === false;
    }

    public static function hash(string $content, bool $text): string
    {
        return hash('sha256', $text ? str_replace("\r\n", "\n", $content) : $content);
    }

    /**
     * Checksum of a file on disk, or null when it cannot be read.
     */
    public static function hashFile(string $path, bool $text): ?string
    {
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }

        if (!$text) {
            $hash = hash_file('sha256', $path);

            return $hash === false ? null : $hash;
        }

        $content = file_get_contents($path);

        return $content === false ? null : self::hash($content, true);
    }
}
