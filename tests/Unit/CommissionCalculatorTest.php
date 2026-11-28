<?php

namespace Tests\Unit;

use App\Domain\Pricing\CommissionCalculator;
use App\Domain\Pricing\CommissionRule;
use PHPUnit\Framework\TestCase;

class CommissionCalculatorTest extends TestCase
{
    public function test_money_adds_up_in_paise(): void
    {
        $b = (new CommissionCalculator)->calculate(100000, new CommissionRule(10, 2000, 10, 18));
        // ₹1000 rate, 10% markup (₹100), ₹20 flat fee, 18% GST on ₹120 = ₹21.60
        $this->assertSame(10000, $b->brandMarkup);
        $this->assertSame(2160, $b->gstOnFees);
        $this->assertSame(114160, $b->brandPaysTotal);
        $this->assertSame(90000, $b->influencerNetPayout);
        $this->assertSame(10000 + 2000 + 10000, $b->platformRevenue);
    }

    public function test_coupon_never_eats_creator_money(): void
    {
        $b = (new CommissionCalculator)->calculate(100000, new CommissionRule(5, 0, 10, 18), 0, 999999);
        $this->assertSame(100000, $b->brandPaysTotal);
        $this->assertSame(90000, $b->influencerNetPayout);
    }

    public function test_negative_amounts_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new CommissionCalculator)->calculate(-1, new CommissionRule(0, 0, 0, 0));
    }
}
