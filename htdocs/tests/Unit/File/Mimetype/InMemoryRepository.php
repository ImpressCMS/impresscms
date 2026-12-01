<?php
/**
 * In-memory mimetype repository for tests.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace File\Mimetype;

use Icms\File\Mimetype\RepositoryInterface;

final class InMemoryRepository implements RepositoryInterface
{
    /** @var array<int, array> */
    public $registry = [];

    /** @var array<string, int> */
    public $modules = [];

    /** @var array<int, array<string, array>> */
    public $contexts = [];

    /** @var array<int, array{0: int, 1: string, 2: int, 3: int}> [mid, permission, group, id] */
    public $permissions = [];

    public function addEntry(int $id, string $extension, string $types, string $category = 'other'): void
    {
        $this->registry[] = [
            'id' => $id,
            'extension' => $extension,
            'types' => preg_split('/\s+/', $types),
            'name' => strtoupper($extension),
            'category' => $category,
        ];
    }

    public function addContext(int $mid, string $name, string $source = 'module', bool $orphaned = false, string $title = ''): void
    {
        $this->contexts[$mid][$name] = [
            'id' => count($this->contexts[$mid] ?? []) + 1,
            'name' => $name,
            'title' => $title,
            'source' => $source,
            'orphaned' => $orphaned,
        ];
    }

    public function grant(int $mid, string $context, int $group, int $id): void
    {
        $this->permissions[] = [$mid, 'mime:' . $context, $group, $id];
    }

    public function getRegistry(): array
    {
        return $this->registry;
    }

    public function getModuleId(string $dirname): ?int
    {
        return $this->modules[$dirname] ?? null;
    }

    public function getContexts(int $mid): array
    {
        return $this->contexts[$mid] ?? [];
    }

    public function getPermittedIds(int $mid, string $permissionName, array $groups): array
    {
        $ids = [];
        foreach ($this->permissions as [$pmid, $pname, $pgroup, $pid]) {
            if ($pmid === $mid && $pname === $permissionName && in_array($pgroup, $groups, true)) {
                $ids[] = $pid;
            }
        }
        return array_values(array_unique($ids));
    }
}
