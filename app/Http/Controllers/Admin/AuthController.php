<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Security\Totp;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Admin auth: password → mandatory TOTP 2FA. Generic errors only, every attempt logged. */
class AuthController extends Controller
{
    public function show(Request $r)
    {
        if ($r->user('admin') && $r->session()->get('admin_2fa')) {
            return redirect()->route('admin.dashboard');
        }

        return Inertia::render('Admin/Auth/Login');
    }

    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email|max:190', 'password' => 'required|string|max:200']);
        $admin = Admin::where('email', strtolower($d['email']))->first();
        $ok = $admin && $admin->status === 'active' && Auth::guard('admin')->attempt(['email' => strtolower($d['email']), 'password' => $d['password']], false);
        AdminLogin::create(['admin_id' => $admin?->id, 'email' => strtolower($d['email']), 'ip' => $r->ip(), 'user_agent' => substr((string) $r->userAgent(), 0, 250), 'success' => $ok]);
        if (! $ok) {
            throw ValidationException::withMessages(['email' => 'These credentials do not match.']);
        }
        $r->session()->regenerate();
        $r->session()->forget('admin_2fa');

        return $admin->two_factor_confirmed_at ? redirect()->route('admin.2fa') : redirect()->route('admin.2fa.setup');
    }

    public function setup(Request $r)
    {
        $a = $r->user('admin');
        if ($a->two_factor_confirmed_at) {
            return redirect()->route('admin.2fa');
        }
        $secret = $r->session()->get('admin_2fa_pending') ?: Totp::secret();
        $r->session()->put('admin_2fa_pending', $secret);

        return Inertia::render('Admin/Auth/TwoFactorSetup', ['secret' => $secret, 'uri' => Totp::uri($secret, $a->email, (string) setting('site.name', 'Kuyoto').' Admin')]);
    }

    public function confirmSetup(Request $r)
    {
        $r->validate(['code' => 'required|digits:6']);
        $secret = (string) $r->session()->get('admin_2fa_pending');
        if ($secret === '' || ! Totp::verify($secret, $r->input('code'))) {
            throw ValidationException::withMessages(['code' => 'Wrong code — check your phone clock and try again.']);
        }
        $a = $r->user('admin');
        $a->forceFill(['two_factor_secret' => encrypt($secret), 'two_factor_confirmed_at' => now()])->save();
        $r->session()->forget('admin_2fa_pending');
        $this->pass($r, $a);

        return redirect()->route('admin.dashboard')->with('success', '2FA is on. Welcome!');
    }

    public function challenge(Request $r)
    {
        if ($r->session()->get('admin_2fa')) {
            return redirect()->route('admin.dashboard');
        }

        return Inertia::render('Admin/Auth/TwoFactor');
    }

    public function verify(Request $r)
    {
        $r->validate(['code' => 'required|digits:6']);
        $a = $r->user('admin');
        $secret = rescue(fn () => decrypt($a->two_factor_secret), '', false);
        if (! $secret || ! Totp::verify($secret, $r->input('code'))) {
            AdminLogin::create(['admin_id' => $a->id, 'email' => $a->email, 'ip' => $r->ip(), 'user_agent' => substr((string) $r->userAgent(), 0, 250), 'success' => false]);
            throw ValidationException::withMessages(['code' => 'Invalid code.']);
        }
        $this->pass($r, $a);

        return redirect()->intended(route('admin.dashboard'));
    }

    private function pass(Request $r, Admin $a): void
    {
        $r->session()->regenerate();
        $r->session()->put('admin_2fa', true);
        $r->session()->put('admin_seen', now()->timestamp);
        $a->forceFill(['last_login_at' => now(), 'last_login_ip' => $r->ip()])->save();
        app(Audit::class)->log('admin.login', $a, null, null, $a);
    }

    public function logout(Request $r)
    {
        Auth::guard('admin')->logout();
        $r->session()->forget(['admin_2fa', 'admin_seen']);
        $r->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
