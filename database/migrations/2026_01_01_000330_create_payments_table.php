<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->morphs('payable');
            $t->morphs('payer');
            $t->string('gateway', 20);
            $t->string('gateway_order_id')->nullable()->index();
            $t->string('gateway_payment_id')->nullable()->index();
            $t->unsignedInteger('amount');
            $t->string('currency', 3)->default('INR');
            $t->string('status', 20)->default('created')->index();
            $t->string('method', 30)->nullable();
            $t->json('raw')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
