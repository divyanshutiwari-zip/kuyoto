<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Suspended/banned brands are logged out; suspended creators keep access to their moderation centre to appeal. */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next, string $guard = 'web')
    {
        $u = $request->user($guard);
        if ($u && $u->status === 'banned') {
            auth($guard)->logout();

            return redirect('/')->with('error', __('ui.auth.banned'));
        }
        if ($u && $guard === 'web' && $u->status !== 'active') {
            auth($guard)->logout();

            return redirect()->route('login')->with('error', __('ui.auth.inactive'));
        }
        if ($u && $guard === 'influencer' && $u->status === 'suspended' && ! $request->routeIs('creator.moderation*', 'creator.logout', 'creator.support*', 'api.creator.moderation*', 'api.creator.support*')) {
            return redirect()->route('creator.moderation');
        }

        return $next($request);
    }
}
