<?php

namespace App\Http\Middleware;

use App\Domain\Growth\Referrals;
use App\Models\Affiliate;
use Closure;
use Illuminate\Http\Request;

/** ?aff=CODE → affiliate cookie (attribution window from settings); ?ref=CODE → referral cookie. */
class TrackAffiliate
{
    public function handle(Request $request, Closure $next)
    {
        $r = $next($request);
        $days = (int) setting('growth.attribution_days', 30) * 1440;
        if (($code = $request->query('aff')) && preg_match('/^[A-Za-z0-9_-]{3,20}$/', $code) && ($a = Affiliate::where('code', $code)->where('status', 'active')->first())) {
            app(Referrals::class)->click($a, $request);
            $r->headers->setCookie(cookie('kuyoto_aff', $code, $days));
        }
        if (($ref = $request->query('ref')) && preg_match('/^[A-Za-z0-9]{6,16}$/', $ref)) {
            $r->headers->setCookie(cookie('kuyoto_ref', strtoupper($ref), $days));
        }

        return $r;
    }
}
