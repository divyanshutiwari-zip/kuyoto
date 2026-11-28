<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Hidden admin: IP allow-list → 404 (existence never revealed), admin guard, noindex. */
class AdminArea
{
    public function handle(Request $request, Closure $next)
    {
        $allow = array_filter(array_merge(config('kuyoto.admin_ip_allowlist', []), (array) setting('admin.ip_allowlist', [])));
        if ($allow !== [] && ! in_array($request->ip(), $allow, true)) {
            abort(404);
        }
        auth()->shouldUse('admin');
        $r = $next($request);
        $r->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $r->headers->set('Cache-Control', 'no-store');

        return $r;
    }
}
