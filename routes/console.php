<?php

use App\Domain\Ads\AdService;
use App\Domain\Booking\BookingService;
use App\Domain\Growth\Subscriptions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// One cron line on the server: * * * * * php artisan schedule:run
Schedule::call(fn () => app(BookingService::class)->expireStale())->name('bookings:expire')->everyFifteenMinutes()->withoutOverlapping();
Schedule::call(fn () => app(BookingService::class)->autoApprove())->name('bookings:auto-approve')->hourly()->withoutOverlapping();
Schedule::call(fn () => app(Subscriptions::class)->expire())->name('subscriptions:expire')->hourly();
Schedule::call(fn () => \App\Models\Influencer::where('is_featured', true)->whereNotNull('featured_until')->where('featured_until', '<', now())->update(['is_featured' => false]))->name('featured:expire')->everyTenMinutes();
Schedule::call(fn () => \App\Support\Counters::flush())->name('counters:flush')->everyMinute()->withoutOverlapping();
Schedule::call(fn () => app(AdService::class)->flushImpressions())->name('ads:flush')->everyFiveMinutes();
Schedule::call(fn () => app(\App\Domain\Analytics\Analytics::class)->flushBuffer())->name('analytics:flush')->everyMinute()->withoutOverlapping();
Schedule::call(function () {
    foreach (['users', 'influencers'] as $t) {
        // write any buffered interest signals of people active in the last hour
        $cls = $t === 'users' ? \App\Models\User::class : \App\Models\Influencer::class;
        foreach ($cls::where('last_active_at', '>=', now()->subHour())->limit(2000)->cursor() as $u) {
            app(\App\Domain\Growth\Interests::class)->flush($u);
        }
    }
})->name('interests:flush')->everyTenMinutes()->withoutOverlapping();
Schedule::command('kuyoto:housekeeping')->dailyAt('03:10');
Schedule::command('kuyoto:saved-search-alerts')->dailyAt('09:05');
Schedule::command('kuyoto:sitemap')->dailyAt('02:40');
Schedule::command('kuyoto:recompute-trust')->dailyAt('04:20');
Schedule::call(fn () => feature('retainers') ? app(\App\Domain\Growth\Perks::class)->runRetainers() : 0)->name('retainers:run')->dailyAt('08:10')->withoutOverlapping();
Schedule::call(function () {
    foreach (\App\Models\Influencer::where('status', 'active')->whereHas('bookings', fn ($q) => $q->where('completed_at', '>=', now()->subDays(2)))->cursor() as $c) {
        app(\App\Domain\Growth\Levels::class)->recompute($c);
    }
})->name('levels:recompute')->dailyAt('04:40');
Schedule::call(fn () => feature('social_stats') ? app(\App\Domain\Growth\SocialStats::class)->syncAll() : null)->name('social:sync')->dailyAt('05:10')->withoutOverlapping();
Schedule::call(fn () => feature('reports') ? app(\App\Domain\Growth\Perks::class)->remindResults() : 0)->name('reports:remind')->dailyAt('10:30')->withoutOverlapping();

Artisan::command('kuyoto:social-sync {--limit=300}', function () {
    [$n, $ok] = app(\App\Domain\Growth\SocialStats::class)->syncAll((int) $this->option('limit'));
    $this->info("Checked {$n} accounts, updated {$ok}.".($n === 0 ? ' (No API key set, or nothing is due.)' : ''));
})->purpose('Refresh follower counts from YouTube / Instagram');
Schedule::call(fn () => app(\App\Domain\Payments\PaymentService::class)->pollUpi())->name('upi:check')->everyTwoMinutes()->withoutOverlapping();

Artisan::command('kuyoto:upi-check', function () {
    $gw = app(\App\Domain\Payments\UpiGateway::class);
    if (! $gw->configured()) {
        $this->error('Not set up. Need the gateway address (Settings → Payments) and UPI_GATEWAY_KEY / UPI_GATEWAY_SECRET in .env');

        return 1;
    }
    $this->line('Gateway: '.$gw->base().($gw->sandbox() ? '  (SANDBOX keys — no real money)' : '  (LIVE keys)'));
    try {
        $r = \Illuminate\Support\Facades\Http::withHeaders(['X-Api-Key' => config('services.upigateway.key'), 'X-Api-Secret' => config('services.upigateway.secret')])->acceptJson()->timeout(15)->get($gw->base().'/api/v1/accounts');
        $r->successful() ? $this->info('Keys accepted. UPI accounts on the gateway: '.count((array) $r->json('data'))) : $this->error('Gateway answered '.$r->status().': '.\Illuminate\Support\Str::limit((string) $r->body(), 200));
    } catch (\Throwable $e) {
        $this->error('Could not reach the gateway: '.$e->getMessage());
    }
    $this->line(config('services.upigateway.webhook_secret') ? 'Webhook secret: set' : 'Webhook secret: MISSING (UPI_GATEWAY_WEBHOOK_SECRET) — payments will still be picked up by the 2-minute check, just slower');
    $this->line('Webhook address to paste in the gateway (API & Webhooks): '.route('webhooks.payment', 'upigateway'));
    [$paid, $closed] = app(\App\Domain\Payments\PaymentService::class)->pollUpi();
    $this->line("Open payments re-checked: {$paid} newly paid, {$closed} closed.");
})->purpose('Test the UPI Gateway connection and re-check open payments');

// v1.7 Site Doctor: heartbeat proves cron runs; nightly scan + safe auto-fix (+ optional auto-update) + owner alert.
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::put('doctor.cron_at', now()->toIso8601String(), now()->addDays(2)))->name('doctor:heartbeat')->everyMinute();
Schedule::command('kuyoto:doctor')->dailyAt('03:40')->withoutOverlapping();
