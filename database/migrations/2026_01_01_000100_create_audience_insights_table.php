<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audience_insights', function (Blueprint $t) {
            $t->id();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete()->unique();
            $t->json('top_cities')->nullable();
            $t->json('age_split')->nullable();
            $t->json('gender_split')->nullable();
            $t->string('proof_path')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audience_insights');
    }
};
