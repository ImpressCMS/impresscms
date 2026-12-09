<?php
/**
 * In-memory theme record store for tests.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Icms\Tests\Support;

use Icms\View\Theme\RecordStoreInterface;

final class ArrayRecordStore implements RecordStoreInterface
{
    /** @var array<string, array{version: string, last_update: int}> */
    public $records = [];

    /** @var bool */
    public $failSave = false;

    public function all()
    {
        return $this->records;
    }

    public function save($dirname, $version, $time)
    {
        if ($this->failSave) {
            return false;
        }
        $this->records[$dirname] = ['version' => (string) $version, 'last_update' => (int) $time];
        return true;
    }

    public function remove($dirname)
    {
        unset($this->records[$dirname]);
        return true;
    }
}
