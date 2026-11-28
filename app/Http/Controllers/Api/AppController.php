<?php

namespace App\Http\Controllers\Api;

use App\Support\Translations;
use App\Domain\Theme\ThemeManager;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Category;
use App\Models\DeviceToken;
use App\Models\Influencer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Mobile app (Flutter) entry points: config, sign-in, tokens, push devices.
 * Everything else is served by the web controllers through the ApiMirror middleware.
 */
class AppController extends Controller
{
    /** App start-up config: branding, theme colours, languages, feature switches, texts, categories. */
    public function bootstrap(Request $r)
    {
        $theme = app(ThemeManager::class)->active();
        $features = collect(\App\Models\Setting::where('group', 'features')->pluck('key'))->mapWithKeys(fn ($k) => [$k => feature($k)]);

        return response()->json(['ok' => true, 'data' => [
            'app' => ['name' => setting('site.name', 'Kuyoto'), 'tagline' => setting('site.tagline'), 'url' => url('/'), 'support_email' => setting('site.support_email'), 'support_whatsapp' => setting('site.support_whatsapp'),
                'logo_dark' => media_url(setting('appearance.logo_dark')), 'logo_light' => media_url(setting('appearance.logo_light')), 'min_version' => setting('api.min_app_version', '1.0.0')],
            'locale' => app()->getLocale(),
            'locales' => array_intersect_key(config('kuyoto.locales'), array_flip((array) setting('i18n.enabled_locales', ['en', 'hi']))),
            'theme' => ['name' => $theme?->name, 'default_mode' => $theme?->default_mode ?? 'dark', 'dark' => $theme?->tokens_dark, 'light' => $theme?->tokens_light],
            'features' => $features,
            'texts' => app(Translations::class)->for(app()->getLocale()),
            'categories' => Category::where('is_active', true)->whereNull('parent_id')->orderBy('sort')->get()->map(fn ($c) => ['id' => $c->id, 'slug' => $c->slug, 'name' => $c->label(), 'icon' => $c->icon]),
            'deliverables' => collect((array) setting('commerce.deliverable_types', []))->map(fn ($d) => ['key' => $d, 'label' => __('ui.deliverable.'.$d)])->values(),
            'money' => ['currency' => 'INR', 'unit' => 'paise', 'min_rate' => (int) setting('commerce.min_rate', 50000), 'min_payout' => (int) setting('payments.min_payout', 50000)],
            'gateway' => ['driver' => (string) setting('payments.gateway', 'fake'), 'razorpay_key' => config('services.razorpay.key')],
        ]]);
    }

    public function login(Request $r, string $role)
    {
        $r->merge(['email' => $r->input('login', $r->input('email'))]);
        app(AuthController::class)->login($r, $role);

        return $this->token($r, $role);
    }

    public function register(Request $r, string $role)
    {
        app(AuthController::class)->register($r, $role);

        return $this->token($r, $role, 201);
    }

    public function otpSend(Request $r, string $role)
    {
        $r->merge(['role' => $role, 'purpose' => $r->input('purpose', 'login')]);
        app(OtpController::class)->send($r);

        return response()->json(['ok' => true, 'message' => __('ui.auth.otp_sent')]);
    }

    public function otpLogin(Request $r, string $role)
    {
        $r->merge(['role' => $role]);
        app(OtpController::class)->login($r);

        return $this->token($r, $role);
    }

    private function token(Request $r, string $role, int $status = 200)
    {
        $u = Auth::guard($role === 'creator' ? 'influencer' : 'web')->user();
        abort_unless($u, 401);
        [, $plain] = ApiToken::issue($u, (string) $r->input('device_name', 'app'), $r->ip());

        return response()->json(['ok' => true, 'token' => $plain, 'role' => $role, 'user' => $this->summary($u)], $status);
    }

    private function summary(object $u): array
    {
        return $u instanceof Influencer
            ? ['id' => $u->public_id, 'role' => 'creator', 'name' => $u->name, 'username' => $u->username, 'email' => $u->email, 'phone' => $u->phone, 'avatar' => $u->facePhotoUrl(), 'status' => $u->status,
                'email_verified' => (bool) $u->email_verified_at, 'phone_verified' => (bool) $u->phone_verified_at, 'locale' => $u->locale, 'home' => '/api/v1/creator']
            : ['id' => $u->public_id, 'role' => 'brand', 'name' => $u->name, 'business' => $u->business_name, 'email' => $u->email, 'phone' => $u->phone, 'avatar' => $u->logoUrl(), 'status' => $u->status,
                'email_verified' => (bool) $u->email_verified_at, 'phone_verified' => (bool) $u->phone_verified_at, 'locale' => $u->locale, 'home' => '/api/v1/app'];
    }

    public function me(Request $r)
    {
        $u = $r->attributes->get('api_token')->tokenable;

        return response()->json(['ok' => true, 'role' => $r->attributes->get('api_role'), 'user' => $this->summary($u), 'unread' => $u->unreadNotifications()->count()]);
    }

    public function logout(Request $r)
    {
        $t = $r->attributes->get('api_token');
        if ($r->boolean('everywhere')) {
            ApiToken::where('tokenable_type', $t->tokenable_type)->where('tokenable_id', $t->tokenable_id)->delete();
        } else {
            $t->delete();
        }

        return response()->json(['ok' => true]);
    }

    /** Register / refresh a push-notification token (FCM). */
    public function device(Request $r)
    {
        $d = $r->validate(['token' => 'required|string|max:255', 'platform' => 'nullable|in:android,ios,web']);
        $u = $r->attributes->get('api_token')->tokenable;
        DeviceToken::updateOrCreate(['token' => $d['token']], ['owner_type' => $u->getMorphClass(), 'owner_id' => $u->getKey(), 'platform' => $d['platform'] ?? 'android', 'last_seen_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function forgetDevice(Request $r)
    {
        DeviceToken::where('token', (string) $r->input('token'))->delete();

        return response()->json(['ok' => true]);
    }
}
