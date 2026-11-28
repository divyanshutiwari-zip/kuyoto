<?php

namespace App\Domain\Growth;

use App\Domain\Ledger\Wallets;
use App\Models\AffiliateClick;
use App\Models\Affiliate;
use App\Models\AffiliateConversion;
use App\Models\Referral;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** User-to-user referrals + affiliate partners (cookie attribution, self-referral & device fraud checks). */
class Referrals
{
    public function attach(Model $newUser, Request $r): void
    {
        $code = strtoupper((string) ($r->input('ref') ?: $r->cookie('kuyoto_ref')));
        if ($code !== '') {
            foreach ([\App\Models\User::class, \App\Models\Influencer::class] as $cls) {
                if (($ref = $cls::where('referral_code', $code)->first()) && ! ($ref->is($newUser))) {
                    if ($ref->email !== $newUser->email && (! $ref->phone || $ref->phone !== $newUser->phone)) { // same person = same email or same (non-empty) phone
                        Referral::create(['referrer_type' => $ref->getMorphClass(), 'referrer_id' => $ref->id, 'referred_type' => $newUser->getMorphClass(), 'referred_id' => $newUser->getKey(), 'code' => $code]);
                        $newUser->forceFill(['referred_by_type' => class_basename($ref), 'referred_by_id' => $ref->id])->saveQuietly();
                    }
                    break;
                }
            }
        }
        if (($aff = $r->cookie('kuyoto_aff')) && ($a = Affiliate::where('code', $aff)->where('status', 'active')->first())) {
            $this->convert($a, $newUser, 'signup', 0, $r);
        }
    }

    /** Called when a referred user's first booking completes. */
    public function qualify(Model $referred): void
    {
        $ref = Referral::where('referred_type', $referred->getMorphClass())->where('referred_id', $referred->getKey())->where('status', 'pending')->first();
        if (! $ref) {
            return;
        }
        $reward = (int) setting('growth.referral_reward', 10000);
        $ref->update(['status' => 'rewarded', 'reward' => $reward, 'qualified_at' => now()]);
        if ($reward > 0 && $ref->referrer) {
            app(Wallets::class)->credit($ref->referrer, $reward, 'referral_reward', $ref);
            app(\App\Domain\Ledger\Ledger::class)->post([['marketing_expense', $reward, 0], [$ref->referrer instanceof \App\Models\Influencer ? 'creator_wallet' : 'brand_wallet', 0, $reward]], $ref, 'referral reward');
        }
    }

    public function click(Affiliate $a, Request $r): void
    {
        $ip = hash('sha256', $r->ip().config('app.key'));
        if (! AffiliateClick::where('affiliate_id', $a->id)->where('ip_hash', $ip)->where('created_at', '>', now()->subHour())->exists()) {
            AffiliateClick::create(['affiliate_id' => $a->id, 'ip_hash' => $ip, 'ua_hash' => hash('sha256', (string) $r->userAgent()), 'landing' => substr($r->fullUrl(), 0, 250), 'referer' => substr((string) $r->headers->get('referer'), 0, 250)]);
        }
    }

    public function convert(Affiliate $a, Model $subject, string $event, int $amount, ?Request $r = null): void
    {
        if ($a->email === ($subject->email ?? null)) {
            return; // self-referral
        }
        $commission = $a->commission_type === 'percent' ? (int) round($amount * $a->commission_value / 100) : (int) round($a->commission_value * 100);
        if ($event === 'signup') {
            $commission = (int) setting('growth.affiliate_signup_bounty', 0);
        }
        AffiliateConversion::firstOrCreate(['affiliate_id' => $a->id, 'convertible_type' => $subject->getMorphClass(), 'convertible_id' => $subject->getKey(), 'event' => $event], ['amount' => $amount, 'commission' => $commission, 'status' => 'pending']);
    }
}
