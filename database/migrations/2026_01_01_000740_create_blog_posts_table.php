<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->json('title');
            $t->json('excerpt')->nullable();
            $t->json('body');
            $t->string('cover_path')->nullable();
            $t->foreignId('author_id')->nullable()->constrained('authors')->nullOnDelete();
            $t->foreignId('blog_category_id')->nullable()->constrained('blog_categories')->nullOnDelete();
            $t->string('status', 20)->default('draft')->index();
            $t->timestamp('published_at')->nullable()->index();
            $t->unsignedTinyInteger('reading_minutes')->default(1);
            $t->boolean('is_sponsored')->default(false);
            $t->string('sponsor_name')->nullable();
            $t->boolean('allow_comments')->default(true);
            $t->unsignedInteger('views')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};
