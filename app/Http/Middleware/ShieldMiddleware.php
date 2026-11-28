<?php

namespace App\Http\Middleware;

use App\Domain\Security\Shield;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Firewall + flood guard + device id. Runs before sessions, so attacks cost almost nothing. */
class ShieldMiddleware
{
    public function __construct(private readonly Shield $shield) {}

    public function handle(Request $r, Closure $next): Response
    {
        if ($this->shield->enabled() && (! app()->runningUnitTests() || config('kuyoto.shield_in_tests'))) {
            $ip = (string) $r->ip();
            if ($this->shield->banned($ip)) {
                return response('Access blocked. If this is a mistake, contact support.', 403, ['Content-Type' => 'text/plain', 'Retry-After' => '3600']);
            }
            if ($type = $this->shield->inspect($r)) {
                $this->shield->strike($r, $type);

                return response('Blocked by security filter.', 403, ['Content-Type' => 'text/plain']);
            }
            // Flood guard: page/API requests per IP per minute (static files never reach PHP).
            $per = (int) setting('security.max_requests_per_minute', 240);
            if ($per > 0 && RateLimiter::tooManyAttempts('flood:'.$ip, $per)) {
                $this->shield->strike($r, 'flood');

                return response('Too many requests. Please slow down.', 429, ['Retry-After' => '60', 'Content-Type' => 'text/plain']);
            }
            RateLimiter::hit('flood:'.$ip, 60);
        }
        $res = $next($r);
        // Anonymous device id: links accounts used on the same phone/PC (fake-account & self-booking checks).
        if (! $r->cookie('kuyoto_did') && method_exists($res, 'withCookie')) {
            $res->withCookie(cookie('kuyoto_did', Str::random(32), 60 * 24 * 730, null, null, null, true, false, 'lax'));
        }

        return $res;
    }
}
