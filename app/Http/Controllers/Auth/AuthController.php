<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Analytics\Analytics;
use App\Domain\Api\ApiKeys;
use App\Domain\Growth\Referrals;
use App\Domain\Notify\Notifier;
use App\Domain\Security\Turnstile;
use App\Domain\Trust\Blacklist;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Influencer;
use App\Models\Location;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Brand (guard web) and creator (guard influencer) auth. D1: accounts are ACTIVE on signup;
 * feature-level verification comes from the verification matrix.
 */
class AuthController extends Controller
{
    private function guard(string $role): string
    {
        return $role === 'creator' ? 'influencer' : 'web';
    }

    public function showLogin(Request $r, string $role)
    {
        // "Log in to book" from a creator profile → come back to that profile after login (same-site paths only).
        $ret = (string) $r->query('return', '');
        if ($ret !== '' && str_starts_with($ret, '/') && ! str_starts_with($ret, '//') && ! str_contains($ret, '\\') && strlen($ret) < 300) {
            $r->session()->put('url.intended', url($ret));
        }
        return Inertia::render('Auth/Login', ['role' => $role, 'google' => app(\App\Domain\Security\GoogleLogin::class)->enabled(), 'otp' => (bool) setting('auth.otp_login', setting('security.otp_login', true)),
            'signup_open' => (bool) setting('auth.'.$role.'_signup_open', true),
            'copy' => ['title' => setting('auth.'.$role.'_login_title'), 'subtitle' => setting('auth.'.$role.'_login_subtitle')], 'side' => $this->side($role)]);
    }

    public function showRegister(Request $r, string $role)
    {
        if (! setting('auth.'.$role.'_signup_open', true)) {
            return redirect()->route($role === 'creator' ? 'creator.login' : 'login')->with('info', __('ui.auth.signup_closed'));
        }
        if (feature('waitlist_mode') && ! $r->query('invite')) {
            return redirect('/')->with('success', __('ui.waitlist.closed'));
        }

        return Inertia::render('Auth/Register', [
            'role' => $role, 'google' => app(\App\Domain\Security\GoogleLogin::class)->enabled(), 'invite' => $r->query('invite'), 'referral' => $r->query('ref') ?: $r->cookie('kuyoto_ref'),
            'categories' => Category::where('is_active', true)->whereNull('parent_id')->orderBy('sort')->get(['id', 'name', 'name_hi', 'slug', 'icon'])->map(fn ($c) => ['id' => $c->id, 'name' => $c->label(), 'icon' => $c->icon]),
            'brandTypes' => (array) setting('auth.brand_types', ['local_business' => 'Local business / shop', 'restaurant' => 'Restaurant / café', 'd2c' => 'D2C brand', 'agency' => 'Agency', 'event' => 'Event / wedding', 'education' => 'Coaching / education', 'other' => 'Other']),
            'side' => $this->side($role),
        ]);
    }

    private function side(string $role): array
    {
        $min = max(1, (int) setting('ui.auth_stats_min', 20));
        $stats = setting('ui.auth_show_stats', true) ? \Illuminate\Support\Facades\Cache::remember('auth.stats', 600, fn () => [
            'creators' => \App\Models\Influencer::where('status', 'active')->count(),
            'brands' => \App\Models\User::where('status', 'active')->count(),
            'cities' => \App\Models\Location::where('type', 'city')->where('is_live', true)->count(),
        ]) : [];

        return ['headline' => setting('auth.'.$role.'_side_headline') ?: setting('ui.auth_'.($role === 'creator' ? 'creator' : 'brand').'_title'),
            'brand_title' => setting('ui.auth_brand_title'), 'creator_title' => setting('ui.auth_creator_title'), 'connect' => setting('ui.auth_connect_line', 'Two sides. One K.'),
            'points' => (array) setting('auth.'.$role.'_side_points', []), 'layout' => (string) setting('ui.auth_layout', 'connect'),
            'proof' => setting('work.login_proof', true) ? app(\App\Domain\Cms\Showcase::class)->forLogin() : null,
            'faces' => setting('ui.auth_show_faces', true) ? app(\App\Domain\Cms\CmsData::class)->wall(['wall_source' => 'creators'], 12) : [],
            // A number is shown only once it is big enough to impress (owner sets the minimum).
            'stats' => array_filter($stats, fn ($v, $k) => $k === 'cities' ? $v >= 1 : $v >= $min, ARRAY_FILTER_USE_BOTH)];
    }

