<?php

namespace App\Domain\Maintenance;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\NotFoundLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Site Doctor — the owner's "mechanic". Scans the install for problems (security, config, jobs, SEO,
 * updates), explains each one in plain words and offers a one-click fix where a safe fix exists.
 * Nothing here ever prints a secret. Every fix is a fixed, whitelisted action (no free shell).
 */
class SiteDoctor
{
    /** Fixes that are safe to run any time without asking (used by "Fix all" and the nightly auto-fix). */
    public const SAFE = ['clear_cache', 'storage_link', 'sitemap', 'housekeeping', 'rotate_logs', 'heartbeat'];

    public const ACTIONS = [
        'clear_cache' => 'Clear all caches', 'optimize' => 'Speed up (cache config, routes & views)', 'migrate' => 'Run database updates (migrations)',
        'storage_link' => 'Create the public storage link', 'sitemap' => 'Rebuild sitemap.xml', 'retry_failed' => 'Retry failed background jobs',
        'flush_failed' => 'Delete failed background jobs', 'rotate_logs' => 'Archive the error log and start fresh', 'housekeeping' => 'Run daily clean-up now',
        'recompute_trust' => 'Recompute creator trust scores', 'queue_restart' => 'Restart queue workers', 'heartbeat' => 'Record a scheduler heartbeat',
    ];

