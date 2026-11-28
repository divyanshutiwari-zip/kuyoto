<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * First-touch marketing attribution (v1.7): remembers where a visitor came from — UTM tags or the
 * referring site — for 30 days in a small cookie, so signups and bookings can be credited in Analytics.
 * No personal data: just source / medium / campaign / landing path.
 */
class Attribution
{
    public const COOKIE = 'k_src';

    public function handle(Request $request, Closure $next)
    {
        $res = $next($request);
        if ($request->isMethod('get') && ! $request->cookie(self::COOKIE) && ! $request->ajax() && ! $request->header('X-Inertia')) {
            $src = self::detect($request);
            if ($src) {
                $res->headers->setCookie(Cookie::make(self::COOKIE, json_encode($src), 60 * 24 * 30, null, null, null, true, false, 'lax'));
            }
        }

        return $res;
    }

    public static function detect(Request $r): ?array
    {
        $utm = array_filter(['s' => $r->query('utm_source'), 'm' => $r->query('utm_medium'), 'c' => $r->query('utm_campaign')]);
        if ($r->query('ref')) {
            $utm += ['s' => 'referral', 'c' => mb_substr((string) $r->query('ref'), 0, 40)];
        }
        if (! $utm) {
            $ref = (string) $r->headers->get('referer', '');
            $host = parse_url($ref, PHP_URL_HOST);
            if (! $host || $host === $r->getHost()) {
                return ['s' => 'direct', 'l' => mb_substr($r->path(), 0, 80)];
            }
            $map = ['google.' => ['google', 'organic'], 'bing.' => ['bing', 'organic'], 'instagram.' => ['instagram', 'social'], 'facebook.' => ['facebook', 'social'], 'fb.' => ['facebook', 'social'],
                'youtube.' => ['youtube', 'social'], 't.co' => ['twitter', 'social'], 'whatsapp.' => ['whatsapp', 'social'], 'linkedin.' => ['linkedin', 'social'], 'chatgpt.' => ['chatgpt', 'ai'], 'perplexity.' => ['perplexity', 'ai']];
            foreach ($map as $k => [$s, $m]) {
                if (str_contains($host, $k)) {
                    return ['s' => $s, 'm' => $m, 'l' => mb_substr($r->path(), 0, 80)];
                }
            }

            return ['s' => mb_substr(preg_replace('/^www\./', '', $host), 0, 60), 'm' => 'referral', 'l' => mb_substr($r->path(), 0, 80)];
        }

        return array_map(fn ($v) => mb_substr((string) $v, 0, 60), $utm) + ['l' => mb_substr($r->path(), 0, 80)];
    }

    /** Current visitor's source (for tracking signups/bookings). */
    public static function current(): array
    {
        $c = request()?->cookie(self::COOKIE);
        $v = $c ? json_decode((string) $c, true) : null;

        return is_array($v) ? array_intersect_key($v, array_flip(['s', 'm', 'c', 'l'])) : ['s' => 'direct'];
    }
}
