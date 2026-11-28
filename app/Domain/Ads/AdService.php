<?php

namespace App\Domain\Ads;

use App\Domain\Audit\Audit;
use App\Domain\Ledger\Ledger;
use App\Domain\Notify\Notifier;
use App\Domain\Verification\VerificationRules;
use App\Models\Ad;
use App\Models\AdSlot;
use App\Models\AdStatDaily;
use App\Models\Credit;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Self-serve paid ads (owner decision D3) for brands AND creators:
 * create → quote → pay (wallet/gateway/credits) → admin approval → serve (targeting + rotation) → stats.
 * Every ad renders with a visible "Sponsored" label and rel="sponsored".
 */
class AdService
{
    public function quote(AdSlot $slot, string $from, string $to, int $budget = 0): int
    {
        $days = max(1, (int) \Carbon\Carbon::parse($from)->diffInDays(\Carbon\Carbon::parse($to)) + 1);

        return match ($slot->pricing_model) {
            'fixed_day' => $slot->price * $days,
            default => max($budget, $slot->price), // cpc / cpm are prepaid budgets
        };
    }

    public function create(Model $advertiser, AdSlot $slot, array $d): Ad
    {
        if (! feature('ads_enabled')) {
            throw ValidationException::withMessages(['ad' => __('ui.ads.disabled')]);
        }
        $who = $advertiser instanceof \App\Models\Influencer ? 'creator' : 'brand';
        if (! in_array($who, (array) setting('ads.who_can_buy', ['brand', 'creator']), true)) {
            throw ValidationException::withMessages(['ad' => __('ui.ads.disabled')]);
        }
        if ($m = app(VerificationRules::class)->missing($advertiser, 'ads.create')) {
            throw ValidationException::withMessages(['verify' => __('ui.verify.needed', ['items' => implode(', ', $m)])]);
        }

        return Ad::create(['advertiser_type' => $advertiser->getMorphClass(), 'advertiser_id' => $advertiser->getKey(), 'ad_slot_id' => $slot->id] + $d + [
            'budget' => $this->quote($slot, $d['starts_on'], $d['ends_on'], (int) ($d['budget'] ?? 0)), 'status' => 'pending_payment']);
    }

    /** Free quota from plan credits (e.g. Pro = 2 free banners). Returns true if covered. */
    public function payWithCredits(Ad $ad): bool
    {
        $owner = $ad->advertiser;
        $bal = (int) Credit::where('owner_type', $owner->getMorphClass())->where('owner_id', $owner->getKey())->where('type', 'ad')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->sum('amount');
        if ($bal < 1) {
            return false;
        }
        Credit::create(['owner_type' => $owner->getMorphClass(), 'owner_id' => $owner->getKey(), 'type' => 'ad', 'amount' => -1, 'reason' => 'ad '.$ad->public_id]);
        $ad->update(['status' => 'in_review']);

        return true;
    }

    public function markPaid(Ad $ad, Payment $p, string $source): void
    {
        app(Ledger::class)->post([[$source, $p->amount, 0], ['ads_revenue', 0, $p->amount]], $p, 'ad '.$ad->public_id);
        $ad->update(['status' => setting('ads.require_approval', true) ? 'in_review' : 'approved', 'payment_id' => $p->id]);
    }

    public function approve(Ad $ad, object $admin): void
    {
        $ad->update(['status' => 'approved', 'approved_by' => $admin->id, 'approved_at' => now(), 'rejection_reason' => null]);
        app(Audit::class)->log('ads.approved', $ad, null, null, $admin);
        app(Notifier::class)->send($ad->advertiser, 'ads.approved', ['title' => $ad->title, 'url' => '/']);
        Cache::forget('ads.slot.'.$ad->ad_slot_id);
    }

    public function reject(Ad $ad, string $reason, object $admin): void
    {
        $ad->update(['status' => 'rejected', 'rejection_reason' => $reason]);
        app(Audit::class)->log('ads.rejected', $ad, null, ['reason' => $reason], $admin);
        app(Notifier::class)->send($ad->advertiser, 'ads.rejected', ['title' => $ad->title, 'reason' => $reason, 'url' => '/']);
    }

    /** Rotation + targeting; counts impressions in cache, flushed daily by command. */
    public function serve(string $slotKey, array $ctx = []): ?array
    {
        $slot = Cache::remember('ads.slotkey.'.$slotKey, 300, fn () => AdSlot::where('key', $slotKey)->where('is_active', true)->first());
        if (! $slot || ! feature('ads_enabled')) {
            return null;
        }
        $ads = Cache::remember('ads.slot.'.$slot->id, 120, fn () => Ad::serving()->where('ad_slot_id', $slot->id)->limit(max(1, $slot->max_active))->get());
        $ads = $ads->filter(function (Ad $a) use ($ctx) {
            $t = $a->targeting ?? [];
            if (! empty($t['cities']) && ! empty($ctx['city_id']) && ! in_array((int) $ctx['city_id'], array_map('intval', $t['cities']), true)) {
                return false;
            }
            if (! empty($t['categories']) && ! empty($ctx['category_id']) && ! in_array((int) $ctx['category_id'], array_map('intval', $t['categories']), true)) {
                return false;
            }
            if ($a->budget && $a->spent >= $a->budget && $a->adSlot?->pricing_model !== 'fixed_day') {
                return false;
            }

            return true;
        })->values();
        if ($ads->isEmpty()) {
            return null;
        }
        $ad = $ads[random_int(0, $ads->count() - 1)];
        Cache::increment('ads.imp.'.$ad->id);

        return ['id' => $ad->public_id, 'title' => $ad->title, 'image' => media_url($ad->image_path), 'image_mobile' => media_url($ad->image_mobile_path),
            'url' => route('ads.click', $ad), 'advertiser' => $ad->advertiser?->business_name ?? $ad->advertiser?->name, 'sponsored' => true];
    }

    public function click(Ad $ad): string
    {
        DB::transaction(function () use ($ad) {
            $ad->increment('clicks');
            AdStatDaily::firstOrCreate(['ad_id' => $ad->id, 'date' => today()->toDateString()])->increment('clicks');
            if ($ad->adSlot?->pricing_model === 'cpc') {
                $ad->increment('spent', $ad->adSlot->price);
            }
        });

        return $ad->target_url;
    }

    public function flushImpressions(): void
    {
        Ad::serving()->each(function (Ad $ad) {
            $n = (int) Cache::pull('ads.imp.'.$ad->id, 0);
            if ($n > 0) {
                $ad->increment('impressions', $n);
                AdStatDaily::firstOrCreate(['ad_id' => $ad->id, 'date' => today()->toDateString()])->increment('impressions', $n);
                if ($ad->adSlot?->pricing_model === 'cpm') {
                    $ad->increment('spent', (int) round($n / 1000 * $ad->adSlot->price));
                }
            }
        });
    }
}
