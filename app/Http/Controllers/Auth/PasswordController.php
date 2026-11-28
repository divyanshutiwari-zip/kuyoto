<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PasswordController extends Controller
{
    private function broker(string $role)
    {
        return Password::broker($role === 'creator' ? 'influencers' : 'users');
    }

    public function request(string $role)
    {
        return Inertia::render('Auth/ForgotPassword', ['role' => $role]);
    }

    public function email(Request $r, string $role)
    {
        $r->validate(['email' => 'required|email|max:190']);
        $this->broker($role)->sendResetLink(['email' => strtolower($r->input('email'))]);

        // Same answer whether or not the email exists (no account enumeration).
        return back()->with('success', __('ui.auth.reset_sent'));
    }

    public function reset(Request $r, string $role, string $token)
    {
        return Inertia::render('Auth/ResetPassword', ['role' => $role, 'token' => $token, 'email' => (string) $r->query('email')]);
    }

    public function update(Request $r, string $role)
    {
        $d = $r->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', Rule::min(8)->letters()->numbers()]]);
        $status = $this->broker($role)->reset(['email' => strtolower($d['email']), 'password' => $d['password'], 'password_confirmation' => $r->input('password_confirmation'), 'token' => $d['token']],
            function ($user, $password) {
                $user->forceFill(['password' => $password, 'remember_token' => \Illuminate\Support\Str::random(60)])->save();
            });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return redirect()->route($role === 'creator' ? 'creator.login' : 'login')->with('success', __('ui.auth.reset_done'));
    }
}
