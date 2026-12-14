<?php
/**
 * A reason why a patch cannot be staged, applied or recovered.
 *
 * The code is stable and machine-readable; the admin area turns it into a
 * translated message (language constant _AM_PATCH_ERR_<CODE>), the recovery
 * script into an English one.
 *
 * This class, like everything in Icms\Patch, uses nothing but PHP itself: the
 * recovery script loads it without the CMS.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class Problem
{
    public const NOT_A_ZIP = 'not_a_zip';
    public const UNSAFE_PATH = 'unsafe_path';
    public const SYMLINK = 'symlink';
    public const NOT_A_PATCH = 'not_a_patch';
    public const BAD_MANIFEST = 'bad_manifest';
    public const UNKNOWN_FORMAT = 'unknown_format';
    public const FORBIDDEN_PATH = 'forbidden_path';
    public const UNLISTED_FILE = 'unlisted_file';
    public const MISSING_FILE = 'missing_file';
    public const CORRUPT_FILE = 'corrupt_file';
    public const DOWNGRADE = 'downgrade';
    public const WRONG_VERSION = 'wrong_version';
    public const RUN_ACTIVE = 'run_active';
    public const LOCALLY_MODIFIED = 'locally_modified';
    public const NOT_WRITABLE = 'not_writable';
    public const DISK_SPACE = 'disk_space';
    public const WRONG_PHASE = 'wrong_phase';
    public const IO_ERROR = 'io_error';

    /** @var string */
    private $code;

    /** @var array<int, string|int> */
    private $params;

    /**
     * @param array<int, string|int> $params values for the message placeholders, in order
     */
    public function __construct(string $code, array $params = [])
    {
        $this->code = $code;
        $this->params = array_values($params);
    }

    public function code(): string
    {
        return $this->code;
    }

    /**
     * @return array<int, string|int>
     */
    public function params(): array
    {
        return $this->params;
    }

    /**
     * Plain English description, for logs and the recovery script.
     */
    public function describe(): string
    {
        $messages = [
            self::NOT_A_ZIP => 'The file is not a valid zip archive.',
            self::UNSAFE_PATH => 'The package contains an unsafe path: %s',
            self::SYMLINK => 'The package contains a symbolic link: %s',
            self::NOT_A_PATCH => 'Only patch packages (with PATCH-MANIFEST.json) are accepted.',
            self::BAD_MANIFEST => 'PATCH-MANIFEST.json is invalid: %s',
            self::UNKNOWN_FORMAT => 'PATCH-MANIFEST.json has an unknown format: %s',
            self::FORBIDDEN_PATH => 'A patch may not contain %s',
            self::UNLISTED_FILE => 'The package contains a file that is not in the manifest: %s',
            self::MISSING_FILE => 'A file listed in the manifest is missing from the package: %s',
            self::CORRUPT_FILE => 'A file in the package does not match its checksum: %s',
            self::DOWNGRADE => 'The patch would downgrade build %s to build %s.',
            self::WRONG_VERSION => 'This site runs build %s, the patch is for build %s (%s).',
            self::RUN_ACTIVE => 'Another patch run is in progress: %s',
            self::LOCALLY_MODIFIED => 'Locally modified file: %s',
            self::NOT_WRITABLE => 'Not writable: %s',
            self::DISK_SPACE => 'Not enough free disk space in %s.',
            self::WRONG_PHASE => 'This is not possible while the run is in phase %s.',
            self::IO_ERROR => 'File operation failed: %s',
        ];

        $format = $messages[$this->code] ?? $this->code;
        $params = array_map('strval', $this->params);

        return substr_count($format, '%s') <= count($params) ? vsprintf($format, $params) : $format;
    }
}
