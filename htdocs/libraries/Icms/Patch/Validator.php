<?php
/**
 * Checks a staged package before anything on the site is touched: safe entry
 * names, a valid manifest of a patch, no forbidden paths, zip and manifest in
 * agreement, intact files, and a patch made for the installed build.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class Validator
{
    /** @var Manifest|null */
    private $manifest;

    /**
     * The manifest read by the last validate() call, when it could be read.
     */
    public function manifest(): ?Manifest
    {
        return $this->manifest;
    }

    /**
     * @return Problem[] empty when the package may be inspected against the site
     */
    public function validate(Package $package, int $installedBuild): array
    {
        $this->manifest = null;
        $problems = [];

        foreach ($package->entries() as $name => $entry) {
            if (!PathPolicy::isSafe($name)) {
                $problems[] = new Problem(Problem::UNSAFE_PATH, [$name]);
            } elseif ($entry['symlink']) {
                $problems[] = new Problem(Problem::SYMLINK, [$name]);
            } elseif (!$entry['dir'] && PathPolicy::isForbidden($name)) {
                $problems[] = new Problem(Problem::FORBIDDEN_PATH, [$name]);
            }
        }

        foreach ($package->duplicates() as $name) {
            $problems[] = new Problem(Problem::UNSAFE_PATH, [$name]);
        }

        $json = $package->read(Manifest::FILE_NAME);
        if ($json === null) {
            $problems[] = new Problem(Problem::NOT_A_PATCH);

            return $problems;
        }

        try {
            $manifest = Manifest::fromJson($json);
        } catch (PatchException $e) {
            $problems[] = $e->problem();

            return $problems;
        }

        if ($manifest->type() !== 'patch') {
            $problems[] = new Problem(Problem::NOT_A_PATCH);

            return $problems;
        }

        $this->manifest = $manifest;

        foreach ($manifest->files() as $path => $file) {
            if (!PathPolicy::isSafe($path) || in_array($path, PathPolicy::METADATA, true)) {
                $problems[] = new Problem(Problem::UNSAFE_PATH, [$path]);
                continue;
            }

            if (PathPolicy::isForbidden($path)) {
                $problems[] = new Problem(Problem::FORBIDDEN_PATH, [$path]);
                continue;
            }

            if ($file['sha256'] === null) {
                continue;
            }

            $content = $package->read($path);
            if ($content === null) {
                $problems[] = new Problem(Problem::MISSING_FILE, [$path]);
            } elseif (Hasher::hash($content, $file['text']) !== $file['sha256']) {
                $problems[] = new Problem(Problem::CORRUPT_FILE, [$path]);
            }
        }

        foreach ($package->entries() as $name => $entry) {
            if ($entry['dir'] || in_array($name, PathPolicy::METADATA, true)) {
                continue;
            }

            $file = $manifest->file($name);
            if ($file === null || $file['sha256'] === null) {
                $problems[] = new Problem(Problem::UNLISTED_FILE, [$name]);
            }
        }

        $from = $manifest->from();
        $to = $manifest->to();

        if ($to['build'] < $installedBuild) {
            $problems[] = new Problem(Problem::DOWNGRADE, [$installedBuild, $to['build']]);
        } elseif ($from['build'] !== $installedBuild) {
            $problems[] = new Problem(Problem::WRONG_VERSION, [$installedBuild, $from['build'], (string) $from['version']]);
        }

        return $problems;
    }
}