    public function login(Request $r, string $role)
    {
        $d = $r->validate(['email' => 'required|string|max:190', 'password' => 'required|string|max:200', 'remember' => 'boolean']);
        app(Turnstile::class)->verify($r);
        $field = filter_var($d['email'], FILTER_VALIDATE_EMAIL) ? 'email' : (preg_match('/^[6-9]\d{9}$/', $d['email']) ? 'phone' : ($role === 'creator' ? 'username' : 'email'));
        $guard = $this->guard($role);
        if (! Auth::guard($guard)->attempt([$field => $field === 'email' ? strtolower($d['email']) : ltrim($d['email'], '@'), 'password' => $d['password']], (bool) ($d['remember'] ?? false))) {
            throw ValidationException::withMessages(['email' => __('ui.auth.failed')]);
        }
        $u = Auth::guard($guard)->user();
        if ($u->status === 'banned') {
            Auth::guard($guard)->logout();
            throw ValidationException::withMessages(['email' => __('ui.auth.banned')]);
        }
        $r->session()->regenerate();
        $u->forceFill(['last_active_at' => now()])->save();
        app(\App\Domain\Security\Devices::class)->link($r, $u);
        app(Analytics::class)->track('auth.login', $u);

        return redirect()->intended($role === 'creator' ? route('creator.home') : route('brand.home'));
    }

