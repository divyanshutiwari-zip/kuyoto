<?php

namespace App\Domain\Growth;

use App\Models\Booking;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** Coupon rules: flat/percent, max discount, min amount, audience, first-order, usage + per-user limits. */
class Coupons
{
    /** @return array{0: Coupon, 1: int} */
    public function quote(string $code, Model $user, string $appliesTo, int $amount): array
    {
        $c = Coupon::where('code', strtoupper(trim($code)))->first();
        $aud = $user instanceof \App\Models\Influencer ? 'creator' : 'brand';
        $fail = fn () => throw ValidationException::withMessages(['coupon' => __('ui.coupon.invalid')]);
        if (! $c || ! $c->isLive() || ! in_array($c->applies_to, [$appliesTo, 'all'], true) || ! in_array($c->audience, ['all', $aud], true) || $amount < $c->min_amount) {
            $fail();
        }
        if ($c->user_id && ($c->user_type !== $user->getMorphClass() || (int) $c->user_id !== $user->getKey())) {
            $fail();
        }
        $used = CouponRedemption::where('coupon_id', $c->id)->where('redeemer_type', $user->getMorphClass())->where('redeemer_id', $user->getKey())->count();
        if ($used >= $c->per_user_limit) {
            $fail();
        }
        if ($c->first_order_only && $user instanceof \App\Models\User && Booking::where('user_id', $user->id)->whereNotNull('paid_at')->exists()) {
            $fail();
        }
        $d = $c->type === 'percent' ? (int) round($amount * $c->value / 100) : $c->value; // percent = whole %, flat = paise
        if ($c->max_discount) {
            $d = min($d, $c->max_discount);
        }

        return [$c, max(0, $d)];
    }

    public function redeem(int $couponId, Model $user, Model $ref, int $discount): void
    {
        CouponRedemption::create(['coupon_id' => $couponId, 'redeemer_type' => $user->getMorphClass(), 'redeemer_id' => $user->getKey(), 'reference_type' => class_basename($ref), 'reference_id' => $ref->getKey(), 'discount' => $discount]);
        Coupon::whereKey($couponId)->increment('used_count');
    }
}
