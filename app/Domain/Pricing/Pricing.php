<?php

namespace App\Domain\Pricing;

use App\Models\CommissionRule as RuleModel;
use App\Models\Influencer;
use Illuminate\Support\Facades\Cache;

/** Bridges DB commission rules + settings into the pure calculator. */
class Pricing
{
    public function rule(?Influencer $i): CommissionRule
    {
        $rules = Cache::remember('commission.rules', 600, fn () => RuleModel::where('is_active', true)->get()->map->toArray()->all());
        $rules[] = ['scope' => 'global', 'brand_markup_percent' => setting('commerce.brand_markup_percent', 0), 'platform_fee_flat' => setting('commerce.platform_fee_flat', 0),
            'influencer_commission_percent' => setting('commerce.influencer_commission_percent', 0), 'gst_percent' => setting('commerce.gst_percent', 0)];
        $cats = $i ? ($i->relationLoaded('categories') ? $i->categories->pluck('id') : $i->categories()->pluck('categories.id'))->map(fn ($v) => (int) $v)->all() : [];

        $rule = (new RuleResolver)->resolve($rules, $i?->id, $i?->city_id ? (int) $i->city_id : null, $cats);
        $off = $this->creatorDiscount($i);

        return $off > 0 ? new CommissionRule($rule->markupPercent, $rule->flatFee, max(0, $rule->commissionPercent - $off), $rule->gstPercent, $rule->source.'+discount') : $rule;
    }

    /** Percentage points taken off the creator's commission: plan perk (`commission_discount`) + creator level reward. */
    private function creatorDiscount(?Influencer $i): float
    {
        if (! $i) {
            return 0.0;
        }
        $plan = (float) Cache::remember('ent.cd.'.$i->id, 300, fn () => (float) rescue(fn () => app(\App\Domain\Settings\Entitlements::class)->value($i, 'commission_discount', 0), 0, false));

        return $plan + app(\App\Domain\Growth\Levels::class)->commissionDiscount($i);
    }

    public function breakdown(int $rate, ?Influencer $i = null, int $extras = 0, int $discount = 0): PriceBreakdown
    {
        return (new CommissionCalculator)->calculate($rate, $this->rule($i), $extras, $discount);
    }

    public function display(Influencer $i, ?int $rate = null): int
    {
        return $this->breakdown($rate ?? (int) $i->starting_rate, $i)->brandPaysTotal;
    }

    public function flush(): void
    {
        Cache::forget('commission.rules');
    }
}
