<?php

namespace App\Domain\Trust;

use App\Models\BlacklistEntry;
use Illuminate\Support\Facades\Cache;

/** Blocklist checks for signups & chat (emails, disposable domains, phones, IPs, handles). */
class Blacklist
{
    private function map(): array
    {
        return Cache::remember('blacklist', 600, fn () => BlacklistEntry::get(['type', 'value'])->groupBy('type')->map(fn ($g) => $g->pluck('value')->all())->all());
    }

    public function blocked(?string $email = null, ?string $phone = null, ?string $ip = null, ?string $handle = null): bool
    {
        $m = $this->map();
        $email = mb_strtolower((string) $email);
        $domain = str_contains($email, '@') ? substr(strrchr($email, '@'), 1) : '';
        $defaults = ['mailinator.com', 'tempmail.com', '10minutemail.com', 'guerrillamail.com', 'yopmail.com', 'trashmail.com', 'sharklasers.com', 'getnada.com', 'temp-mail.org', 'dispostable.com'];

        return ($email && in_array($email, $m['email'] ?? [], true))
            || ($domain && (in_array($domain, $m['email_domain'] ?? [], true) || (setting('trust.block_disposable_email', true) && in_array($domain, $defaults, true))))
            || ($phone && in_array(preg_replace('/\D/', '', $phone), array_map(fn ($p) => preg_replace('/\D/', '', $p), $m['phone'] ?? []), true))
            || ($ip && in_array($ip, $m['ip'] ?? [], true))
            || ($handle && in_array(mb_strtolower(ltrim($handle, '@')), $m['handle'] ?? [], true));
    }
}