    public function register(Request $r, string $role)
    {
        if (! setting('auth.'.$role.'_signup_open', true)) {
            throw ValidationException::withMessages(['email' => __('ui.auth.signup_closed')]);
        }
        if (feature('waitlist_mode') && ! $r->input('invite')) {
            throw ValidationException::withMessages(['email' => __('ui.waitlist.closed')]);
        }
        $common = ['name' => 'required|string|min:2|max:80', 'email' => 'required|email:rfc|max:190', 'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'password' => ['required', Password::min(8)->letters()->numbers()], 'city_id' => 'required|exists:locations,id', 'terms' => 'accepted', 'marketing' => 'boolean', 'company' => 'nullable|max:0'];
        $d = $r->validate($role === 'creator'
            ? array_merge($common, ['email' => ['required', 'email:rfc', 'max:190', Rule::unique('influencers', 'email')], 'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/', Rule::unique('influencers', 'phone')],
                'username' => ['required', 'regex:/^[a-z0-9_.]{3,30}$/', Rule::unique('influencers', 'username'), Rule::notIn(['admin', 'kuyoto', 'support', 'help', 'app', 'creator', 'brand', 'login', 'official'])],
                'category_id' => 'required|exists:categories,id', 'gender' => 'nullable|in:female,male,other'])
            : array_merge($common, ['email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')], 'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/', Rule::unique('users', 'phone')],
                'business_name' => 'required|string|max:120', 'brand_type' => 'required|string|max:30', 'category_id' => 'nullable|exists:categories,id']), ['email.unique' => __('ui.auth.email_taken'), 'phone.unique' => __('ui.auth.phone_taken'), 'username.unique' => __('ui.auth.username_taken')]);
        app(Turnstile::class)->verify($r);
        if (app(Blacklist::class)->blocked($d['email'], $d['phone'] ?? null, $r->ip())) {
            throw ValidationException::withMessages(['email' => __('ui.auth.blocked')]);
        }
        if (setting('security.block_disposable_email', true) && app(\App\Domain\Security\BookingRisk::class)->disposable($d['email'])) {
            throw ValidationException::withMessages(['email' => __('ui.security.disposable')]);
        }
        // Many new accounts from one phone/PC in a day = account farming.
        $maxPerDevice = (int) setting('security.max_signups_per_device', 3);
        if ($maxPerDevice > 0 && ($h = app(\App\Domain\Security\Devices::class)->hash($r))
            && DB::table('device_links')->where('device_hash', $h)->where('actor_type', $role === 'creator' ? 'influencer' : 'user')->where('created_at', '>=', now()->subDay())->count() >= $maxPerDevice) {
            app(\App\Domain\Security\Shield::class)->log('signup_farm', $r, ['role' => $role]);
            throw ValidationException::withMessages(['email' => __('ui.security.too_many_accounts')]);
        }
        $city = Location::find($d['city_id']);

        $u = DB::transaction(function () use ($d, $role, $r) {
            $base = ['name' => strip_tags($d['name']), 'email' => strtolower($d['email']), 'phone' => $d['phone'] ?? null, 'password' => $d['password'], 'city_id' => $d['city_id'],
                'status' => 'active', 'locale' => app()->getLocale(), 'referral_code' => $this->code($role)];
            if ($role === 'creator') {
                $u = Influencer::create($base + ['username' => strtolower($d['username']), 'gender' => $d['gender'] ?? null, 'dashboard_prefs' => ['notify' => ['email' => true, 'whatsapp' => (bool) ($d['marketing'] ?? false)]]]);
                $u->categories()->attach($d['category_id'], ['is_primary' => true]);
                Location::whereKey($d['city_id'])->toBase()->increment('creators_count');
                Category::whereKey($d['category_id'])->toBase()->increment('creators_count');
                $u->forceFill(['profile_strength' => $u->computeProfileStrength()])->save();
            } else {
                $u = User::create($base + ['business_name' => strip_tags($d['business_name']), 'brand_type' => $d['brand_type'], 'category_id' => $d['category_id'] ?? null, 'marketing_consent' => (bool) ($d['marketing'] ?? false)]);
            }
            app(Referrals::class)->attach($u, $r);

            return $u;
        });
        Auth::guard($this->guard($role))->login($u, true);
        $r->session()->regenerate();
        app(\App\Domain\Security\Devices::class)->link($r, $u);
        app(Notifier::class)->send($u, $role === 'creator' ? 'creator.welcome' : 'brand.welcome', ['name' => $u->name, 'city' => $city?->name, 'url' => $role === 'creator' ? route('creator.onboarding') : route('brand.onboarding')]);
        app(Analytics::class)->track('auth.register', $u, ['role' => $role, 'city' => $city?->name, 'src' => \App\Http\Middleware\Attribution::current()]);
        app(\App\Domain\Growth\Interests::class)->record($u, 'signup', ['cat' => array_filter([$d['category_id'] ?? null]), 'city' => [$d['city_id']]]);
        rescue(fn () => app(ApiKeys::class)->dispatch($role === 'creator' ? 'creator.registered' : 'brand.registered', ['id' => $u->public_id, 'city' => $city?->name]), null, false);

        return redirect()->route($role === 'creator' ? 'creator.onboarding' : 'brand.onboarding');
    }

    private function code(string $role): string
    {
        $cls = $role === 'creator' ? Influencer::class : User::class;
        do {
            $c = strtoupper(Str::random(8));
        } while ($cls::where('referral_code', $c)->exists());

        return $c;
    }

    public function logout(Request $r, string $role)
    {
        Auth::guard($this->guard($role))->logout();
        if (! Auth::guard('web')->check() && ! Auth::guard('influencer')->check()) {
            $r->session()->invalidate();
        }
        $r->session()->regenerateToken();

        return redirect('/');
    }
}