    public function scan(): array
    {
        $checks = [];
        $add = function (string $key, string $group, string $title, string $status, string $detail, ?string $fix = null, ?string $help = null, ?string $link = null) use (&$checks) {
            $checks[] = compact('key', 'group', 'title', 'status', 'detail', 'fix', 'help', 'link');
        };
        $try = function (callable $fn) use ($add) {
            try {
                $fn();
            } catch (Throwable $e) {
                $add('check_error_'.substr(md5($e->getMessage()), 0, 6), 'Configuration', 'A check could not run', 'warn', class_basename($e).': '.mb_substr($e->getMessage(), 0, 140));
            }
        };
        $prod = app()->isProduction();

        // ---------- Security ----------
        $try(function () use ($add, $prod) {
            $add('debug', 'Security', 'Debug mode', config('app.debug') && $prod ? 'fail' : 'ok',
                config('app.debug') ? ($prod ? 'APP_DEBUG=true on a live site shows code & secrets when something breaks.' : 'On (fine for local testing).') : 'Off.',
                null, 'Set APP_DEBUG=false in the server .env, then click “Clear all caches”.');
            $https = str_starts_with((string) config('app.url'), 'https://');
            $add('https', 'Security', 'HTTPS (SSL)', $https ? 'ok' : ($prod ? 'fail' : 'info'), $https ? 'APP_URL uses https.' : 'APP_URL is not https — logins, payments and live location need https.', null, 'Install a free SSL (Let’s Encrypt / Cloudflare) and set APP_URL=https://yourdomain.');
            $add('app_key', 'Security', 'App encryption key', config('app.key') ? 'ok' : 'fail', config('app.key') ? 'Set.' : 'APP_KEY is empty — sessions and saved API keys break.', null, 'Run: php artisan key:generate (only on a NEW install).');
            $no2fa = Admin::where('status', 'active')->whereNull('two_factor_confirmed_at')->count();
            $add('admin_2fa', 'Security', 'Staff 2-step login', $no2fa ? 'warn' : 'ok', $no2fa ? "$no2fa staff account(s) have not finished 2FA yet." : 'Every active staff account uses 2FA.', null, null, 'admin.staff');
            $path = strtolower((string) config('kuyoto.admin_path'));
            $add('admin_path', 'Security', 'Hidden admin address', in_array($path, ['admin', 'administrator', 'superadmin', 'dashboard', 'login'], true) ? 'warn' : 'ok', in_array($path, ['admin', 'administrator', 'superadmin', 'dashboard', 'login'], true) ? 'ADMIN_PATH is easy to guess.' : 'Admin path is private.', null, 'Pick an unusual word for ADMIN_PATH in .env.');
            $tests = \App\Models\User::where('email', 'like', '%@test.kuyoto.in')->count() + \App\Models\Influencer::where('email', 'like', '%@test.kuyoto.in')->count();
            $add('test_accounts', 'Security', 'Test accounts', $tests && $prod ? 'warn' : ($tests ? 'info' : 'ok'), $tests ? "$tests unrestricted test account(s) exist." : 'None.', null, 'Delete or suspend @test.kuyoto.in accounts before going public.');
            $add('htaccess', 'Security', 'Web server rules', is_file(public_path('.htaccess')) || ! str_contains(strtolower((string) ($_SERVER['SERVER_SOFTWARE'] ?? 'apache')), 'apache') ? 'ok' : 'warn', is_file(public_path('.htaccess')) ? 'public/.htaccess present.' : 'public/.htaccess missing (Apache/WAMP needs it).');
        });

        // ---------- Server & configuration ----------
        $try(function () use ($add, $prod) {
            $v = PHP_VERSION;
            $add('php', 'Server', 'PHP version', version_compare($v, '8.2.0', '<') ? 'fail' : (version_compare($v, '8.3.0', '<') ? 'warn' : 'ok'), "PHP $v".(version_compare($v, '8.3.0', '<') ? ' — 8.2 only gets security fixes until Dec 2026. Plan a move to 8.3/8.4.' : '.'));
            $need = ['pdo_mysql', 'mbstring', 'openssl', 'intl', 'zip', 'fileinfo', 'curl', 'gd'];
            $missing = array_values(array_filter($need, fn ($e) => ! extension_loaded($e)));
            $add('php_ext', 'Server', 'PHP extensions', $missing ? 'fail' : 'ok', $missing ? 'Missing: '.implode(', ', $missing) : 'All required extensions loaded.', null, 'Enable them in php.ini (WAMP: PHP → PHP extensions).');
            $free = @disk_free_space(base_path());
            if ($free !== false) {
                $gb = round($free / 1073741824, 1);
                $add('disk', 'Server', 'Free disk space', $gb < 1 ? 'fail' : ($gb < 5 ? 'warn' : 'ok'), "$gb GB free.");
            }
            $bad = array_values(array_filter([storage_path(), storage_path('logs'), base_path('bootstrap/cache')], fn ($d) => ! is_writable($d)));
            $add('writable', 'Server', 'Writable folders', $bad ? 'fail' : 'ok', $bad ? 'Not writable: '.implode(', ', array_map(fn ($d) => str_replace(base_path().DIRECTORY_SEPARATOR, '', $d), $bad)) : 'storage/ and bootstrap/cache are writable.');
            $link = public_path('storage');
            $add('storage_link', 'Server', 'Public uploads link', is_link($link) || is_dir($link) ? 'ok' : 'fail', is_link($link) || is_dir($link) ? 'public/storage exists.' : 'Uploaded photos will not show — public/storage link is missing.', 'storage_link');
            $add('cache_driver', 'Server', 'Cache & sessions', $prod && config('cache.default') === 'file' ? 'info' : 'ok', 'Cache: '.config('cache.default').' · Sessions: '.config('session.driver').($prod && config('cache.default') === 'file' ? ' — Redis is faster for many users.' : ''));
            $add('optimized', 'Server', 'Speed caches', $prod && ! app()->configurationIsCached() ? 'info' : 'ok', app()->configurationIsCached() ? 'Config is cached.' : 'Config not cached'.($prod ? ' — caching makes every page a bit faster.' : ' (fine locally).'), $prod ? 'optimize' : null);
            $mail = (string) config('mail.default');
            $add('mail', 'Server', 'Email sending', in_array($mail, ['log', 'array'], true) ? ($prod ? 'fail' : 'info') : 'ok', in_array($mail, ['log', 'array'], true) ? "Mailer is “{$mail}” — emails are NOT really sent." : "Mailer: {$mail}.", null, 'Add SMTP in Superadmin → Integrations & API keys, then send a test from Emails.', 'admin.emails');
            $gw = (string) setting('payments.gateway', 'fake');
            $add('payments', 'Server', 'Payments', $gw === 'fake' ? ($prod ? 'fail' : 'info') : 'ok', $gw === 'fake' ? 'Test gateway — no real money is collected.' : "Gateway: {$gw}.", null, null, 'admin.integrations');
        });

        // ---------- Database & background jobs ----------
        $try(function () use ($add, $prod) {
            $pending = $this->pendingMigrations();
            $add('migrations', 'Database & jobs', 'Database up to date', $pending ? 'fail' : 'ok', $pending ? count($pending).' database update(s) not applied yet.' : 'All migrations applied.', $pending ? 'migrate' : null);
            $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
            $add('failed_jobs', 'Database & jobs', 'Failed background jobs', $failed > 20 ? 'fail' : ($failed ? 'warn' : 'ok'), $failed ? "$failed job(s) failed (emails, webhooks, payouts…)." : 'None.', $failed ? 'retry_failed' : null);
            $q = (string) config('queue.default');
            $add('queue', 'Database & jobs', 'Queue worker', $q === 'sync' && $prod ? 'warn' : 'ok', $q === 'sync' ? 'Queue is “sync” — emails are sent during the page load (slower).' : "Queue: {$q}. Keep a worker running (Supervisor / cron).");
            $beat = Cache::get('doctor.cron_at');
            $age = $beat ? now()->diffInMinutes(\Illuminate\Support\Carbon::parse($beat)) : null;
            $add('cron', 'Database & jobs', 'Scheduler (cron)', $beat === null ? ($prod ? 'fail' : 'warn') : (abs($age) > 15 ? 'fail' : 'ok'),
                $beat === null ? 'Never seen running. Auto-expiry, auto-approve, payouts and sitemap need it.' : 'Last run '.\Illuminate\Support\Carbon::parse($beat)->diffForHumans().'.', null, 'Add one cron line: * * * * * php /path/to/kuyoto/artisan schedule:run');
            $stuck = Booking::where('state', 'requested')->whereNotNull('expires_at')->where('expires_at', '<', now()->subHour())->count();
            $add('stuck_bookings', 'Database & jobs', 'Expired requests cleaned up', $stuck ? 'warn' : 'ok', $stuck ? "$stuck request(s) are past their reply time but not closed (cron may be off)." : 'Nothing stuck.', $stuck ? 'housekeeping' : null);
        });

        // ---------- Errors ----------
        $try(function () use ($add) {
            $e = $this->errors(24);
            $n = array_sum(array_column($e, 'count'));
            $add('errors', 'Errors', 'Errors in the last 24 h', $n > 50 ? 'fail' : ($n ? 'warn' : 'ok'), $n ? "$n error(s), ".count($e).' different kind(s). See the Error log tab.' : 'No errors logged.', null, 'Open the Error log tab; “Ask AI doctor” explains each one.');
            $size = is_file(storage_path('logs/laravel.log')) ? filesize(storage_path('logs/laravel.log')) : 0;
            $add('log_size', 'Errors', 'Log file size', $size > 50 * 1048576 ? 'warn' : 'ok', round($size / 1048576, 1).' MB', $size > 50 * 1048576 ? 'rotate_logs' : null);
        });

        // ---------- SEO ----------
        $try(function () use ($add) {
            $nf = Schema::hasTable('not_found_logs') ? NotFoundLog::where('last_seen_at', '>=', now()->subDays(7))->where('hits', '>=', 3)->count() : 0;
            $add('404s', 'SEO', 'Broken links (404)', $nf > 10 ? 'warn' : ($nf ? 'info' : 'ok'), $nf ? "$nf page(s) were opened 3+ times this week but don’t exist. Add redirects." : 'No repeated 404s this week.', null, null, 'admin.seo');
            $sm = Cache::get('doctor.sitemap_at');
            $add('sitemap', 'SEO', 'Sitemap', 'ok', $sm ? 'Rebuilt '.\Illuminate\Support\Carbon::parse($sm)->diffForHumans().'.' : 'Rebuilt nightly by the scheduler.', 'sitemap');
            $blog = setting('blog.enabled', true) ? (setting('blog.indexable', true) ? 'Blog is live and indexable'.(setting('blog.show_in_menus', true) ? '' : ' (hidden from menus)') : 'Blog is live but NOT indexed by Google') : 'Blog is switched off';
            $add('blog', 'SEO', 'Blog', 'info', $blog.'.', null, null, 'admin.blog');
            $robots = (string) setting('seo.robots_txt', '');
            $add('robots', 'SEO', 'robots.txt', preg_match('/Disallow:\s*\/\s*$/m', $robots) ? 'fail' : 'ok', preg_match('/Disallow:\s*\/\s*$/m', $robots) ? '“Disallow: /” blocks Google from the WHOLE site.' : 'Search engines allowed.', null, null, 'admin.seo');
        });

        // ---------- Updates ----------
        $try(function () use ($add) {
            $u = $this->latest(false);
            $cur = (string) config('kuyoto.version');
            if (! $u) {
                $add('updates', 'Updates', 'Kuyoto version', 'info', "v{$cur}. ".(setting('system.update_manifest_url') ? 'Update server not reachable right now.' : 'No update server set (Settings → Site Doctor & updates).'));
            } else {
                $newer = version_compare($u['version'], $cur, '>');
                $add('updates', 'Updates', 'Kuyoto version', $newer ? 'warn' : 'ok', $newer ? "v{$u['version']} is available (you have v{$cur})." : "v{$cur} — latest.");
            }
        });

        $score = $this->score($checks);
        $report = ['checks' => $checks, 'score' => $score, 'at' => now()->toIso8601String(),
            'counts' => ['fail' => count(array_filter($checks, fn ($c) => $c['status'] === 'fail')), 'warn' => count(array_filter($checks, fn ($c) => $c['status'] === 'warn')), 'ok' => count(array_filter($checks, fn ($c) => $c['status'] === 'ok'))]];
        Cache::put('doctor.last', $report, now()->addDays(7));

        return $report;
    }

