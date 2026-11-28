<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Superadmin → Settings → Blog: switch the blog off (404) or keep it live but out of Google (noindex). */
class BlogGate
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless((bool) setting('blog.enabled', true), 404);
        $res = $next($request);
        if (! setting('blog.indexable', true)) {
            $res->headers->set('X-Robots-Tag', 'noindex, follow');
        }

        return $res;
    }
}
