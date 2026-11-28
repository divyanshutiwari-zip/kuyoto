<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $t->foreignId('campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();
            $t->timestamp('last_message_at')->nullable()->index();
            $t->timestamp('user_last_read_at')->nullable();
            $t->timestamp('influencer_last_read_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'influencer_id', 'booking_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
