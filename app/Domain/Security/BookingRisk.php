<?php

namespace App\Domain\Security;

use App\Domain\Moderation\Moderation;
use App\Models\Booking;
use App\Models\Influencer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/**
 * Fake-booking guard. Every booking request gets a risk score (0–100) from simple, explainable signals:
 *   new account · unverified phone/email · throw-away email · burst of requests · many unanswered/cancelled requests
 *   · same phone/PC as the creator (self-booking) · many brand accounts on one device · junk brief · contact details in brief.
 * ≥ "hold" score → the request waits for a quick check in Superadmin → Security (creator is not disturbed).
 * ≥ "block" score → refused. Hard limits (open unpaid requests, requests per hour) always apply.
 * All thresholds live in Superadmin → Settings → Security.
 */
class BookingRisk
{
    public function __construct(private readonly Devices $devices) {}

    /** @return array{score:int, reasons:array, action:string} action: allow|hold|block */
    public function assess(User $brand, Influencer $creator, string $brief, ?Request $r = null): array
    {
        $r ??= request();
        if (! setting('security.booking_risk', true)) {
            return ['score' => 0, 'reasons' => [], 'action' => 'allow'];
        }
        if ($brand->is_trusted ?? false) {
            return ['score' => 0, 'reasons' => ['trusted'], 'action' => 'allow'];
        }
        $owner = $brand->id;
        $s = 0;
        $why = [];
        $add = function (int $pts, string $reason) use (&$s, &$why) {
            $s += $pts;
            $why[] = $reason;
        };

        // Hard limits first.
        $open = Booking::where('user_id', $owner)->whereIn('state', ['requested', 'countered', 'accepted', 'payment_pending'])->whereNull('paid_at')->count();
        if ($open >= (int) setting('security.max_open_requests', 6)) {
            throw ValidationException::withMessages(['risk' => __('ui.security.too_many_open', ['n' => $open])]);
        }
        $lastHour = Booking::where('user_id', $owner)->where('created_at', '>=', now()->subHour())->count();
        if ($lastHour >= (int) setting('security.max_requests_per_hour', 8)) {
            throw ValidationException::withMessages(['risk' => __('ui.security.slow_down')]);
        }
        $same = $this->devices->shared($brand, $creator);
        if ($same['device']) {
            app(Shield::class)->log('self_booking', $r, ['creator' => $creator->id], null, $brand);
            throw ValidationException::withMessages(['risk' => __('ui.security.self_booking')]);
        }

        // Scored signals.
        $age = $brand->created_at?->diffInMinutes(now()) ?? 0;
        $age < 60 ? $add(20, 'new_account_1h') : ($age < 1440 ? $add(8, 'new_account_24h') : null);
        $brand->phone_verified_at ?: $add(15, 'phone_unverified');
        $brand->email_verified_at ?: $add(8, 'email_unverified');
        if ($this->disposable((string) $brand->email)) {
            $add(30, 'disposable_email');
        }
        $lastHour >= 3 && $add(15, 'burst_'.$lastHour.'_per_hour');
        $hist = Booking::where('user_id', $owner)->where('created_at', '>=', now()->subDays(30))->selectRaw("count(*) as n, sum(case when state in ('rejected','expired','cancelled') then 1 else 0 end) as bad, sum(case when paid_at is not null then 1 else 0 end) as paid")->first();
        if ((int) $hist->n >= 4 && (int) $hist->paid === 0 && (int) $hist->bad / max(1, (int) $hist->n) >= 0.6) {
            $add(25, 'many_unpaid_dead_requests');
        }
        $same['ip'] && $add(30, 'same_ip_as_creator');
        if (($n = $this->devices->accountsOnDevice($r, 'user')) >= 3) {
            $add(20, 'brand_accounts_on_device_'.$n);
        }
        if ($this->junk($brief)) {
            $add(15, 'junk_brief');
        }
        if (app(Moderation::class)->scanner()->scan($brief)) { // asking to move off-platform is a classic scam sign
            $add(10, 'contact_in_brief');
        }
        // Owner's manual watch-list (risk_score set on the brand from Superadmin).
        (int) $brand->risk_score > 0 && $add((int) $brand->risk_score, 'manual_flag');

        $s = min(100, $s);
        $action = $s >= (int) setting('security.risk_block', 85) ? 'block' : ($s >= (int) setting('security.risk_hold', 55) ? 'hold' : 'allow');

        return ['score' => $s, 'reasons' => $why, 'action' => $action];
    }

    public function disposable(string $email): bool
    {
        $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));
        if ($domain === '') {
            return false;
        }
        $list = Cache::remember('sec.disposable', 3600, fn () => array_map('strtolower', array_map('trim', (array) setting('security.blocked_email_domains', self::DISPOSABLE))));

        return in_array($domain, $list, true);
    }

    /** "asdf asdf", "aaaaaaaa", "test test test" style briefs. */
    private function junk(string $t): bool
    {
        $t = mb_strtolower(trim($t));
        if (mb_strlen($t) < 25) {
            return true;
        }
        $words = preg_split('/\s+/u', $t) ?: [];
        $unique = count(array_unique($words));
        $letters = preg_replace('/[^a-z\p{Devanagari}]/u', '', $t);
        $distinct = count(array_unique(mb_str_split($letters ?: 'x')));

        return $unique <= 3 || $distinct <= 5 || preg_match('/\b(test|asdf|qwerty|dummy|fake)\b.*\b(test|asdf|qwerty|dummy|fake)\b/', $t) === 1;
    }

    public const DISPOSABLE = ['mailinator.com', 'guerrillamail.com', 'guerrillamail.info', 'sharklasers.com', '10minutemail.com', 'tempmail.com', 'temp-mail.org', 'yopmail.com',
        'trashmail.com', 'getnada.com', 'dispostable.com', 'maildrop.cc', 'mintemail.com', 'throwawaymail.com', 'fakeinbox.com', 'mohmal.com', 'emailondeck.com', 'tempail.com',
        'moakt.com', 'mail.tm', 'tmail.ws', 'burnermail.io', 'mailnesia.com', 'spamgourmet.com', 'tempr.email', 'discard.email', 'inboxkitten.com', 'emailfake.com', 'byom.de', 'cs.email'];
}
