<?php

namespace App\Domain\Pricing;

/** Immutable per-booking money snapshot (integer paise). */
final class PriceBreakdown
{
    public function __construct(
        public readonly int $influencerRate,
        public readonly int $extras,
        public readonly int $brandMarkup,
        public readonly int $platformFee,
        public readonly int $gstOnFees,
        public readonly int $couponDiscount,
        public readonly int $brandPaysTotal,
        public readonly int $influencerCommission,
        public readonly int $influencerNetPayout,
        public readonly int $platformRevenue,
        public readonly CommissionRule $rule,
    ) {
    }

    public function serviceFee(): int
    {
        return $this->brandMarkup + $this->platformFee;
    }

    public function snapshot(): array
    {
        return [
            'influencer_rate' => $this->influencerRate, 'extras_amount' => $this->extras, 'brand_markup' => $this->brandMarkup,
            'platform_fee' => $this->platformFee, 'gst_on_fees' => $this->gstOnFees, 'coupon_discount' => $this->couponDiscount,
            'brand_pays_total' => $this->brandPaysTotal, 'influencer_commission' => $this->influencerCommission,
            'influencer_net_payout' => $this->influencerNetPayout, 'platform_revenue' => $this->platformRevenue,
            'markup_percent' => $this->rule->markupPercent, 'commission_percent' => $this->rule->commissionPercent,
            'gst_percent' => $this->rule->gstPercent, 'rule_source' => $this->rule->source,
        ];
    }
}
