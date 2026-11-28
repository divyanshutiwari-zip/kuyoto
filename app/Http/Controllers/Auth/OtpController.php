<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Security\Otp;
use App\Http\Controllers\Controller;
use App\Models\Influencer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** Phone/email OTP: passwordless login, and verifying email/phone on an existing account. */
class OtpController extends Controller
{
    public function __construct(private readonly Otp $otp) {}

    private function identifier(string $v): array
    {
        $v = trim($v);
        if (filter_var($v, FILTER_VALIDATE_EMAIL)) {
            return ['email', strtolower($v)];
        }
        $digits = preg_replace('/\D/', '', $v);
        $digits = strlen($digits) === 12 && str_starts_with($digits, '91') ? substr($digits, 2) : $digits;
        if (preg_match('/^[6-9]\d{9}$/', $digits)) {
            return ['phone', $digits];
        }
        throw ValidationException::withMessages(['identifier' => __('ui.auth.otp_bad_identifier')]);
    }

    /** Send for login (role) or for verification (purpose=verify, logged in). */
    public function send(Request $r)
    {
        $d = $r->validate(['identifier' => 'required|string|max:190', 'purpose' => 'required|in:login,verify', 'role' => 'required|in:brand,creator']);
        abort_if($d['purpose'] === 'login' && ! setting('auth.otp_login', setting('security.otp_login', true)), 404);
        [$field, $value] = $this->identifier($d['identifier']);
        $model = $d['role'] === 'creator' ? Influencer::class : User::class;
        if ($d['purpose'] === 'login' && ! $model::where($field, $value)->exists()) {
            // Don't reveal whether an account exists: pretend we sent it.
            return back()->with('success', __('ui.auth.otp_sent'));
        }
        if ($d['purpose'] === 'verify') {
            $u = $r->user($d['role'] === 'creator' ? 'influencer' : 'web') ?? abort(401);
            abort_unless($u->{$field} === $value, 422, __('ui.auth.otp_not_yours'));
        }
        $this->otp->send($value, $d['purpose'].':'.$d['role'], $field);

        return back()->with('success', __('ui.auth.otp_sent'));
    }

    public function login(Request $r)
    {
        $d = $r->validate(['identifier' => 'required|string|max:190', 'code' => 'required|digits:6', 'role' => 'required|in:brand,creator']);
        abort_unless(setting('auth.otp_login', setting('security.otp_login', true)), 404);
        [$field, $value] = $this->identifier($d['identifier']);
        if (! $this->otp->verify($value, 'login:'.$d['role'], $d['code'])) {
            throw ValidationException::withMessages(['code' => __('ui.auth.otp_wrong')]);
        }
        $guard = $d['role'] === 'creator' ? 'influencer' : 'web';
        $u = ($d['role'] === 'creator' ? Influencer::class : User::class)::where($field, $value)->first() ?? throw ValidationException::withMessages(['code' => __('ui.auth.otp_wrong')]);
        if ($u->status === 'banned') {
            throw ValidationException::withMessages(['code' => __('ui.auth.banned')]);
        }
        app(\App\Domain\Security\Devices::class)->link($r, $u);
        $u->forceFill([$field.'_verified_at' => $u->{$field.'_verified_at'} ?? now(), 'last_active_at' => now()])->save();
        Auth::guard($guard)->login($u, true);
        $r->session()->regenerate();

        return redirect()->intended($d['role'] === 'creator' ? route('creator.home') : route('brand.home'));
    }

    public function verify(Request $r)
    {
        $d = $r->validate(['identifier' => 'required|string|max:190', 'code' => 'required|digits:6', 'role' => 'required|in:brand,creator']);
        [$field, $value] = $this->identifier($d['identifier']);
        $u = $r->user($d['role'] === 'creator' ? 'influencer' : 'web') ?? abort(401);
        if ($u->{$field} !== $value || ! $this->otp->verify($value, 'verify:'.$d['role'], $d['code'])) {
            throw ValidationException::withMessages(['code' => __('ui.auth.otp_wrong')]);
        }
        $u->forceFill([$field.'_verified_at' => now()])->save();

        return back()->with('success', __('ui.auth.verified_'.$field));
    }
}
