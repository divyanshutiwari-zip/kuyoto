<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

class HandleRedirects
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET')) {
            try {
                $map = Cache::remember('redirects.map', 600, fn () => Redirect::where('is_active', true)->get(['id', 'from_path', 'to_url', 'status_code'])->keyBy('from_path')->all());
                $path = '/'.ltrim($request->path(), '/');
                if (isset($map[$path])) {
                    Redirect::whereKey($map[$path]->id)->increment('hits');

                    return redirect($map[$path]->to_url, $map[$path]->status_code);
                }
            } catch (Throwable) {
            }
        }

        return $next($request);
    }
}
