<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $r = $next($request);
        $h = $r->headers;
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self), payment=(self)');
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        $extra = trim((string) setting('security.csp_extra', ''));
        $dev = app()->environment('local') ? $this->devOrigins() : '';
        $h->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "img-src 'self' data: blob: https:".$dev,
            "media-src 'self' https:",
            "style-src 'self' 'unsafe-inline'".$dev,
            "font-src 'self' data:".$dev,
            "script-src 'self' 'unsafe-inline' 'wasm-unsafe-eval' https://checkout.razorpay.com https://sdk.cashfree.com https://challenges.cloudflare.com https://www.googletagmanager.com https://connect.facebook.net {$extra}{$dev}",
            "frame-src 'self' https://api.razorpay.com https://checkout.razorpay.com https://*.cashfree.com https://www.instagram.com https://www.youtube-nocookie.com https://challenges.cloudflare.com",
            "connect-src 'self' https://lumberjack.razorpay.com https://*.cashfree.com https://www.google-analytics.com https://*.google-analytics.com https://www.facebook.com https://challenges.cloudflare.com wss: {$extra}{$dev}",
            "worker-src 'self' blob:",
            "base-uri 'self'", "form-action 'self' https://api.razorpay.com", "frame-ancestors 'self'",
        ]));

        return $r;
    }

    /** Vite dev server origins. Browsers can't match IPv6 literals ([::1]) in CSP, so we read the real origin from public/hot. */
    private function devOrigins(): string
    {
        $o = ['http://localhost:5173', 'http://127.0.0.1:5173'];
        $hot = public_path('hot');
        if (is_file($hot) && ($u = trim((string) file_get_contents($hot))) !== '') {
            $o[] = rtrim($u, '/');
        }
        $o = array_unique($o);
        $ws = array_map(fn ($x) => preg_replace('#^http#', 'ws', $x), $o);

        return ' '.implode(' ', array_merge($o, $ws));
    }
}