    private function score(array $checks): int
    {
        $w = ['ok' => 1, 'info' => 1, 'warn' => .5, 'fail' => 0];
        $scored = array_filter($checks, fn ($c) => $c['status'] !== 'info');

        return $scored ? (int) round(100 * array_sum(array_map(fn ($c) => $w[$c['status']], $scored)) / count($scored)) : 100;
    }

    public function pendingMigrations(): array
    {
        $m = app('migrator');
        if (! $m->repositoryExists()) {
            return ['(migrations table missing)'];
        }
        $files = $m->getMigrationFiles(array_merge([database_path('migrations')], $m->paths()));
        $ran = $m->getRepository()->getRan();

        return array_values(array_diff(array_keys($files), $ran));
    }

    /** Recent errors from storage/logs, grouped by message. Reads only the tail of the file. */
    public function errors(int $hours = 24, int $limit = 40): array
    {
        $files = array_merge(glob(storage_path('logs/laravel-*.log')) ?: [], [storage_path('logs/laravel.log')]);
        $since = now()->subHours($hours);
        $groups = [];
        foreach ($files as $file) {
            if (! is_file($file) || filemtime($file) < $since->getTimestamp()) {
                continue;
            }
            $size = filesize($file);
            $fh = fopen($file, 'r');
            if ($size > 2_000_000) {
                fseek($fh, $size - 2_000_000);
                fgets($fh);
            }
            while (($line = fgets($fh)) !== false) {
                if (! preg_match('/^\[(\d{4}-\d\d-\d\d[ T]\d\d:\d\d:\d\d)[^\]]*\]\s+\w+\.(ERROR|CRITICAL|ALERT|EMERGENCY):\s(.*)$/', $line, $x)) {
                    continue;
                }
                try {
                    $at = \Illuminate\Support\Carbon::parse($x[1]);
                } catch (Throwable) {
                    continue;
                }
                if ($at->lt($since)) {
                    continue;
                }
                $msg = $this->redact(trim(preg_replace('/\s\{.*$/', '', $x[3])));
                $k = md5(mb_substr($msg, 0, 160));
                $groups[$k] ??= ['message' => mb_substr($msg, 0, 300), 'level' => $x[2], 'count' => 0, 'last' => null, 'where' => null];
                $groups[$k]['count']++;
                $groups[$k]['last'] = $at->toIso8601String();
                if (preg_match('/\(at\s(\/[^:)]+|[A-Z]:\\\\[^:)]+):(\d+)\)/', $x[3], $w)) {
                    $groups[$k]['where'] = str_replace([base_path().DIRECTORY_SEPARATOR, base_path().'/'], '', $w[1]).':'.$w[2];
                }
            }
            fclose($fh);
        }
        usort($groups, fn ($a, $b) => $b['count'] <=> $a['count']);

        return array_slice(array_values($groups), 0, $limit);
    }

