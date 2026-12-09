<?php
/**
 * Applies, re-applies and rolls back a run on the site files.
 *
 * prepare() writes the new content of every file next to its target under a
 * temporary name without a PHP extension, verifies it, and backs up every file
 * that will be replaced or deleted; no site file changes. swap() then renames
 * the temporary files over their targets (atomic per file) and deletes files,
 * so the window in which the site has a mix of versions is only the renames.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class Applier
{
    /** @var string */
    private $root;

    public function __construct(string $root)
    {
        $this->root = rtrim(str_replace('\\', '/', $root), '/');
    }

    /**
     * Write and verify all new content and make the backups; changes no site file.
     *
     * @throws PatchException when the plan is blocked or writing fails; the run then stays staged
     */
    public function prepare(Run $run, Package $package, Manifest $manifest, Plan $plan): void
    {
        $this->expectPhase($run, [Run::STAGED]);
        $this->write($run, $package, $manifest, $plan);
        $run->set('error', null);
        $run->setPhase(Run::PREPARED);
    }

    /**
     * Put the prepared files in place and delete the files the patch removes.
     *
     * @throws PatchException when a rename or delete fails; the run then stays in phase swapping
     */
    public function swap(Run $run): void
    {
        $this->expectPhase($run, [Run::PREPARED, Run::SWAPPING]);
        $this->keepRunning();
        $run->setPhase(Run::SWAPPING);

        foreach ((array) $run->get('pending', []) as $path => $temporary) {
            $source = $this->root . '/' . $temporary;
            $target = $this->root . '/' . $path;
            if (!is_file($source)) {
                continue;
            }
            if (!@rename($source, $target)) {
                $this->fail($run, $target);
            }
            $this->invalidate($target);
        }
        $run->set('pending', []);
        $run->save();

        foreach ((array) $run->get('delete', []) as $path) {
            $target = $this->root . '/' . $path;
            if (is_file($target)) {
                if (!@unlink($target)) {
                    $this->fail($run, $target);
                }
                $this->invalidate($target);
            }
            $this->removeEmptyDirectories(dirname($path));
        }

        clearstatcache();
        $run->set('error', null);
        $run->setPhase(Run::FILES_APPLIED);
    }

    /**
     * Inspect the site again and apply what is left: files already at their
     * target state are skipped. Used after a run stopped while swapping.
     *
     * @return Plan the plan used; when it is not applicable nothing was changed
     */
    public function reapply(Run $run, Package $package, Manifest $manifest, Inspector $inspector): Plan
    {
        $this->expectPhase($run, Run::FILE_ROLLBACK_PHASES);
        $this->removeTemporaryFiles($run);

        $plan = $inspector->inspect($manifest, $package);
        if (!$plan->isApplicable()) {
            return $plan;
        }

        $this->write($run, $package, $manifest, $plan);
        $run->setPhase(Run::PREPARED);
        $this->swap($run);

        return $plan;
    }

    /**
     * Restore every backed-up file, delete every file the run added and the
     * directories it created.
     */
    public function rollback(Run $run): void
    {
        $this->expectPhase($run, Run::FILE_ROLLBACK_PHASES);
        $this->keepRunning();
        $this->removeTemporaryFiles($run);

        $backup = $run->backupDir();
        $restored = [];
        if (is_dir($backup)) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($backup, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if (!$file->isFile()) {
                    continue;
                }
                $path = substr(str_replace('\\', '/', $file->getPathname()), strlen($backup) + 1);
                $target = $this->root . '/' . $path;
                $this->makeDirectory(dirname($path), $run, false);
                $temporary = $this->root . '/' . $this->temporaryName($run, $path);
                if (!@copy($file->getPathname(), $temporary) || !@rename($temporary, $target)) {
                    @unlink($temporary);
                    $this->fail($run, $target);
                }
                $this->invalidate($target);
                $restored[$path] = true;
            }
        }

        foreach ((array) $run->get('added', []) as $path) {
            $target = $this->root . '/' . $path;
            if (!isset($restored[$path]) && is_file($target)) {
                if (!@unlink($target)) {
                    $this->fail($run, $target);
                }
                $this->invalidate($target);
            }
            $this->removeEmptyDirectories(dirname($path));
        }

        $this->removeCreatedDirectories($run);
        clearstatcache();
        $run->set('pending', []);
        $run->set('error', null);
        $run->setPhase(Run::ROLLED_BACK);
    }

    /**
     * Drop a run that has not changed any site file yet.
     */
    public function discard(Run $run): void
    {
        $this->expectPhase($run, [Run::STAGED, Run::PREPARED]);
        $this->removeTemporaryFiles($run);
        $this->removeCreatedDirectories($run);
        $run->set('pending', []);
        $run->setPhase(Run::DISCARDED);
    }

    private function write(Run $run, Package $package, Manifest $manifest, Plan $plan): void
    {
        $blockers = $plan->blockers();
        if ($blockers !== []) {
            throw new PatchException($blockers[0]->code(), $blockers[0]->params());
        }

        try {
            $pending = [];
            foreach ($plan->writes() as $path) {
                $file = $manifest->file($path);
                if ($file === null || $file['sha256'] === null) {
                    throw new PatchException(Problem::MISSING_FILE, [$path]);
                }

                $this->makeDirectory(dirname($path), $run, true);
                $temporary = $this->temporaryName($run, $path);
                $pending[$path] = $temporary;
                $run->set('pending', $pending);

                $package->copyTo($path, $this->root . '/' . $temporary);
                if (Hasher::hashFile($this->root . '/' . $temporary, $file['text']) !== $file['sha256']) {
                    throw new PatchException(Problem::CORRUPT_FILE, [$path]);
                }
            }

            foreach (array_merge($plan->modify, $plan->delete) as $path) {
                $copy = $run->backupDir() . '/' . $path;
                if (is_file($copy)) {
                    // Re-applying: the first backup holds the original.
                    continue;
                }
                if (!is_dir(dirname($copy)) && !@mkdir(dirname($copy), 0700, true)) {
                    throw new PatchException(Problem::IO_ERROR, [dirname($copy)]);
                }
                if (!@copy($this->root . '/' . $path, $copy)) {
                    throw new PatchException(Problem::IO_ERROR, [$copy]);
                }
            }

            $run->set('added', array_values(array_unique(array_merge((array) $run->get('added', []), $plan->add))));
            $run->set('delete', $plan->delete);
            $run->save();
        } catch (\Throwable $e) {
            $this->removeTemporaryFiles($run);
            $this->removeCreatedDirectories($run);
            $problem = $e instanceof PatchException ? $e->problem() : new Problem(Problem::IO_ERROR, [$e->getMessage()]);
            $run->set('pending', []);
            $run->set('error', ['code' => $problem->code(), 'params' => $problem->params()]);
            $run->save();

            throw $e instanceof PatchException ? $e : new PatchException(Problem::IO_ERROR, [$e->getMessage()], $e);
        }
    }

    /**
     * Name for the new content of $path while it waits to be swapped in: hidden,
     * in the same directory (so rename() stays on one file system), and without
     * a .php extension so the web server never executes it.
     */
    private function temporaryName(Run $run, string $path): string
    {
        $directory = dirname($path);
        $name = '.icms-patch-' . substr(sha1($run->id() . '|' . $path), 0, 16) . '.tmp';

        return $directory === '.' ? $name : $directory . '/' . $name;
    }

    private function removeTemporaryFiles(Run $run): void
    {
        foreach ((array) $run->get('pending', []) as $temporary) {
            @unlink($this->root . '/' . $temporary);
        }
    }

    /**
     * Create a directory (relative to the root) and its parents, recording new ones in the run.
     */
    private function makeDirectory(string $relative, Run $run, bool $record): void
    {
        if ($relative === '.' || is_dir($this->root . '/' . $relative)) {
            return;
        }

        $this->makeDirectory(dirname($relative), $run, $record);
        if (!@mkdir($this->root . '/' . $relative, 0755) && !is_dir($this->root . '/' . $relative)) {
            throw new PatchException(Problem::NOT_WRITABLE, [$relative . '/']);
        }

        if ($record) {
            $created = (array) $run->get('createdDirs', []);
            $created[] = $relative;
            $run->set('createdDirs', array_values(array_unique($created)));
        }
    }

    private function removeCreatedDirectories(Run $run): void
    {
        $created = (array) $run->get('createdDirs', []);
        usort($created, static function (string $a, string $b): int {
            return substr_count($b, '/') <=> substr_count($a, '/');
        });

        foreach ($created as $relative) {
            $this->removeIfEmpty($relative);
        }
    }

    /**
     * Remove $relative and its parents while they are empty, never the root.
     */
    private function removeEmptyDirectories(string $relative): void
    {
        while ($relative !== '.' && $relative !== '' && $this->removeIfEmpty($relative)) {
            $relative = dirname($relative);
        }
    }

    private function removeIfEmpty(string $relative): bool
    {
        $directory = $this->root . '/' . $relative;
        if (!is_dir($directory)) {
            return true;
        }

        $entries = @scandir($directory);
        if ($entries === false || count($entries) > 2) {
            return false;
        }

        return @rmdir($directory);
    }

    private function invalidate(string $file): void
    {
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
    }

    private function keepRunning(): void
    {
        ignore_user_abort(true);
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
    }

    /**
     * @param string[] $phases
     */
    private function expectPhase(Run $run, array $phases): void
    {
        if (!in_array($run->phase(), $phases, true)) {
            throw new PatchException(Problem::WRONG_PHASE, [$run->phase()]);
        }
    }

    /**
     * @return never
     */
    private function fail(Run $run, string $target): void
    {
        $run->set('error', ['code' => Problem::IO_ERROR, 'params' => [$target]]);
        $run->save();

        throw new PatchException(Problem::IO_ERROR, [$target]);
    }
}
