<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsored_post_packages', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->json('name');
            $t->json('description')->nullable();
            $t->unsignedInteger('price');
            $t->unsignedTinyInteger('links')->default(1);
            $t->unsignedSmallInteger('word_limit')->default(800);
            $t->unsignedTinyInteger('turnaround_days')->default(7);
            $t->string('link_rel', 20)->default('sponsored');
            $t->boolean('requires_approval')->default(true);
            $t->string('audience', 10)->default('all');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsored_post_packages');
    }
};
