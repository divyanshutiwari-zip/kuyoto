<?php

namespace App\Http\Middleware;

use App\Domain\Api\ApiKeys;
use Closure;
use Illuminate\Http\Request;

class ApiKeyAuth
{
    public function handle(Request $request, Closure $next, ?string $ability = null)
    {
        abort_unless(feature('api_access'), 404);
        $key = app(ApiKeys::class)->find($request->bearerToken() ?: $request->header('X-Api-Key'));
        abort_unless($key, 401, 'Invalid API key');
        abort_if($ability && ! in_array($ability, $key->abilities ?? [], true) && ! in_array('*', $key->abilities ?? [], true), 403);
        $key->forceFill(['last_used_at' => now()])->saveQuietly();
        $request->attributes->set('api_key', $key);

        return $next($request);
    }
}
