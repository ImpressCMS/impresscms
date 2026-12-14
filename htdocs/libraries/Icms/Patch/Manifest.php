<?php
/**
 * PATCH-MANIFEST.json, as written by bin/build-package --from.
 *
 * Per file, `sha256` is the content after the patch (null: the file is
 * deleted) and `from` the content before it (null: the file is new).
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class Manifest
{
    public const FILE_NAME = 'PATCH-MANIFEST.json';
    public const FORMAT = 1;

    /** @var string */
    private $type;

    /** @var string */
    private $created;

    /** @var array{version: ?string, build: int, dbversion: ?int, commit: ?string} */
    private $from;

    /** @var array{version: ?string, build: int, dbversion: ?int, commit: ?string} */
    private $to;

    /** @var array<string, array{sha256: ?string, from: ?string, text: bool}> */
    private $files;

    /**
     * @param array{version: ?string, build: int, dbversion: ?int, commit: ?string} $from
     * @param array{version: ?string, build: int, dbversion: ?int, commit: ?string} $to
     * @param array<string, array{sha256: ?string, from: ?string, text: bool}> $files
     */
    private function __construct(string $type, string $created, array $from, array $to, array $files)
    {
        $this->type = $type;
        $this->created = $created;
        $this->from = $from;
        $this->to = $to;
        $this->files = $files;
    }

    /**
     * @throws PatchException with BAD_MANIFEST or UNKNOWN_FORMAT
     */
    public static function fromJson(string $json): self
    {
        $data = json_decode($json, true);
        if (!is_array($data)) {
            throw new PatchException(Problem::BAD_MANIFEST, ['not valid JSON']);
        }

        $format = $data['format'] ?? null;
        if ($format !== self::FORMAT) {
            throw new PatchException(Problem::UNKNOWN_FORMAT, [is_scalar($format) ? (string) $format : gettype($format)]);
        }

        if (!isset($data['type']) || !is_string($data['type'])) {
            throw new PatchException(Problem::BAD_MANIFEST, ['type']);
        }

        $from = self::revision($data, 'from');
        $to = self::revision($data, 'to');

        if (!isset($data['files']) || !is_array($data['files'])) {
            throw new PatchException(Problem::BAD_MANIFEST, ['files']);
        }

        $files = [];
        foreach ($data['files'] as $path => $entry) {
            $path = (string) $path;
            if (!is_array($entry) || !array_key_exists('sha256', $entry) || !array_key_exists('from', $entry) || !isset($entry['text']) || !is_bool($entry['text'])) {
                throw new PatchException(Problem::BAD_MANIFEST, ["files.{$path}"]);
            }

            $target = $entry['sha256'];
            $source = $entry['from'];
            if (!self::isHashOrNull($target) || !self::isHashOrNull($source) || ($target === null && $source === null)) {
                throw new PatchException(Problem::BAD_MANIFEST, ["files.{$path}"]);
            }

            $files[$path] = ['sha256' => $target, 'from' => $source, 'text' => $entry['text']];
        }

        return new self($data['type'], isset($data['created']) && is_string($data['created']) ? $data['created'] : '', $from, $to, $files);
    }

    public function type(): string
    {
        return $this->type;
    }

    public function created(): string
    {
        return $this->created;
    }

    /**
     * @return array{version: ?string, build: int, dbversion: ?int, commit: ?string}
     */
    public function from(): array
    {
        return $this->from;
    }

    /**
     * @return array{version: ?string, build: int, dbversion: ?int, commit: ?string}
     */
    public function to(): array
    {
        return $this->to;
    }

    /**
     * @return array<string, array{sha256: ?string, from: ?string, text: bool}>
     */
    public function files(): array
    {
        return $this->files;
    }

    /**
     * @return array{sha256: ?string, from: ?string, text: bool}|null
     */
    public function file(string $path): ?array
    {
        return $this->files[$path] ?? null;
    }

    /**
     * @param array<string, mixed> $data
     * @return array{version: ?string, build: int, dbversion: ?int, commit: ?string}
     */
    private static function revision(array $data, string $key): array
    {
        $revision = $data[$key] ?? null;
        if (!is_array($revision) || !isset($revision['build']) || !is_int($revision['build'])) {
            throw new PatchException(Problem::BAD_MANIFEST, ["{$key}.build"]);
        }

        return [
            'version' => isset($revision['version']) && is_string($revision['version']) ? $revision['version'] : null,
            'build' => $revision['build'],
            'dbversion' => isset($revision['dbversion']) && is_int($revision['dbversion']) ? $revision['dbversion'] : null,
            'commit' => isset($revision['commit']) && is_string($revision['commit']) ? $revision['commit'] : null,
        ];
    }

    /**
     * @param mixed $value
     */
    private static function isHashOrNull($value): bool
    {
        return $value === null || (is_string($value) && preg_match('/^[0-9a-f]{64}$/', $value) === 1);
    }
}
