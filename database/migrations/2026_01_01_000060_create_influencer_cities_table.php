<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('influencer_cities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $t->unique(['influencer_id', 'location_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('influencer_cities');
    }
};
