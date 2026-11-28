<?php

namespace App\Domain\Security;

/**
 * "Continue with Google" — switched on/off and configured from Superadmin → Settings → Login & sign-up.
 * Keys saved in the CMS win over .env, so the owner never has to touch the server to enable it.
 */
class GoogleLogin
{
    public function enabled(): bool
    {
        $on = (bool) setting('auth.google_enabled', false) || feature('google_login');

        return $on && $this->clientId() !== '' && $this->secret() !== '';
    }

    public function clientId(): string
    {
        return trim((string) (setting('auth.google_client_id') ?: config('services.google.client_id')));
    }

    public function secret(): string
    {
        return trim((string) (setting('auth.google_client_secret') ?: config('services.google.client_secret')));
    }

    /** Push the CMS keys into Socialite's config (redirect URL follows the current domain). */
    public function configure(): void
    {
        config(['services.google.client_id' => $this->clientId(), 'services.google.client_secret' => $this->secret(),
            'services.google.redirect' => route('google.callback')]);
    }
}
