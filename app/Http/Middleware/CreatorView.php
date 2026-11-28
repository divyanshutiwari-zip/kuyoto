<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Inside the creator panel, booking requests held for a safety check are invisible until Kuyoto releases them. */
class CreatorView
{
    public function handle(Request $r, Closure $next)
    {
        app()->instance('kuyoto.creator_view', true);
        try {
            return $next($r);
        } finally {
            app()->forgetInstance('kuyoto.creator_view'); // long-running workers (Octane/queue) must not leak this
        }
    }
}
