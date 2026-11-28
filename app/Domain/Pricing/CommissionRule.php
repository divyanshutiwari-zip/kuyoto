<?php

namespace App\Domain\Pricing;

final class CommissionRule
{
    public function __construct(
        public readonly float $markupPercent,
        public readonly int $flatFee,
        public readonly float $commissionPercent,
        public readonly float $gstPercent,
        public readonly string $source = 'global',
    ) {
    }
}
