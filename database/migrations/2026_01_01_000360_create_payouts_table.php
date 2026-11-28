<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payouts', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->foreignId('payout_account_id')->nullable()->constrained('payout_accounts')->nullOnDelete();
            $t->unsignedInteger('amount');
            $t->unsignedInteger('tds_amount')->default(0);
            $t->unsignedInteger('net_amount');
            $t->string('status', 20)->default('requested')->index();
            $t->string('gateway_ref')->nullable();
            $t->timestamp('requested_at');
            $t->foreignId('approved_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payouts');
    }
};
