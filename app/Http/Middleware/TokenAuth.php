<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use App\Models\Influencer;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/** Bearer-token sign-in for the mobile app. `api.token:brand` / `api.token:creator` / `api.token` (either). */
class TokenAuth
{
    public function handle(Request $request, Closure $next, ?string $role = null)
    {
        $t = ApiToken::findByPlain($request->bearerToken());
        $owner = $t?->tokenable;
        $is = $owner instanceof Influencer ? 'creator' : ($owner instanceof User ? 'brand' : null);
        if ($role === 'optional') { // public content: a valid token personalises it, no token is fine
            if (! $t || ! $is || $owner->status === 'banned') {
                return $next($request);
            }
            $role = null;
        }
        if (! $t || ! $is || ($role && $role !== $is) || $owner->status === 'banned') {
            return response()->json(['ok' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (! $t->last_used_at || $t->last_used_at->lt(now()->subMinutes(5))) {
            $t->forceFill(['last_used_at' => now()])->saveQuietly();
        }
        auth($is === 'creator' ? 'influencer' : 'web')->setUser($owner);
        $request->attributes->set('api_token', $t);
        $request->attributes->set('api_role', $is);

        return $next($request);
    }
}
