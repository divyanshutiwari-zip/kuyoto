<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminTwoFactor
{
    public function handle(Request $request, Closure $next)
    {
        $a = $request->user('admin');
        if (! $a) {
            return redirect()->route('admin.login');
        }
        if ($a->status !== 'active') {
            auth('admin')->logout();
            abort(403);
        }
        if (! $a->two_factor_confirmed_at) {
            return redirect()->route('admin.2fa.setup');
        }
        if (! $request->session()->get('admin_2fa')) {
            return redirect()->route('admin.2fa');
        }
        $idle = (int) setting('admin.session_idle_minutes', 60);
        if ($idle > 0 && ($last = $request->session()->get('admin_seen')) && now()->timestamp - $last > $idle * 60) {
            auth('admin')->logout();
            $request->session()->forget(['admin_2fa', 'admin_seen']);

            return redirect()->route('admin.login');
        }
        $request->session()->put('admin_seen', now()->timestamp);

        return $next($request);
    }
}
