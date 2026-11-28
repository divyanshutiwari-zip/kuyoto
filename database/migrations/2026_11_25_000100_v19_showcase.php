<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// v1.9 "Our work": Kuyoto's own proof — reel reviews, client reviews, case studies, brand logos, campaign photos.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('showcase_items')) {
            return;
        }
        Schema::create('showcase_items', function (Blueprint $t) {
            $t->id();
            $t->string('public_id', 26)->unique();
            $t->string('type', 20)->index(); // reel | review | case_study | brand | photo
            $t->string('title', 160)->nullable();
            $t->string('slug', 180)->nullable()->unique();
            $t->string('brand_name', 120)->nullable();
            $t->string('brand_logo')->nullable();
            $t->string('brand_url')->nullable();
            $t->string('creator_name', 120)->nullable();
            $t->foreignId('influencer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('city', 80)->nullable();
            $t->string('category', 80)->nullable();
            $t->string('cover')->nullable();
            $t->json('gallery')->nullable();
            $t->string('reel_url')->nullable();
            $t->text('quote')->nullable();
            $t->string('person_name', 120)->nullable();
            $t->string('person_role', 120)->nullable();
            $t->string('person_photo')->nullable();
            $t->unsignedTinyInteger('rating')->nullable();
            $t->json('metrics')->nullable();
            $t->longText('body')->nullable();
            $t->json('places')->nullable(); // home, work, login, for_brands, for_creators
            $t->boolean('is_featured')->default(false);
            $t->string('status', 12)->default('published')->index();
            $t->unsignedInteger('sort')->default(0);
            $t->unsignedInteger('views')->default(0);
            $t->timestamp('done_on')->nullable();
            $t->timestamps();
            $t->index(['status', 'type', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('showcase_items');
    }
};
