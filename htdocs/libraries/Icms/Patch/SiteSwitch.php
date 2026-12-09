<?php
/**
 * Closes and reopens the site through the "closesite" preference, with a
 * direct database connection from the mainfile.php settings, so the recovery
 * script can restore it without the CMS.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class SiteSwitch
{
    /** @var \mysqli */
    private $db;

    /** @var string */
    private $table;

    private function __construct(\mysqli $db, string $table)
    {
        $this->db = $db;
        $this->table = $table;
    }

    /**
     * Connect with the XOOPS_DB_* settings of mainfile.php.
     *
     * @throws PatchException with IO_ERROR when the database cannot be reached
     */
    public static function fromMainfile(): self
    {
        if (!defined('XOOPS_DB_HOST') || !class_exists(\mysqli::class)) {
            throw new PatchException(Problem::IO_ERROR, ['database settings']);
        }

        $host = (string) constant('XOOPS_DB_HOST');
        $port = null;
        $socket = null;
        if (preg_match('/^(.*):(\d+)$/', $host, $matches)) {
            $host = $matches[1];
            $port = (int) $matches[2];
        } elseif (preg_match('/^(.*):(\/.+)$/', $host, $matches)) {
            $host = $matches[1];
            $socket = $matches[2];
        }

        mysqli_report(MYSQLI_REPORT_OFF);
        $db = @new \mysqli($host, (string) constant('XOOPS_DB_USER'), (string) constant('XOOPS_DB_PASS'), (string) constant('XOOPS_DB_NAME'), $port, $socket);
        if ($db->connect_errno) {
            throw new PatchException(Problem::IO_ERROR, ['database connection']);
        }

        $charset = defined('XOOPS_DB_CHARSET') ? (string) constant('XOOPS_DB_CHARSET') : '';
        $db->set_charset($charset !== '' ? $charset : 'utf8mb4');

        return new self($db, constant('XOOPS_DB_PREFIX') . '_config');
    }

    public function isClosed(): bool
    {
        $result = $this->db->query("SELECT conf_value FROM `{$this->table}` WHERE conf_name = 'closesite' AND conf_modid = 0 LIMIT 1");
        if ($result === false || $result === true) {
            throw new PatchException(Problem::IO_ERROR, ['closesite']);
        }
        $row = $result->fetch_row();
        $result->free();

        return $row !== null && (int) $row[0] === 1;
    }

    public function setClosed(bool $closed): void
    {
        $value = $closed ? '1' : '0';
        if (!$this->db->query("UPDATE `{$this->table}` SET conf_value = '{$value}' WHERE conf_name = 'closesite' AND conf_modid = 0")) {
            throw new PatchException(Problem::IO_ERROR, ['closesite']);
        }
    }

    /**
     * Close the site for the run, remembering whether it was closed already.
     */
    public function closeFor(Run $run): void
    {
        if ($run->get('siteClosedBefore') === null) {
            $run->set('siteClosedBefore', $this->isClosed());
            $run->save();
        }
        $this->setClosed(true);
    }

    /**
     * Put the site back in the state it had before the run.
     */
    public function restoreFor(Run $run): void
    {
        $before = $run->get('siteClosedBefore');
        if ($before !== null) {
            $this->setClosed((bool) $before);
        }
    }
}
