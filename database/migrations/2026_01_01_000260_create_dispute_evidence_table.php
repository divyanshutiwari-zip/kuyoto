<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispute_evidence', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dispute_id')->constrained('disputes')->cascadeOnDelete();
            $t->string('uploader_type', 20);
            $t->unsignedBigInteger('uploader_id');
            $t->text('note')->nullable();
            $t->string('file_path')->nullable();
            $t->string('url')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispute_evidence');
    }
};