    /** Remove things that must never leave the server (emails, tokens, keys, phone numbers). */
    public function redact(string $s): string
    {
        $s = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[email]', $s);
        $s = preg_replace('/\b(sk|pk|rzp|key|token|secret|bearer)[_\-]?[A-Za-z0-9_\-]{8,}/i', '[secret]', $s);
        $s = preg_replace('/(password|passwd|pwd|api_key|apikey|secret)=\S+/i', '$1=[hidden]', $s);

        return preg_replace('/\b[6-9]\d{9}\b/', '[phone]', $s);
    }

    /** Run one whitelisted fix. Returns a short message for the owner. */
    public function fix(string $action): string
    {
        if (! array_key_exists($action, self::ACTIONS)) {
            throw new RuntimeException('Unknown fix.');
        }
        @set_time_limit(300);
        $out = match ($action) {
            'clear_cache' => $this->clearCaches(),
            'optimize' => $this->artisan('optimize'),
            'migrate' => $this->artisan('migrate', ['--force' => true]),
            'storage_link' => $this->artisan('storage:link'),
            'sitemap' => tap($this->artisan('kuyoto:sitemap'), fn () => Cache::put('doctor.sitemap_at', now()->toIso8601String(), now()->addDays(30))),
            'retry_failed' => $this->artisan('queue:retry', ['id' => ['all']]),
            'flush_failed' => $this->artisan('queue:flush'),
            'rotate_logs' => $this->rotateLogs(),
            'housekeeping' => tap($this->artisan('kuyoto:housekeeping'), fn () => app(\App\Domain\Booking\BookingService::class)->expireStale()),
            'recompute_trust' => $this->artisan('kuyoto:recompute-trust'),
            'queue_restart' => $this->artisan('queue:restart'),
            'heartbeat' => tap('Scheduler heartbeat recorded.', fn () => Cache::put('doctor.cron_at', now()->toIso8601String(), now()->addDays(2))),
        };
        Cache::forget('doctor.last');
        app(\App\Domain\Audit\Audit::class)->log('admin.doctor.fix', null, null, ['action' => $action]);

        return self::ACTIONS[$action].' — done. '.mb_substr(trim(strip_tags($out)), 0, 200);
    }

