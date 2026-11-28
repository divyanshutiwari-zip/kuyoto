<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $t) {
            $t->id();
            $t->string('disk', 20)->default('public');
            $t->string('path');
            $t->string('original_name')->nullable();
            $t->string('mime', 60);
            $t->unsignedInteger('size');
            $t->unsignedInteger('width')->nullable();
            $t->unsignedInteger('height')->nullable();
            $t->json('alt')->nullable();
            $t->string('folder', 40)->default('cms')->index();
            $t->unsignedBigInteger('uploaded_by')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
