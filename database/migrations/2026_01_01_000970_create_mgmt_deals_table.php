<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mgmt_deals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->string('brand_name');
            $t->unsignedInteger('value')->default(0);
            $t->string('stage', 20)->default('lead');
            $t->string('source', 20)->default('outside');
            $t->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $t->date('next_follow_up')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mgmt_deals');
    }
};
