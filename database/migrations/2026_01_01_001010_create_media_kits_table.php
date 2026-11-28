<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_kits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete()->unique();
            $t->string('slug')->unique();
            $t->string('headline')->nullable();
            $t->json('sections')->nullable();
            $t->string('accent', 20)->nullable();
            $t->boolean('is_public')->default(true);
            $t->unsignedInteger('views')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_kits');
    }
};
