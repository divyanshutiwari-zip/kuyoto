<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_applications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->string('source', 20)->default('applied');
            $t->text('pitch')->nullable();
            $t->unsignedInteger('quote')->default(0);
            $t->string('status', 20)->default('applied');
            $t->timestamps();
            $t->unique(['campaign_id', 'influencer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_applications');
    }
};
