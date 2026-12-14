<?php
/**
 * Thrown when a patch step cannot continue; carries the Problem that explains why.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class PatchException extends \RuntimeException
{
    /** @var Problem */
    private $problem;

    /**
     * @param array<int, string|int> $params
     */
    public function __construct(string $code, array $params = [], ?\Throwable $previous = null)
    {
        $this->problem = new Problem($code, $params);
        parent::__construct($this->problem->describe(), 0, $previous);
    }

    public function problem(): Problem
    {
        return $this->problem;
    }
}
