<?php
/**
 * The staging area in the trust path (<trust path>/var/patch/).
 *
 * This is the seam between where a patch comes from and how it is applied: a
 * source only stages a zip here; validating, inspecting, applying and
 * recovering read the patch from staging and nowhere else.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class Staging
{
    /** @var string */
    private $base;

    public function __construct(string $base)
    {
        $this->base = rtrim(str_replace('\\', '/', $base), '/');
    }

    public static function forTrustPath(string $trustPath): self
    {
        return new self(rtrim(str_replace('\\', '/', $trustPath), '/') . '/var/patch');
    }

    public function base(): string
    {
        return $this->base;
    }

    /**
     * Whether runs can be stored: the staging directory exists or can be created, and is writable.
     */
    public function isUsable(): bool
    {
        try {
            $this->ensure();
        } catch (PatchException $e) {
            return false;
        }

        return is_writable($this->base);
    }

    /**
     * The run that has not reached a final phase, if any.
     */
    public function activeRun(): ?Run
    {
        // A run is only staged when no other run is active, so only the latest one can be.
        $run = $this->latestRun();

        return $run !== null && !$run->isFinal() ? $run : null;
    }

    /**
     * The most recent run, final or not.
     */
    public function latestRun(): ?Run
    {
        $ids = $this->runIds();
        while ($ids !== []) {
            try {
                return Run::load($this->base . '/' . array_pop($ids));
            } catch (PatchException $e) {
                // An unreadable run is skipped; it can only be cleaned up by hand.
            }
        }

        return null;
    }

    public function run(string $id): ?Run
    {
        if (!preg_match('/^[0-9]{14}-[0-9a-f]{8}$/', $id) || !is_file("{$this->base}/{$id}/state.json")) {
            return null;
        }

        return Run::load("{$this->base}/{$id}");
    }

    /**
     * Stage a zip as a new run.
     *
     * @param string $file the zip to stage
     * @param string $source where it came from, e.g. "upload"
     * @param bool $uploaded true for a file from $_FILES, moved with move_uploaded_file()
     * @throws PatchException with RUN_ACTIVE or IO_ERROR
     */
    public function stage(string $file, string $source, bool $uploaded = false): Run
    {
        $this->ensure();

        $lock = @fopen("{$this->base}/.lock", 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            throw new PatchException(Problem::IO_ERROR, ["{$this->base}/.lock"]);
        }

        try {
            $active = $this->activeRun();
            if ($active !== null) {
                throw new PatchException(Problem::RUN_ACTIVE, [$active->id()]);
            }

            $id = gmdate('YmdHis') . '-' . bin2hex(random_bytes(4));
            $dir = "{$this->base}/{$id}";
            if (!@mkdir($dir, 0700, true)) {
                throw new PatchException(Problem::IO_ERROR, [$dir]);
            }

            $moved = $uploaded ? @move_uploaded_file($file, "{$dir}/patch.zip") : @copy($file, "{$dir}/patch.zip");
            if (!$moved) {
                self::removeTree($dir);
                throw new PatchException(Problem::IO_ERROR, ["{$dir}/patch.zip"]);
            }

            return Run::create($dir, $id, ['source' => $source]);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * Remove what a finished run no longer needs: the zip and the frozen library.
     * state.json and backup/ stay for manual recovery.
     */
    public function cleanup(Run $run): void
    {
        @unlink($run->zipPath());
        self::removeTree($run->libDir());
    }

    /**
     * Remove a directory tree.
     */
    public static function removeTree(string $path): void
    {
        if (is_dir($path) && !is_link($path)) {
            foreach (new \FilesystemIterator($path, \FilesystemIterator::SKIP_DOTS) as $item) {
                self::removeTree($item->getPathname());
            }
            @rmdir($path);
        } elseif (file_exists($path) || is_link($path)) {
            @unlink($path);
        }
    }

    /**
     * @return string[] run ids, oldest first
     */
    private function runIds(): array
    {
        if (!is_dir($this->base)) {
            return [];
        }

        $ids = [];
        foreach (new \FilesystemIterator($this->base, \FilesystemIterator::SKIP_DOTS) as $item) {
            if ($item->isDir() && preg_match('/^[0-9]{14}-[0-9a-f]{8}$/', $item->getFilename()) && is_file($item->getPathname() . '/state.json')) {
                $ids[] = $item->getFilename();
            }
        }
        sort($ids, SORT_STRING);

        return $ids;
    }

    private function ensure(): void
    {
        if (!is_dir($this->base) && !@mkdir($this->base, 0700, true)) {
            throw new PatchException(Problem::IO_ERROR, [$this->base]);
        }

        if (!is_file("{$this->base}/.htaccess")) {
            @file_put_contents("{$this->base}/.htaccess", "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\n");
        }
    }
}
