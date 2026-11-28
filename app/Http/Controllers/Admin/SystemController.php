<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Api\ApiKeys;
use App\Domain\Cms\CmsData;
use App\Domain\Pricing\Pricing;
use App\Domain\Settings\Settings;
use App\Domain\Theme\ThemeManager;
use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Support\Translations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Throwable;

/** Health checks (DB, cache, queue, storage, mail, gateways), API keys, cache tools. Never shows secrets. */
class SystemController extends Controller
{
    public function index(Request $r)
    {
        $check = function (callable $fn) {
            $t = microtime(true);
            try {
                $detail = $fn();

                return ['ok' => true, 'ms' => (int) ((microtime(true) - $t) * 1000), 'detail' => $detail];
            } catch (Throwable $e) {
                return ['ok' => false, 'ms' => (int) ((microtime(true) - $t) * 1000), 'detail' => class_basename($e).': '.mb_substr($e->getMessage(), 0, 160)];
            }
        };

        $up = app(\App\Domain\Settings\SystemUpdater::class);

        return Inertia::render('Admin/System', [
            'updates' => ['current' => config('kuyoto.version'), 'backups' => $up->backups(), 'history' => $up->historyList(), 'url' => (string) setting('system.update_url', ''),
                'super' => (bool) $r->user('admin')?->is_super, 'pending' => session('update_pending')],
            'health' => [
                'Database' => $check(fn () => DB::connection()->getDriverName().' '.DB::selectOne('select 1 as ok')->ok),
                'Cache' => $check(function () {
                    Cache::put('health.ping', 'pong', 10);

                    return config('cache.default').' '.(Cache::get('health.ping') === 'pong' ? 'read/write ok' : throw new \RuntimeException('cache miss'));
                }),
                'Queue' => $check(fn () => config('queue.default').' (size: '.Queue::size().')'),
                'Storage' => $check(function () {
                    Storage::disk(config('kuyoto.media_disk'))->put('health.txt', 'ok');

                    return config('kuyoto.media_disk').' writable';
                }),
                'Mail' => $check(fn () => config('mail.default').' → '.config('mail.from.address')),
                'Payments' => $check(fn () => (string) setting('payments.gateway', 'fake').(config('services.razorpay.key') ? ' · Razorpay key set' : '').(config('services.cashfree.app_id') ? ' · Cashfree set' : '').(app()->isProduction() ? '' : ' · test mode')),
                ...(setting('payments.gateway') === 'upigateway' || app(\App\Domain\Payments\UpiGateway::class)->configured() ? ['UPI Gateway' => $check(function () {
                    $gw = app(\App\Domain\Payments\UpiGateway::class);
                    if (! $gw->configured()) {
                        throw new \RuntimeException('Not set up — address in Settings → Payments, keys in .env');
                    }
                    $res = \Illuminate\Support\Facades\Http::withHeaders(['X-Api-Key' => config('services.upigateway.key'), 'X-Api-Secret' => config('services.upigateway.secret')])->acceptJson()->timeout(6)->get($gw->base().'/api/v1/accounts');
                    if (! $res->successful()) {
                        throw new \RuntimeException('Gateway answered '.$res->status());
                    }

                    return ($gw->sandbox() ? 'SANDBOX keys' : 'live keys').' · '.count((array) $res->json('data')).' UPI account(s)'.(config('services.upigateway.webhook_secret') ? '' : ' · webhook secret missing');
                })] : []),
                'Broadcast' => $check(fn () => config('broadcasting.default')),
                'Search' => $check(fn () => config('kuyoto.search_driver')),
                'SMS / WhatsApp' => $check(fn () => config('kuyoto.sms_driver').' / '.config('kuyoto.whatsapp_driver')),
                'AI' => $check(fn () => config('kuyoto.ai_driver')),
            ],
            'env' => ['app_env' => app()->environment(), 'debug' => (bool) config('app.debug'), 'php' => PHP_VERSION, 'laravel' => app()->version(), 'version' => config('kuyoto.version'),
                'timezone' => config('app.timezone'), 'url' => config('app.url'), 'https' => str_starts_with((string) config('app.url'), 'https://')],
            'warnings' => array_values(array_filter([
                config('app.debug') && app()->isProduction() ? 'APP_DEBUG is true in production — turn it off.' : null,
                ! str_starts_with((string) config('app.url'), 'https://') && app()->isProduction() ? 'APP_URL is not https.' : null,
                config('kuyoto.admin_ip_allowlist') === [] && ! setting('admin.ip_allowlist') ? 'Admin IP allow-list is empty (optional but recommended).' : null,
                config('queue.default') === 'sync' && app()->isProduction() ? 'Queue is sync — run a worker (database/redis) for emails & webhooks.' : null,
            ])),
            'keys' => ApiKey::latest()->get()->map(fn ($k) => [...$k->only('id', 'name', 'last_four', 'abilities', 'rate_limit'), 'last_used' => $k->last_used_at?->diffForHumans(), 'revoked' => (bool) $k->revoked_at]),
            'apiEnabled' => feature('api_access'),
            'upi' => ['active' => setting('payments.gateway') === 'upigateway', 'webhook' => route('webhooks.payment', 'upigateway'), 'return_host' => parse_url((string) config('app.url'), PHP_URL_HOST),
                'open' => \App\Models\Payment::where('gateway', 'upigateway')->where('status', 'created')->where('created_at', '>', now()->subHours(48))->count(),
                'pending_refunds' => \App\Models\Refund::where('status', 'pending')->where('gateway_refund_id', 'like', 'manual-upi-%')->count()],
        ]);
    }