    /** Run every safe fix that matches a failing/warning check. */
    public function autoFix(?array $report = null): array
    {
        $report ??= $this->scan();
        $done = [];
        foreach ($report['checks'] as $c) {
            if ($c['fix'] && in_array($c['status'], ['fail', 'warn'], true) && in_array($c['fix'], self::SAFE, true) && ! in_array($c['fix'], $done, true)) {
                try {
                    $this->fix($c['fix']);
                    $done[] = $c['fix'];
                } catch (Throwable) {
                }
            }
        }

        return $done;
    }

    private function artisan(string $cmd, array $args = []): string
    {
        $code = Artisan::call($cmd, $args);
        $out = Artisan::output();
        if ($code !== 0) {
            throw new RuntimeException(trim($out) ?: "$cmd failed");
        }

        return $out;
    }

    private function clearCaches(): string
    {
        foreach (['config:clear', 'route:clear', 'view:clear', 'event:clear'] as $c) {
            rescue(fn () => Artisan::call($c), null, false);
        }
        app(\App\Domain\Settings\Settings::class)->flush();
        app(\App\Domain\Theme\ThemeManager::class)->flush();
        app(\App\Domain\Pricing\Pricing::class)->flush();
        app(\App\Domain\Cms\CmsData::class)->flush();
        app(\App\Support\Translations::class)->flush();
        Cache::increment('cms.version');

        return 'Config, routes, views, settings, themes, prices, CMS and translations refreshed.';
    }

