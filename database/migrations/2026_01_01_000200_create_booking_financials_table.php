<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_financials', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete()->unique();
            $t->unsignedInteger('influencer_rate');
            $t->unsignedInteger('extras_amount')->default(0);
            $t->unsignedInteger('brand_markup');
            $t->unsignedInteger('platform_fee');
            $t->unsignedInteger('gst_on_fees');
            $t->unsignedInteger('coupon_discount')->default(0);
            $t->unsignedBigInteger('coupon_id')->nullable();
            $t->unsignedInteger('brand_pays_total');
            $t->unsignedInteger('influencer_commission');
            $t->unsignedInteger('influencer_net_payout');
            $t->unsignedInteger('platform_revenue');
            $t->decimal('markup_percent', 5, 2);
            $t->decimal('commission_percent', 5, 2);
            $t->decimal('gst_percent', 5, 2);
            $t->string('rule_source', 20);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_financials');
    }
};
