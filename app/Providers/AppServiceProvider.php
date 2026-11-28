<?php

namespace App\Providers;

use App\Domain\Seo\Seo;
use App\Domain\Settings\Settings;
use App\Domain\Theme\ThemeManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Request-scoped so in-memory memo resets per request (Octane/queue safe).
        foreach ([Settings::class, ThemeManager::class, Seo::class] as $s) {
            $this->app->scoped($s);
        }
        // Horizon / Reverb dashboards must not leak at guessable URLs: mount Horizon under the secret admin path.
        $admin = trim((string) config('kuyoto.admin_path'), '/');
        config(['horizon.path' => $admin !== '' ? $admin.'/horizon' : 'horizon-'.substr(hash('sha256', (string) config('app.key')), 0, 16),
            'horizon.middleware' => ['web']]);
    }

    public function boot(): void
    {
        // v1.7: log every sent email (recipient + subject only) for Superadmin → Emails.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Mail\Events\MessageSent::class, function ($e) {
            rescue(function () use ($e) {
                $m = $e->message;
                $to = implode(', ', array_map(fn ($a) => $a->getAddress(), $m->getTo()));
                \App\Models\EmailLog::create(['to' => mb_substr($to, 0, 250), 'subject' => mb_substr((string) $m->getSubject(), 0, 250), 'mailer' => config('mail.default'), 'status' => 'sent']);
            }, null, false);
        });
        // API keys saved in Superadmin → Integrations override .env (no server edits needed).
        \App\Domain\Settings\Integrations::apply();
        // Languages added in Superadmin → Translations → Languages join the built-in list.
        rescue(function () {
            $custom = (array) setting('i18n.custom_languages', []);
            if ($custom) {
                config(['kuyoto.locales' => config('kuyoto.locales') + array_filter($custom, fn ($n, $c) => preg_match('/^[a-z]{2,4}$/', (string) $c), ARRAY_FILTER_USE_BOTH)]);
            }
        }, null, false);
        Model::preventLazyLoading(! $this->app->isProduction());
        if (class_exists(\Laravel\Horizon\Horizon::class)) {
            \Laravel\Horizon\Horizon::auth(fn ($request) => (bool) auth('admin')->user()?->is_super && (bool) auth('admin')->user()?->two_factor_confirmed_at);
        }
        // Log (never crash) on N+1 so a missed eager-load can't take a page down.
        Model::handleLazyLoadingViolationUsing(fn ($m, string $rel) => logger()->warning('Lazy load: '.get_class($m).'::'.$rel));
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
        \Illuminate\Auth\Notifications\ResetPassword::createUrlUsing(fn ($u, string $token) => route('password.reset', ['role' => $u instanceof \App\Models\Influencer ? 'creator' : 'brand', 'token' => $token, 'email' => $u->email]));

        // Short, stable morph names (never leak class names, survive refactors).
        Relation::enforceMorphMap([
            'user' => \App\Models\User::class, 'influencer' => \App\Models\Influencer::class, 'admin' => \App\Models\Admin::class,
            'booking' => \App\Models\Booking::class, 'ad' => \App\Models\Ad::class, 'subscription' => \App\Models\Subscription::class,
            'wallet' => \App\Models\Wallet::class, 'sponsored_order' => \App\Models\SponsoredPostOrder::class, 'page' => \App\Models\Page::class,
            'blog_post' => \App\Models\BlogPost::class, 'category' => \App\Models\Category::class, 'location' => \App\Models\Location::class,
            'review' => \App\Models\Review::class, 'portfolio' => \App\Models\Portfolio::class, 'message' => \App\Models\Message::class,
            'campaign' => \App\Models\Campaign::class, 'payment' => \App\Models\Payment::class, 'affiliate' => \App\Models\Affiliate::class,
            'event_ticket' => \App\Models\EventTicket::class, 'gift_card' => \App\Models\GiftCard::class, 'tracked_link' => \App\Models\TrackedLink::class,
        ]);

        $by = fn (Request $r, string $extra = '') => strtolower((string) $r->input('email', $r->input('phone'))).'|'.$r->ip().$extra;
        RateLimiter::for('login', fn (Request $r) => [Limit::perMinute((int) setting('security.login_per_minute', 5))->by($by($r)), Limit::perMinute(30)->by($r->ip())]);
        RateLimiter::for('register', fn (Request $r) => Limit::perHour((int) setting('security.register_per_hour', 10))->by($r->ip()));
        RateLimiter::for('otp', fn (Request $r) => [Limit::perMinute(3)->by($by($r)), Limit::perHour(20)->by($r->ip())]);
        RateLimiter::for('forms', fn (Request $r) => Limit::perMinute(6)->by($r->ip()));
        RateLimiter::for('search', fn (Request $r) => Limit::perMinute(120)->by($r->user()?->getAuthIdentifier() ?: $r->ip()));
        RateLimiter::for('chat', fn (Request $r) => Limit::perMinute((int) setting('security.chat_per_minute', 30))->by($r->user('web')?->id.'|'.$r->user('influencer')?->id.'|'.$r->ip()));
        RateLimiter::for('admin', fn (Request $r) => Limit::perMinute((int) setting('admin.login_per_minute', 5))->by($r->ip()));
        RateLimiter::for('api', fn (Request $r) => $r->bearerToken()
            ? Limit::perMinute((int) setting('api.app_per_minute', 300))->by('t:'.sha1($r->bearerToken()))
            : Limit::perMinute((int) ($r->attributes->get('api_key')?->rate_limit ?? (int) setting('api.guest_per_minute', 120)))->by($r->attributes->get('api_key')?->id ?: $r->ip()));
    }
}
