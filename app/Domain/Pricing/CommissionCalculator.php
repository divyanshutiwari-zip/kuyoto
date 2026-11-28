<?php

namespace App\Domain\Pricing;

use InvalidArgumentException;

/**
 * Pure pricing engine. Markup + flat fee are charged to the brand (with GST on fees);
 * commission is deducted from the creator. Coupon discounts reduce platform revenue first.
 * Rounding: half-up per derived amount.
 */
final class CommissionCalculator
{
    public function calculate(int $rate, CommissionRule $rule, int $extras = 0, int $couponDiscount = 0): PriceBreakdown
    {
        if ($rate < 0 || $extras < 0 || $couponDiscount < 0) {
            throw new InvalidArgumentException('Amounts cannot be negative.');
        }
        $base = $rate + $extras;
        $markup = self::pct($base, $rule->markupPercent);
        $flat = $rule->flatFee;
        $gst = self::pct($markup + $flat, $rule->gstPercent);
        $gross = $base + $markup + $flat + $gst;
        $discount = min($couponDiscount, $markup + $flat + $gst);
        $commission = self::pct($base, $rule->commissionPercent);

        return new PriceBreakdown(
            influencerRate: $rate, extras: $extras, brandMarkup: $markup, platformFee: $flat, gstOnFees: $gst,
            couponDiscount: $discount, brandPaysTotal: $gross - $discount,
            influencerCommission: $commission, influencerNetPayout: $base - $commission,
            platformRevenue: $markup + $flat + $commission - $discount, rule: $rule,
        );
    }

    public static function pct(int $amount, float $percent): int
    {
        return (int) round($amount * $percent / 100, 0, PHP_ROUND_HALF_UP);
    }
}
