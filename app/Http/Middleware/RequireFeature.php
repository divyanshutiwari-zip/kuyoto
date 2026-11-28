<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** `flag:name` — the route only exists while the superadmin has the feature switched on. */
class RequireFeature
{
    public function handle(Request $request, Closure $next, string $feature)
    {
        abort_unless(feature($feature, $request->user('influencer') ?? $request->user('web')), 404);

        return $next($request);
    }
}
