<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** last_active_at at most every 5 min per actor (cheap "kaun kitna active" analytics). */
class TrackActivity
{
    public function handle(Request $request, Closure $next)
    {
        foreach (['web', 'influencer'] as $g) {
            if (($u = $request->user($g)) && Cache::add("act.$g.{$u->id}", 1, 300)) {
                $u->forceFill(['last_active_at' => now()])->saveQuietly();
            }
        }

        return $next($request);
    }
}
