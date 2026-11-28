<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_influencer', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->boolean('is_primary')->default(false);
            $t->unique(['category_id', 'influencer_id']);
            $t->index(['influencer_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_influencer');
    }
};
