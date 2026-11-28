<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tds_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->foreignId('payout_id')->nullable()->constrained('payouts')->nullOnDelete();
            $t->string('financial_year', 9);
            $t->unsignedInteger('gross');
            $t->unsignedInteger('tds');
            $t->string('pan_last4', 4)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tds_records');
    }
};
