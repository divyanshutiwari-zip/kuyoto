<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_sections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $t->string('type', 40);
            $t->string('label')->nullable();
            $t->json('content');
            $t->json('settings')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('is_visible')->default(true);
            $t->timestamp('visible_from')->nullable();
            $t->timestamp('visible_until')->nullable();
            $t->timestamps();
            $t->index(['page_id', 'is_visible', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_sections');
    }
};
