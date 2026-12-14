<?php
/**
 * The page a run's recovery script shows, without the CMS.
 *
 * Actions depend on the phase: before anything changed, the run can be
 * discarded; while files are being or have been replaced and the system
 * update has not started, the files can be rolled back or the patch
 * re-applied; once the system update started, only retrying it is offered,
 * because old files on a partly updated database are worse than either.
 * Every action needs the run's token, posted in a form.
 *
 * Messages are in English: the CMS language files are not loaded here.
 *
 * @copyright   The ImpressCMS Project https://www.impresscms.org/
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @package     Icms\Patch
 */

declare(strict_types=1);

namespace Icms\Patch;

final class RecoveryPage
{
    /** @var Run */
    private $run;

    /** @var string */
    private $root;

    /** @var string */
    private $siteUrl;

    /** @var callable|null fn(Run): void, puts the site back in its state before the run */
    private $restoreSite;

    public function __construct(Run $run, string $root, string $siteUrl, ?callable $restoreSite = null)
    {
        $this->run = $run;
        $this->root = rtrim(str_replace('\\', '/', $root), '/');
        $this->siteUrl = rtrim($siteUrl, '/');
        $this->restoreSite = $restoreSite;
    }

    /**
     * Entry point used by the generated recovery script.
     */
    public static function run(string $runDir, string $root, string $scriptFile, string $siteUrl): void
    {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');

        try {
            $run = Run::load($runDir);
        } catch (PatchException $e) {
            @unlink($scriptFile);
            http_response_code(404);

            return;
        }

        $restore = static function (Run $run): void {
            SiteSwitch::fromMainfile()->restoreFor($run);
        };

        $page = new self($run, $root, $siteUrl, $restore);
        $result = $page->handle(basename($scriptFile), (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'), $_POST);

        if ($result['selfDelete']) {
            @unlink($scriptFile);
        }

        http_response_code($result['status']);
        echo $result['html'];
    }

    /**
     * @param array<string, mixed> $post
     * @return array{status: int, html: string, selfDelete: bool}
     */
    public function handle(string $scriptName, string $method, array $post): array
    {
        if ($this->run->isFinal() || $this->run->isExpired() || Recovery::fileName($this->run) !== $scriptName) {
            return ['status' => 404, 'html' => '', 'selfDelete' => true];
        }

        if (strtoupper($method) !== 'POST') {
            return $this->page(200, []);
        }

        $token = isset($post['token']) && is_string($post['token']) ? trim($post['token']) : '';
        if (!Recovery::checkToken($this->run, $token)) {
            return $this->page(403, ['error' => 'The recovery token is not correct. Nothing was changed.']);
        }

        $action = isset($post['action']) && is_string($post['action']) ? $post['action'] : '';

        try {
            switch ($action) {
                case 'rollback':
                    return $this->rollback();
                case 'reapply':
                    return $this->reapply();
                case 'discard':
                    return $this->discard();
                default:
                    return $this->page(400, ['error' => 'Unknown action.']);
            }
        } catch (PatchException $e) {
            return $this->page(500, ['error' => $e->problem()->describe()]);
        }
    }

    /**
     * @return array{status: int, html: string, selfDelete: bool}
     */
    private function rollback(): array
    {
        $this->expect([Run::SWAPPING, Run::FILES_APPLIED]);
        (new Applier($this->root))->rollback($this->run);
        $siteNote = $this->restore();

        return $this->finished('The files were rolled back to the version before the patch.' . $siteNote);
    }

    /**
     * @return array{status: int, html: string, selfDelete: bool}
     */
    private function reapply(): array
    {
        $this->expect([Run::SWAPPING, Run::FILES_APPLIED]);
        $package = Package::open($this->run->zipPath());
        $manifest = Manifest::fromJson((string) $package->read(Manifest::FILE_NAME));
        $plan = (new Applier($this->root))->reapply($this->run, $package, $manifest, new Inspector($this->root));
        $package->close();

        if (!$plan->isApplicable()) {
            $messages = array_map(static function (Problem $problem): string {
                return $problem->describe();
            }, $plan->blockers());

            return $this->page(409, ['error' => 'The patch cannot be re-applied:', 'list' => $messages]);
        }

        return $this->page(200, ['notice' => 'All files of the patch are in place. Finish the update to run the system module update.']);
    }

    /**
     * @return array{status: int, html: string, selfDelete: bool}
     */
    private function discard(): array
    {
        $this->expect([Run::STAGED, Run::PREPARED]);
        (new Applier($this->root))->discard($this->run);

        return $this->finished('The patch was discarded. No site file was changed.');
    }

    /**
     * @param string[] $phases
     */
    private function expect(array $phases): void
    {
        if (!in_array($this->run->phase(), $phases, true)) {
            throw new PatchException(Problem::WRONG_PHASE, [$this->run->phase()]);
        }
    }

    private function restore(): string
    {
        if ($this->restoreSite === null || $this->run->get('siteClosedBefore') === null) {
            return '';
        }

        try {
            ($this->restoreSite)($this->run);

            return '';
        } catch (\Throwable $e) {
            return ' The site could not be reopened automatically: set "Turn your site off?" back in Preferences > General Settings.';
        }
    }

    /**
     * The run ended: remove the script and what the run no longer needs.
     *
     * @return array{status: int, html: string, selfDelete: bool}
     */
    private function finished(string $message): array
    {
        $html = $this->render(['notice' => $message, 'ended' => true]);
        Recovery::remove($this->run, $this->root);
        // Not Staging::cleanup(): this script runs from the frozen library that it would delete.
        @unlink($this->run->zipPath());

        return ['status' => 200, 'html' => $html, 'selfDelete' => true];
    }

    /**
     * @param array<string, mixed> $messages
     * @return array{status: int, html: string, selfDelete: bool}
     */
    private function page(int $status, array $messages): array
    {
        return ['status' => $status, 'html' => $this->render($messages), 'selfDelete' => false];
    }

    /**
     * @param array<string, mixed> $messages error, list, notice, ended
     */
    private function render(array $messages): string
    {
        $e = static function (string $text): string {
            return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        };

        $phase = $this->run->phase();
        $finishUrl = $this->siteUrl . '/modules/system/admin.php?fct=version&op=patch';
        $expires = $this->run->get('expires');

        $body = '<h1>ImpressCMS patch recovery</h1>';

        if (isset($messages['error'])) {
            $body .= '<p class="error">' . $e((string) $messages['error']) . '</p>';
        }
        if (isset($messages['list']) && is_array($messages['list'])) {
            $body .= '<ul>';
            foreach ($messages['list'] as $item) {
                $body .= '<li>' . $e((string) $item) . '</li>';
            }
            $body .= '</ul>';
        }
        if (isset($messages['notice'])) {
            $body .= '<p class="notice">' . $e((string) $messages['notice']) . '</p>';
        }

        if (!empty($messages['ended']) || $this->run->isFinal()) {
            return $this->document($body . '<p><a href="' . $e($this->siteUrl . '/') . '">Go to the site</a></p>');
        }

        $from = (array) $this->run->get('from', []);
        $to = (array) $this->run->get('to', []);
        $body .= '<table>'
            . '<tr><th>Run</th><td>' . $e($this->run->id()) . '</td></tr>'
            . '<tr><th>Patch</th><td>' . $e((string) ($from['version'] ?? '?')) . ' &rarr; ' . $e((string) ($to['version'] ?? '?')) . '</td></tr>'
            . '<tr><th>Phase</th><td>' . $e($phase) . '</td></tr>'
            . ($expires !== null ? '<tr><th>Expires</th><td>' . $e(gmdate('Y-m-d H:i', (int) $expires)) . ' UTC</td></tr>' : '')
            . '</table>';

        $error = $this->run->get('error');
        if (is_array($error) && isset($error['code'])) {
            $problem = new Problem((string) $error['code'], (array) ($error['params'] ?? []));
            $body .= '<p class="error">Last error: ' . $e($problem->describe()) . '</p>';
        }

        $actions = [];
        if (in_array($phase, [Run::STAGED, Run::PREPARED], true)) {
            $body .= '<p>No site file has been changed yet.</p>';
            $actions['discard'] = 'Discard the patch';
        }
        if (in_array($phase, [Run::SWAPPING, Run::FILES_APPLIED], true)) {
            $body .= '<p>The system module update has not started. You can put the previous files back, or apply the rest of the patch again.</p>';
            $actions['rollback'] = 'Roll back the files';
            $actions['reapply'] = 'Re-apply the patch';
        }
        if ($phase === Run::FILES_APPLIED || $phase === Run::DB_UPDATING) {
            $body .= '<p><a href="' . $e($finishUrl) . '">Finish the update in the admin area</a> (runs the system module update).</p>';
        }
        if ($phase === Run::DB_UPDATING) {
            $body .= '<p>The system module update started, so the files can no longer be rolled back here: the database may already be partly updated. '
                . 'Retry the update with the link above. If the admin area does not load, restore the files from the backup in the trust path '
                . '(var/patch/' . $e($this->run->id()) . '/backup/) together with a database backup.</p>';
        }

        if ($actions !== []) {
            $body .= '<form method="post" action=""><p><label>Recovery token <input type="password" name="token" autocomplete="off" required></label></p><p>';
            foreach ($actions as $action => $label) {
                $body .= '<button type="submit" name="action" value="' . $e($action) . '">' . $e($label) . '</button> ';
            }
            $body .= '</p></form>';
        }

        return $this->document($body);
    }

    private function document(string $body): string
    {
        return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="robots" content="noindex, nofollow">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>ImpressCMS patch recovery</title>'
            . '<style>body{font-family:system-ui,sans-serif;max-width:46rem;margin:2rem auto;padding:0 1rem;line-height:1.5}'
            . 'th{text-align:left;padding-right:1rem}.error{color:#a40000}.notice{color:#1d6b1d}button{margin:0 .5rem .5rem 0}</style>'
            . '</head><body>' . $body . '</body></html>';
    }
}
