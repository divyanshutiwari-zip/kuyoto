<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Growth\Referrals;
use App\Http\Controllers\Controller;
use App\Models\Influencer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/** Google sign-in (flag `google_login`). New creators still pick username/city/category in onboarding. */
class SocialController extends Controller
{
    public function redirect(Request $r, string $role)
    {
        $g = app(\App\Domain\Security\GoogleLogin::class);
        abort_unless($g->enabled(), 404);
        $g->configure();
        $r->session()->put('oauth_role', $role);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $r)
    {
        $role = $r->session()->pull('oauth_role', 'brand');
        abort_unless(app(\App\Domain\Security\GoogleLogin::class)->enabled(), 404);
        app(\App\Domain\Security\GoogleLogin::class)->configure();
        $g = rescue(fn () => Socialite::driver('google')->user(), null, false);
        if (! $g || ! $g->getEmail()) {
            return redirect()->route($role === 'creator' ? 'creator.login' : 'login')->with('error', __('ui.auth.google_failed'));
        }
        $model = $role === 'creator' ? Influencer::class : User::class;
        $u = $model::where('google_id', $g->getId())->orWhere('email', strtolower($g->getEmail()))->first();
        $new = false;
        if (! $u) {
            if (feature('waitlist_mode')) {
                return redirect('/')->with('error', __('ui.waitlist.closed'));
            }
            $new = true;
            $base = ['name' => $g->getName() ?: Str::before($g->getEmail(), '@'), 'email' => strtolower($g->getEmail()), 'password' => Str::random(40), 'google_id' => $g->getId(),
                'email_verified_at' => now(), 'status' => 'active', 'locale' => app()->getLocale(), 'referral_code' => strtoupper(Str::random(8))];
            $u = $role === 'creator'
                ? Influencer::create($base + ['username' => $this->username($g->getEmail())])
                : User::create($base + ['business_name' => $g->getName()]);
            app(Referrals::class)->attach($u, $r);
        } elseif (! $u->google_id) {
            $u->forceFill(['google_id' => $g->getId(), 'email_verified_at' => $u->email_verified_at ?? now()])->save();
        }
        abort_if($u->status === 'banned', 403);
        Auth::guard($role === 'creator' ? 'influencer' : 'web')->login($u, true);
        $r->session()->regenerate();

        return redirect()->route($new ? ($role === 'creator' ? 'creator.onboarding' : 'brand.onboarding') : ($role === 'creator' ? 'creator.home' : 'brand.home'));
    }

    private function username(string $email): string
    {
        $base = substr(preg_replace('/[^a-z0-9_.]/', '', strtolower(Str::before($email, '@'))), 0, 24) ?: 'creator';
        $u = $base;
        while (Influencer::where('username', $u)->exists()) {
            $u = $base.random_int(10, 9999);
        }

        return $u;
    }
}
