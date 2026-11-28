<?php

namespace App\Console\Commands;

use App\Domain\Maintenance\SiteDoctor;
use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Nightly Site Doctor: scan → safe auto-fix → (optional) auto-update → email the owner if anything is still red. */
class Doctor extends Command
{
    protected $signature = 'kuyoto:doctor {--fix : Run safe fixes} {--update : Install a newer version if one is available} {--quiet-mail : Never send the alert email}';

    protected $description = 'Scan the site for problems, auto-fix safe ones, optionally auto-update, and alert the owner';

    public function handle(SiteDoctor $doctor): int
    {
        $report = $doctor->scan();
        $this->info("Health score: {$report['score']}% · {$report['counts']['fail']} red · {$report['counts']['warn']} yellow");
        foreach ($report['checks'] as $c) {
            if ($c['status'] === 'fail' || $c['status'] === 'warn') {
                $this->line(strtoupper($c['status'])." · {$c['title']}: {$c['detail']}");
            }
        }
        $notes = [];
        if ($this->option('fix') || setting('maintenance.auto_fix', true)) {
            $done = $doctor->autoFix($report);
            if ($done) {
                $notes[] = 'Auto-fixed: '.implode(', ', array_map(fn ($a) => SiteDoctor::ACTIONS[$a], $done));
                $report = $doctor->scan();
            }
        }
        if ($this->option('update') || setting('maintenance.auto_update', false)) {
            try {
                $rel = $doctor->latest(true);
                if ($rel && version_compare($rel['version'], (string) config('kuyoto.version'), '>')) {
                    $log = $doctor->installLatest();
                    $notes[] = 'Updated to v'.$rel['version'].': '.implode(' · ', array_slice($log, 0, 3));
                }
            } catch (Throwable $e) {
                $notes[] = 'Auto-update failed: '.$e->getMessage();
            }
        }
        foreach ($notes as $n) {
            $this->info($n);
        }
        if (! $this->option('quiet-mail') && setting('maintenance.email_alerts', true) && ($report['counts']['fail'] > 0 || $notes)) {
            $to = array_filter(array_map('trim', explode(',', (string) setting('maintenance.alert_email', ''))));
            $to = $to ?: Admin::where('is_super', true)->where('status', 'active')->pluck('email')->all();
            $red = array_filter($report['checks'], fn ($c) => $c['status'] === 'fail');
            $body = "Kuyoto Site Doctor — ".now()->format('d M Y, H:i')."\nHealth score: {$report['score']}%\n\n"
                .($red ? "Needs attention:\n".implode("\n", array_map(fn ($c) => "• {$c['title']}: {$c['detail']}", $red))."\n\n" : '')
                .($notes ? implode("\n", $notes)."\n\n" : '').'Open Superadmin → Site Doctor for one-click fixes.';
            if ($to) {
                rescue(fn () => Mail::raw($body, fn ($m) => $m->to($to)->subject("Kuyoto health: {$report['score']}%".($red ? ' — '.count($red).' problem(s)' : ''))), null, false);
            }
        }

        return self::SUCCESS;
    }
}
