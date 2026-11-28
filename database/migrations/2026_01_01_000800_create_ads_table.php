<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ads', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->morphs('advertiser');
            $t->foreignId('ad_slot_id')->constrained('ad_slots')->cascadeOnDelete();
            $t->string('title');
            $t->string('image_path')->nullable();
            $t->string('image_mobile_path')->nullable();
            $t->string('target_url');
            $t->json('targeting')->nullable();
            $t->date('starts_on');
            $t->date('ends_on');
            $t->unsignedInteger('budget')->default(0);
            $t->unsignedInteger('spent')->default(0);
            $t->string('status', 20)->default('draft')->index();
            $t->string('rejection_reason')->nullable();
            $t->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->unsignedBigInteger('impressions')->default(0);
            $t->unsignedBigInteger('clicks')->default(0);
            $t->timestamps();
            $t->index(['ad_slot_id', 'status', 'starts_on', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ads');
    }
};
