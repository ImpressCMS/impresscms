<?php
/**
 * The temporary recovery script of a run.
 *
 * Each run gets its own script in the web root, with a random name and a
 * random token, generated from recovery-script.txt of the code that runs the
 * patch. Only the token's hash is stored. The script works for LIFETIME
 * seconds after it is installed and is removed when the run ends.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class Recovery
{
    /** Two hours: an update normally takes minutes, and a shorter window limits exposure. */
    public const LIFETIME = 7200;

    /**
     * Freeze this library into the run, write the recovery script into the web
     * root and start the expiry clock.
     *
     * @return string the token; shown once to the administrator, never stored
     * @throws PatchException with IO_ERROR
     */
    public static function install(Run $run, string $root, ?int $now = null): string
    {
        $root = rtrim(str_replace('\\', '/', $root), '/');
        $lib = $run->libDir();
        if (!is_dir($lib) && !@mkdir($lib, 0700, true)) {
            throw new PatchException(Problem::IO_ERROR, [$lib]);
        }
        foreach (glob(__DIR__ . '/*.php') ?: [] as $file) {
            if (!@copy($file, $lib . '/' . basename($file))) {
                throw new PatchException(Problem::IO_ERROR, [$lib . '/' . basename($file)]);
            }
        }

        $template = @file_get_contents(__DIR__ . '/recovery-script.txt');
        if ($template === false) {
            throw new PatchException(Problem::IO_ERROR, [__DIR__ . '/recovery-script.txt']);
        }

        $name = 'patch-recovery-' . bin2hex(random_bytes(8)) . '.php';
        $token = bin2hex(random_bytes(16));

        $temporary = $root . '/.icms-patch-recovery-' . $run->id() . '.tmp';
        if (@file_put_contents($temporary, str_replace('{{RUN_ID}}', $run->id(), $template)) === false || !@rename($temporary, $root . '/' . $name)) {
            @unlink($temporary);
            throw new PatchException(Problem::NOT_WRITABLE, ['/']);
        }

        $run->set('recovery', ['file' => $name, 'tokenHash' => hash('sha256', $token), 'removed' => false]);
        $run->set('expires', ($now ?? time()) + self::LIFETIME);
        $run->save();

        return $token;
    }

    /**
     * File name of the run's recovery script, or null when it has none.
     */
    public static function fileName(Run $run): ?string
    {
        $recovery = $run->get('recovery');

        return is_array($recovery) && isset($recovery['file']) ? (string) $recovery['file'] : null;
    }

    /**
     * Whether the script was installed and could not be removed yet.
     */
    public static function isLeftOver(Run $run, string $root): bool
    {
        $name = self::fileName($run);

        return $name !== null && is_file(rtrim($root, '/\\') . '/' . $name) && ($run->isFinal() || $run->isExpired());
    }

    /**
     * Delete the run's recovery script.
     *
     * @return bool false when the script still exists
     */
    public static function remove(Run $run, string $root): bool
    {
        $name = self::fileName($run);
        if ($name === null) {
            return true;
        }

        $file = rtrim(str_replace('\\', '/', $root), '/') . '/' . $name;
        $removed = !is_file($file) || @unlink($file);

        $recovery = (array) $run->get('recovery');
        $recovery['removed'] = $removed;
        $run->set('recovery', $recovery);
        $run->save();

        return $removed;
    }

    public static function checkToken(Run $run, string $token): bool
    {
        $recovery = $run->get('recovery');
        if (!is_array($recovery) || !isset($recovery['tokenHash']) || $token === '') {
            return false;
        }

        return hash_equals((string) $recovery['tokenHash'], hash('sha256', $token));
    }
}
