<?php
/**
 * Builds sites and patch zips in a temporary directory for the Icms\Patch tests.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Support;

use Icms\Patch\Hasher;

trait PatchFixture
{
    /** @var string */
    private $workDir;

    private function createWorkDir(): void
    {
        $this->workDir = str_replace('\\', '/', sys_get_temp_dir()) . '/icms-patch-test-' . bin2hex(random_bytes(6));
        mkdir($this->workDir . '/site', 0777, true);
        mkdir($this->workDir . '/trust', 0777, true);
    }

    private function removeWorkDir(): void
    {
        if ($this->workDir !== null && is_dir($this->workDir)) {
            \Icms\Patch\Staging::removeTree($this->workDir);
        }
    }

    private function siteRoot(): string
    {
        return $this->workDir . '/site';
    }

    /**
     * @param array<string, string> $files path => content
     */
    private function writeSite(array $files): void
    {
        foreach ($files as $path => $content) {
            $target = $this->siteRoot() . '/' . $path;
            if (!is_dir(dirname($target))) {
                mkdir(dirname($target), 0777, true);
            }
            file_put_contents($target, $content);
        }
    }

    /**
     * A manifest entry for a change from $before to $after (null: absent).
     *
     * @return array{sha256: ?string, from: ?string, text: bool}
     */
    private function entry(?string $before, ?string $after): array
    {
        $text = Hasher::isText((string) $before) && Hasher::isText((string) $after);

        return [
            'sha256' => $after === null ? null : Hasher::hash($after, $text),
            'from' => $before === null ? null : Hasher::hash($before, $text),
            'text' => $text,
        ];
    }

    /**
     * Build a patch zip.
     *
     * @param array<string, array{0: ?string, 1: ?string}> $changes path => [before, after]
     * @param array<string, mixed> $manifestOverrides
     * @param array<string, string> $extraEntries additional zip entries, name => content
     */
    private function buildPatch(array $changes, array $manifestOverrides = [], array $extraEntries = [], bool $withManifest = true): string
    {
        $files = [];
        $zipPath = $this->workDir . '/patch-' . bin2hex(random_bytes(4)) . '.zip';
        $zip = new \ZipArchive();
        $zip->open($zipPath, \ZipArchive::CREATE);

        foreach ($changes as $path => [$before, $after]) {
            $files[$path] = $this->entry($before, $after);
            if ($after !== null) {
                $zip->addFromString($path, $after);
            }
        }

        foreach ($extraEntries as $name => $content) {
            $zip->addFromString($name, $content);
        }

        if ($withManifest) {
            $manifest = array_replace([
                'format' => 1,
                'type' => 'patch',
                'created' => '2026-12-09T00:00:00Z',
                'from' => ['version' => 'ImpressCMS 2.1.0', 'build' => 130, 'dbversion' => 51, 'commit' => 'aaaaaaa'],
                'to' => ['version' => 'ImpressCMS 2.1.1', 'build' => 131, 'dbversion' => 52, 'commit' => 'bbbbbbb'],
                'files' => $files,
            ], $manifestOverrides);
            $zip->addFromString('PATCH-MANIFEST.json', (string) json_encode($manifest));
        }

        $zip->close();

        return $zipPath;
    }
}