    private function rotateLogs(): string
    {
        $f = storage_path('logs/laravel.log');
        if (is_file($f)) {
            File::move($f, storage_path('logs/archive-'.now()->format('Ymd-His').'.log'));
        }
        $old = glob(storage_path('logs/archive-*.log')) ?: [];
        rsort($old);
        foreach (array_slice($old, 5) as $x) {
            @unlink($x);
        }

        return 'Log archived (last 5 archives kept).';
    }

    // ---------------- Versions & updates ----------------

    /** What's installed: app, PHP, framework, database, key packages, last front-end build. */
    public function versions(): array
    {
        $installed = [];
        $json = base_path('vendor/composer/installed.json');
        if (is_file($json)) {
            $data = json_decode((string) file_get_contents($json), true);
            foreach ($data['packages'] ?? $data as $p) {
                $installed[$p['name']] = ltrim((string) ($p['version'] ?? ''), 'v');
            }
        }
        $key = ['laravel/framework', 'inertiajs/inertia-laravel', 'spatie/laravel-permission', 'laravel/reverb', 'laravel/horizon', 'barryvdh/laravel-dompdf', 'intervention/image', 'guzzlehttp/guzzle', 'symfony/http-kernel'];
        $latest = Cache::get('doctor.latest_packages', []);
        $db = rescue(fn () => DB::connection()->getDriverName().' '.(DB::connection()->getDriverName() === 'sqlite' ? DB::selectOne('select sqlite_version() v')->v : DB::selectOne('select version() v')->v), '—', false);
        $build = public_path('build/manifest.json');

        return [
            'app' => (string) config('kuyoto.version'), 'php' => PHP_VERSION, 'laravel' => app()->version(), 'database' => $db,
            'frontend_built' => is_file($build) ? date('d M Y, H:i', filemtime($build)) : null,
            'packages' => collect($key)->filter(fn ($k) => isset($installed[$k]))->map(fn ($k) => ['name' => $k, 'installed' => $installed[$k], 'latest' => $latest[$k] ?? null,
                'old' => isset($latest[$k]) && version_compare(preg_replace('/[^0-9.]/', '', $latest[$k]), preg_replace('/[^0-9.]/', '', $installed[$k]), '>')])->values()->all(),
            'checked_at' => Cache::get('doctor.latest_packages_at'),
        ];
    }

    /** Ask Packagist for the newest stable version of the key packages (cached 12 h). Needs outbound internet. */
    public function checkPackages(): array
    {
        $out = [];
        foreach (array_column($this->versions()['packages'], 'name') as $name) {
            $r = rescue(fn () => Http::timeout(8)->acceptJson()->get("https://repo.packagist.org/p2/{$name}.json"), null, false);
            $list = $r?->successful() ? (array) $r->json("packages.$name") : [];
            foreach ($list as $v) {
                $ver = ltrim((string) ($v['version'] ?? ''), 'v');
                if ($ver && ! preg_match('/(dev|alpha|beta|rc)/i', $ver)) {
                    $out[$name] = $ver;
                    break;
                }
            }
        }
        if (! $out) {
            throw new RuntimeException('Could not reach packagist.org from this server.');
        }
        Cache::put('doctor.latest_packages', $out, now()->addHours(12));
        Cache::put('doctor.latest_packages_at', now()->toIso8601String(), now()->addHours(12));

        return $out;
    }

