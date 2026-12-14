<?php
/**
 * What applying a patch to the site would do, and what stands in its way.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class Plan
{
    /** @var string[] files the patch adds */
    public $add = [];

    /** @var string[] files the patch replaces */
    public $modify = [];

    /** @var string[] files the patch deletes */
    public $delete = [];

    /** @var string[] files that already have their target state */
    public $skip = [];

    /** @var string[] files in neither their source nor their target state */
    public $modified = [];

    /** @var string[] paths PHP cannot write */
    public $unwritable = [];

    /** @var Problem[] other reasons the patch cannot be applied */
    public $problems = [];

    /**
     * Files whose new content has to be written.
     *
     * @return string[]
     */
    public function writes(): array
    {
        return array_merge($this->add, $this->modify);
    }

    /**
     * Every problem that blocks applying, including the per-file ones.
     *
     * @return Problem[]
     */
    public function blockers(): array
    {
        $blockers = [];
        foreach ($this->modified as $path) {
            $blockers[] = new Problem(Problem::LOCALLY_MODIFIED, [$path]);
        }
        foreach ($this->unwritable as $path) {
            $blockers[] = new Problem(Problem::NOT_WRITABLE, [$path]);
        }

        return array_merge($blockers, $this->problems);
    }

    public function isApplicable(): bool
    {
        return $this->blockers() === [];
    }

    /**
     * @return array<string, string[]>
     */
    public function toArray(): array
    {
        return [
            'add' => $this->add,
            'modify' => $this->modify,
            'delete' => $this->delete,
            'skip' => $this->skip,
            'modified' => $this->modified,
            'unwritable' => $this->unwritable,
        ];
    }
}
