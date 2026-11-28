<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payout_accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->string('type', 10);
            $t->string('account_name');
            $t->text('account_number')->nullable();
            $t->string('ifsc', 11)->nullable();
            $t->text('upi_id')->nullable();
            $t->string('last_four', 4)->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payout_accounts');
    }
};
