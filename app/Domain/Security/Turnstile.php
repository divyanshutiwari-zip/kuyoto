<?php

namespace App\Domain\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/** Cloudflare Turnstile (free, privacy-friendly CAPTCHA). Only enforced when the `turnstile` flag is on and keys exist. */
class Turnstile
{
    public function verify(Request $r): void
    {
        $secret = (string) config('services.turnstile.secret');
        if (! self::on() || $secret === '') {
            return;
        }
        $ok = rescue(fn () => Http::asForm()->timeout(6)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret' => $secret, 'response' => (string) $r->input('cf-turnstile-response'), 'remoteip' => $r->ip(),
        ])->json('success') === true, false, false);
        if (! $ok) {
            app(Shield::class)->log('captcha_fail', $r);
            throw ValidationException::withMessages(['captcha' => __('ui.auth.captcha')]);
        }
    }

    /** On when the owner ticks it in Integrations (or the legacy `turnstile` feature flag) and keys exist. */
    public static function on(): bool
    {
        return ((bool) setting('security.captcha', false) || feature('turnstile')) && config('services.turnstile.site_key') && config('services.turnstile.secret');
    }
}
