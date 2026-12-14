<?php
/**
 * Read access to a staged patch zip.
 *
 * Entries are never extracted wholesale: each file is streamed to the path the
 * applier chooses, after its name has been checked.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class Package
{
    /** @var \ZipArchive */
    private $zip;

    /** @var array<string, array{index: int, size: int, dir: bool, symlink: bool}>|null */
    private $entries;

    /** @var string[] */
    private $duplicates = [];

    private function __construct(\ZipArchive $zip)
    {
        $this->zip = $zip;
    }

    /**
     * @throws PatchException with NOT_A_ZIP
     */
    public static function open(string $path): self
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new PatchException(Problem::NOT_A_ZIP);
        }

        $zip = new \ZipArchive();
        if (!is_file($path) || $zip->open($path) !== true) {
            throw new PatchException(Problem::NOT_A_ZIP);
        }

        return new self($zip);
    }

    /**
     * All entries by name, directories included (with their trailing slash removed).
     *
     * @return array<string, array{index: int, size: int, dir: bool, symlink: bool}>
     */
    public function entries(): array
    {
        if ($this->entries !== null) {
            return $this->entries;
        }

        $this->entries = [];
        for ($i = 0; $i < $this->zip->numFiles; $i++) {
            $stat = $this->zip->statIndex($i);
            if ($stat === false) {
                continue;
            }

            $name = (string) $stat['name'];
            $dir = substr($name, -1) === '/';
            if ($dir) {
                $name = substr($name, 0, -1);
            }

            $symlink = false;
            $system = 0;
            $attributes = 0;
            if ($this->zip->getExternalAttributesIndex($i, $system, $attributes) && $system === \ZipArchive::OPSYS_UNIX) {
                $symlink = (($attributes >> 16) & 0170000) === 0120000;
            }

            if (isset($this->entries[$name])) {
                $this->duplicates[] = $name;
            }

            $this->entries[$name] = ['index' => $i, 'size' => (int) $stat['size'], 'dir' => $dir, 'symlink' => $symlink];
        }

        return $this->entries;
    }

    /**
     * Names that occur more than once in the zip.
     *
     * @return string[]
     */
    public function duplicates(): array
    {
        $this->entries();

        return array_values(array_unique($this->duplicates));
    }

    public function has(string $name): bool
    {
        $entries = $this->entries();

        return isset($entries[$name]) && !$entries[$name]['dir'];
    }

    public function size(string $name): int
    {
        $entries = $this->entries();

        return isset($entries[$name]) ? $entries[$name]['size'] : 0;
    }

    /**
     * Content of a file entry, or null when there is none.
     */
    public function read(string $name): ?string
    {
        if (!$this->has($name)) {
            return null;
        }

        $content = $this->zip->getFromIndex($this->entries()[$name]['index']);

        return $content === false ? null : $content;
    }

    /**
     * Stream a file entry to $destination.
     *
     * @throws PatchException with IO_ERROR
     */
    public function copyTo(string $name, string $destination): void
    {
        if (!$this->has($name)) {
            throw new PatchException(Problem::MISSING_FILE, [$name]);
        }

        $in = $this->zip->getStream($this->zip->getNameIndex($this->entries()[$name]['index']));
        $out = @fopen($destination, 'wb');
        if ($in === false || $out === false) {
            if (is_resource($in)) {
                fclose($in);
            }
            throw new PatchException(Problem::IO_ERROR, [$destination]);
        }

        $copied = stream_copy_to_stream($in, $out);
        fclose($in);
        $closed = fclose($out);

        if ($copied === false || !$closed) {
            @unlink($destination);
            throw new PatchException(Problem::IO_ERROR, [$destination]);
        }
    }

    public function close(): void
    {
        $this->zip->close();
    }
}
