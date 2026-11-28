<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name');
            $t->string('name_hi')->nullable();
            $t->string('slug')->unique();
            $t->string('icon', 60)->nullable();
            $t->string('image_path')->nullable();
            $t->string('accent', 20)->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('is_active')->default(true)->index();
            $t->boolean('is_featured')->default(false);
            $t->unsignedInteger('creators_count')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
