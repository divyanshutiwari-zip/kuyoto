<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('influencer_id')->constrained('influencers')->restrictOnDelete();
            $t->foreignId('campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();
            $t->foreignId('rate_card_id')->nullable()->constrained('rate_cards')->nullOnDelete();
            $t->string('title');
            $t->text('brief')->nullable();
            $t->json('deliverables')->nullable();
            $t->unsignedInteger('quoted_rate');
            $t->unsignedInteger('counter_rate')->nullable();
            $t->string('state', 30)->default('requested');
            $t->date('due_date')->nullable();
            $t->unsignedSmallInteger('usage_rights_days')->default(30);
            $t->text('cancellation_policy_snapshot')->nullable();
            $t->text('terms_snapshot')->nullable();
            $t->boolean('offline')->default(false);
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamp('auto_approve_at')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancel_reason')->nullable();
            $t->timestamps();
            $t->index(['influencer_id', 'state']);
            $t->index(['user_id', 'state']);
            $t->index(['state', 'expires_at']);
            $t->index(['state', 'auto_approve_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
