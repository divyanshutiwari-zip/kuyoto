<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_meta', function (Blueprint $t) {
            $t->id();
            $t->morphs('seoable');
            $t->string('locale', 5)->default('en');
            $t->string('title')->nullable();
            $t->string('description', 320)->nullable();
            $t->string('keyword')->nullable();
            $t->string('canonical')->nullable();
            $t->string('og_image')->nullable();
            $t->boolean('noindex')->default(false);
            $t->text('schema_json')->nullable();
            $t->unsignedTinyInteger('score')->default(0);
            $t->timestamps();
            $t->unique(['seoable_type', 'seoable_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_meta');
    }
};
