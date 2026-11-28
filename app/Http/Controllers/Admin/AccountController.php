<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class AccountController extends Controller
{
    public function show(Request $r)
    {
        $a = $r->user('admin');

        return Inertia::render('Admin/Account', ['me' => $a->only('name', 'email', 'theme', 'last_login_at', 'last_login_ip'),
            'logins' => \App\Models\AdminLogin::where('admin_id', $a->id)->latest('created_at')->limit(15)->get(['ip', 'user_agent', 'success', 'created_at'])]);
    }

    public function update(Request $r)
    {
        $a = $r->user('admin');
        $d = $r->validate(['name' => 'required|string|max:80', 'theme' => 'required|in:dark,light,system',
            'current_password' => 'nullable|required_with:password|string', 'password' => ['nullable', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()]]);
        if (! empty($d['password'])) {
            abort_unless(Hash::check($d['current_password'], $a->password), 422, 'Current password is wrong.');
            $a->password = $d['password'];
        }
        $a->fill(['name' => $d['name'], 'theme' => $d['theme']])->save();

        return $this->ok('Account updated.');
    }
}
