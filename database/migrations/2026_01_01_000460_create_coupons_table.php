<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->string('description')->nullable();
            $t->string('type', 10);
            $t->unsignedInteger('value');
            $t->unsignedInteger('max_discount')->nullable();
            $t->unsignedInteger('min_amount')->default(0);
            $t->string('audience', 10)->default('all');
            $t->string('applies_to', 20)->default('booking');
            $t->boolean('first_order_only')->default(false);
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('per_user_limit')->default(1);
            $t->unsignedInteger('used_count')->default(0);
            $t->string('user_type', 20)->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
