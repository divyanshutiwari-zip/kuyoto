<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->string('type', 20)->default('reel');
            $t->string('platform', 20)->nullable();
            $t->string('url');
            $t->string('thumbnail_path')->nullable();
            $t->string('video_path')->nullable();
            $t->string('caption')->nullable();
            $t->string('metric', 40)->nullable();
            $t->string('brand_name')->nullable();
            $t->boolean('is_showcased')->default(false)->index();
            $t->string('status', 20)->default('visible');
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolios');
    }
};