    /**
     * Latest Kuyoto release from the owner's update server: a small JSON file
     * {"version":"1.8.0","url":"https://…/kuyoto-1.8.0.zip","notes":"…","released":"2026-12-01"}.
     */
    public function latest(bool $fresh = true): ?array
    {
        $url = (string) setting('system.update_manifest_url', '');
        if (! str_starts_with($url, 'https://')) {
            return null;
        }
        if (! $fresh && Cache::has('doctor.latest_release')) {
            return Cache::get('doctor.latest_release');
        }
        $r = rescue(fn () => Http::timeout(10)->acceptJson()->get($url), null, false);
        $j = $r?->successful() ? $r->json() : null;
        $rel = is_array($j) && ! empty($j['version']) && ! empty($j['url']) ? ['version' => (string) $j['version'], 'url' => (string) $j['url'], 'notes' => (string) ($j['notes'] ?? ''), 'released' => (string) ($j['released'] ?? '')] : null;
        Cache::put('doctor.latest_release', $rel, now()->addHours(6));

        return $rel;
    }

    /** Download + install the latest release (backup first; rollback from System → Updates). */
    public function installLatest(): array
    {
        $rel = $this->latest(true);
        if (! $rel || ! version_compare($rel['version'], (string) config('kuyoto.version'), '>')) {
            throw new RuntimeException('No newer version available.');
        }
        $up = app(\App\Domain\Settings\SystemUpdater::class);
        $log = $up->apply($up->download($rel['url']));
        $this->clearCaches();

        return $log;
    }

    // ---------------- AI doctor ----------------

    /** Plain-language diagnosis. Uses the AI provider if configured, otherwise built-in advice. Secrets are stripped first. */
    public function advise(?array $report = null): array
    {
        $report ??= Cache::get('doctor.last') ?? $this->scan();
        $problems = array_values(array_filter($report['checks'], fn ($c) => in_array($c['status'], ['fail', 'warn'], true)));
        $errors = $this->errors(48, 12);
        $fallback = array_map(fn ($c) => ['title' => $c['title'], 'why' => $c['detail'], 'do' => $c['help'] ?? ($c['fix'] ? 'Click “'.self::ACTIONS[$c['fix']].'”.' : 'See the check for details.'), 'fix' => $c['fix']], $problems);
        $ai = app(\App\Domain\Ai\AiService::class);
        if (! $ai->enabled() || (! $problems && ! $errors)) {
            return ['source' => 'built-in', 'summary' => $problems ? count($problems).' thing(s) need attention.' : 'Everything looks healthy.', 'items' => $fallback];
        }
        $prompt = "Website: Laravel 12 marketplace (Kuyoto), PHP ".PHP_VERSION.', '.(app()->isProduction() ? 'LIVE' : 'local').".\nHealth checks failing:\n"
            .implode("\n", array_map(fn ($c) => "- [{$c['status']}] {$c['title']}: {$c['detail']}", $problems))
            ."\nRecent errors (count × message @ file):\n".implode("\n", array_map(fn ($e) => "- {$e['count']} × {$e['message']}".($e['where'] ? " @ {$e['where']}" : ''), $errors));
        $text = $ai->adminAdvice('You are a senior Laravel engineer helping a non-technical owner. Reply in simple Hinglish (Roman Hindi + English). For each problem: what it means, how serious (High/Medium/Low), and exact steps to fix. If a fix button exists, say which. Max 12 bullet points. Never ask for passwords or keys.', $this->redact($prompt));

        return ['source' => $text ? 'ai' : 'built-in', 'summary' => $text ?: (count($problems).' thing(s) need attention.'), 'items' => $fallback];
    }
}
