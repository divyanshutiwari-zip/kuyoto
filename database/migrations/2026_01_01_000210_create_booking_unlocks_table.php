<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_unlocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete()->unique();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->timestamp('unlocked_at');
            $t->index(['user_id', 'influencer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_unlocks');
    }
};
