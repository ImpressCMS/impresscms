<?php
/**
 * Compares a validated manifest with the files on the site.
 *
 * A file matching its source hash (or absent when it is new) is applied; a
 * file already at its target hash (or already deleted) is skipped; anything
 * else is locally modified and blocks the whole patch.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class Inspector
{
    /** @var string */
    private $root;

    /** @var string|null */
    private $backupRoot;

    /**
     * @param string $root the web root the patch applies to
     * @param string|null $backupRoot where backups go, for the disk space check
     */
    public function __construct(string $root, ?string $backupRoot = null)
    {
        $this->root = rtrim(str_replace('\\', '/', $root), '/');
        $this->backupRoot = $backupRoot;
    }

    public function inspect(Manifest $manifest, ?Package $package = null): Plan
    {
        $plan = new Plan();
        $newBytes = 0;
        $backupBytes = 0;

        foreach ($manifest->files() as $path => $file) {
            $target = $this->root . '/' . $path;
            $exists = file_exists($target) || is_link($target);

            if ($exists && (is_dir($target) || is_link($target))) {
                $plan->modified[] = $path;
                continue;
            }

            if (!$exists) {
                if ($file['sha256'] === null) {
                    $plan->skip[] = $path;
                } elseif ($file['from'] === null) {
                    $plan->add[] = $path;
                    $newBytes += $package !== null ? $package->size($path) : 0;
                } else {
                    $plan->modified[] = $path;
                }
                continue;
            }

            $hash = Hasher::hashFile($target, $file['text']);
            if ($hash !== null && $file['sha256'] !== null && $hash === $file['sha256']) {
                $plan->skip[] = $path;
            } elseif ($hash !== null && $file['from'] !== null && $hash === $file['from']) {
                $backupBytes += (int) filesize($target);
                if ($file['sha256'] === null) {
                    $plan->delete[] = $path;
                } else {
                    $plan->modify[] = $path;
                    $newBytes += $package !== null ? $package->size($path) : 0;
                }
            } else {
                $plan->modified[] = $path;
            }
        }

        $this->checkWritable($plan);
        $this->checkSpace($plan, $this->root, $newBytes);
        if ($this->backupRoot !== null) {
            $this->checkSpace($plan, $this->backupRoot, $backupBytes);
        }

        return $plan;
    }

    private function checkWritable(Plan $plan): void
    {
        $unwritable = [];

        foreach (array_merge($plan->modify, $plan->delete) as $path) {
            $target = $this->root . '/' . $path;
            if (!is_writable($target)) {
                $unwritable[$path] = true;
            }
            $directory = dirname($path);
            if (!is_writable(dirname($target))) {
                $unwritable[$directory === '.' ? '/' : $directory . '/'] = true;
            }
        }

        foreach ($plan->add as $path) {
            // The deepest existing directory must be writable, and nothing on the way may be a file.
            $relative = dirname($path);
            while ($relative !== '.' && !file_exists($this->root . '/' . $relative)) {
                $relative = dirname($relative);
            }
            $existing = $relative === '.' ? $this->root : $this->root . '/' . $relative;
            if (!is_dir($existing) || !is_writable($existing)) {
                $unwritable[$relative === '.' ? '/' : $relative . '/'] = true;
            }
        }

        $plan->unwritable = array_keys($unwritable);
        sort($plan->unwritable);
    }

    private function checkSpace(Plan $plan, string $directory, int $needed): void
    {
        if ($needed === 0 || !function_exists('disk_free_space')) {
            return;
        }

        $free = @disk_free_space(is_dir($directory) ? $directory : dirname($directory));
        if ($free !== false && $free < $needed * 1.1 + 1048576) {
            $plan->problems[] = new Problem(Problem::DISK_SPACE, [$directory]);
        }
    }
}
