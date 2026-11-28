<?php

namespace App\Models;

use App\Models\Concerns\CouponLogic;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Coupon extends Model
{
    use CouponLogic;

    protected $table = 'coupons';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'first_order_only' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

}
