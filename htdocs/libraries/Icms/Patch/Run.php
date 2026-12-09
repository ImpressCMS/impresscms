<?php
/**
 * One attempt to apply one patch: a directory in the staging area with the
 * zip, the run state (state.json), the backups and a frozen copy of this
 * library for the recovery script.
 *
 * state.json carries its own format number. Code that reads it, including a
 * newer version of the recovery script or of the finish step, must keep
 * reading every earlier format.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class Run
{
    public const STATE_FORMAT = 1;

    public const STAGED = 'staged';
    public const PREPARED = 'prepared';
    public const SWAPPING = 'swapping';
    public const FILES_APPLIED = 'files-applied';
    public const DB_UPDATING = 'db-updating';
    public const DONE = 'done';
    public const DISCARDED = 'discarded';
    public const ROLLED_BACK = 'rolled-back';

    public const FINAL_PHASES = [self::DONE, self::DISCARDED, self::ROLLED_BACK];

    /** Phases in which the site files may differ from both the old and the new version. */
    public const FILE_ROLLBACK_PHASES = [self::PREPARED, self::SWAPPING, self::FILES_APPLIED];

    /** @var string */
    private $dir;

    /** @var array<string, mixed> */
    private $state;

    /**
     * @param array<string, mixed> $state
     */
    private function __construct(string $dir, array $state)
    {
        $this->dir = rtrim(str_replace('\\', '/', $dir), '/');
        $this->state = $state;
    }

    /**
     * @param array<string, mixed> $state initial values (source, manifest summary, ...)
     */
    public static function create(string $dir, string $id, array $state = []): self
    {
        if (!is_dir($dir) && !@mkdir($dir, 0700, true)) {
            throw new PatchException(Problem::IO_ERROR, [$dir]);
        }

        $now = time();
        $run = new self($dir, array_merge($state, [
            'format' => self::STATE_FORMAT,
            'id' => $id,
            'created' => $now,
            'phase' => self::STAGED,
            'phases' => [self::STAGED => $now],
            'expires' => null,
            'recovery' => null,
            'pending' => [],
            'added' => [],
            'delete' => [],
            'createdDirs' => [],
            'siteClosedBefore' => null,
            'error' => null,
        ]));
        $run->save();

        return $run;
    }

    public static function load(string $dir): self
    {
        $json = @file_get_contents(rtrim($dir, '/\\') . '/state.json');
        $state = $json === false ? null : json_decode($json, true);
        if (!is_array($state) || !isset($state['format'], $state['id'], $state['phase'])) {
            throw new PatchException(Problem::IO_ERROR, [rtrim($dir, '/\\') . '/state.json']);
        }

        return new self($dir, $state);
    }

    public function id(): string
    {
        return (string) $this->state['id'];
    }

    public function dir(): string
    {
        return $this->dir;
    }

    public function zipPath(): string
    {
        return $this->dir . '/patch.zip';
    }

    public function backupDir(): string
    {
        return $this->dir . '/backup';
    }

    public function libDir(): string
    {
        return $this->dir . '/lib';
    }

    public function phase(): string
    {
        return (string) $this->state['phase'];
    }

    public function isFinal(): bool
    {
        return in_array($this->phase(), self::FINAL_PHASES, true);
    }

    public function isExpired(?int $now = null): bool
    {
        $expires = $this->state['expires'] ?? null;

        return $expires !== null && ($now ?? time()) > (int) $expires;
    }

    public function setPhase(string $phase): void
    {
        $this->state['phase'] = $phase;
        $this->state['phases'][$phase] = time();
        $this->save();
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        return array_key_exists($key, $this->state) ? $this->state[$key] : $default;
    }

    /**
     * @param mixed $value
     */
    public function set(string $key, $value): void
    {
        $this->state[$key] = $value;
    }

    /**
     * Write state.json atomically.
     */
    public function save(): void
    {
        $file = $this->dir . '/state.json';
        $temporary = $file . '.tmp';
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($json === false || @file_put_contents($temporary, $json . "\n", LOCK_EX) === false || !@rename($temporary, $file)) {
            @unlink($temporary);
            throw new PatchException(Problem::IO_ERROR, [$file]);
        }
    }
}