    public function clearCache(Request $r)
    {
        app(Settings::class)->flush();
        app(ThemeManager::class)->flush();
        app(Pricing::class)->flush();
        app(CmsData::class)->flush();
        app(Translations::class)->flush();
        Cache::increment('cms.version');

        return $this->ok('Caches cleared.');
    }

    public function issueKey(Request $r, ApiKeys $keys)
    {
        $d = $r->validate(['name' => 'required|string|max:80', 'abilities' => 'required|array|min:1', 'abilities.*' => 'in:creators.read,categories.read,locations.read']);
        [, $plain] = $keys->issue($d['name'], $d['abilities'], $r->user('admin'));

        return $this->ok('Key created — copy it now, it will not be shown again.', ['plain_key' => $plain]);
    }

    public function revokeKey(ApiKey $key)
    {
        $key->update(['revoked_at' => now()]);

        return $this->ok('Key revoked.');
    }

    // ---------------- One-click updates (superadmin + password) ----------------

    private function superWithPassword(Request $r): void
    {
        $a = $r->user('admin');
        abort_unless($a?->is_super, 403, 'Only a superadmin can update Kuyoto.');
        $r->validate(['password' => 'required|string']);
        if (! \Illuminate\Support\Facades\Hash::check((string) $r->input('password'), $a->password)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['password' => 'Wrong password.']);
        }
    }

    public function uploadUpdate(Request $r, \App\Domain\Settings\SystemUpdater $up)
    {
        abort_unless($r->user('admin')?->is_super, 403);
        $r->validate(['zip' => 'required_without:from_url|file|mimes:zip|max:512000', 'from_url' => 'nullable|boolean']);
        try {
            $path = $r->boolean('from_url') ? $up->download((string) setting('system.update_url')) : $up->store($r->file('zip'));
            $info = $up->inspect($path);
        } catch (Throwable $e) {
            return back()->withErrors(['zip' => $e->getMessage()]);
        }
        session(['update_pending' => ['file' => basename($path)] + $info]);

        return back()->with('success', "Update v{$info['version']} is ready — {$info['files']} files. Confirm with your password to install.");
    }

    public function applyUpdate(Request $r, \App\Domain\Settings\SystemUpdater $up)
    {
        $this->superWithPassword($r);
        $p = session('update_pending');
        abort_unless($p && is_file($up->dir().'/'.basename($p['file'])), 404);
        try {
            $log = $up->apply($up->dir().'/'.basename($p['file']), $r->boolean('force'));
        } catch (Throwable $e) {
            return back()->withErrors(['update' => $e->getMessage()]);
        }
        session()->forget('update_pending');
        app(\App\Domain\Audit\Audit::class)->log('admin.system.update', null, null, ['version' => $p['version']]);

        return back()->with('success', implode(' · ', array_slice($log, 0, 3)));
    }

    public function rollbackUpdate(Request $r, \App\Domain\Settings\SystemUpdater $up)
    {
        $this->superWithPassword($r);
        $r->validate(['backup' => 'required|string|max:120']);
        try {
            $log = $up->rollback((string) $r->input('backup'));
        } catch (Throwable $e) {
            return back()->withErrors(['update' => $e->getMessage()]);
        }
        app(\App\Domain\Audit\Audit::class)->log('admin.system.rollback', null, null, ['backup' => $r->input('backup')]);

        return back()->with('success', implode(' ', $log));
    }
}
