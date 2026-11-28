<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliverables', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $t->string('kind', 10)->default('link');
            $t->string('url')->nullable();
            $t->string('file_path')->nullable();
            $t->text('note')->nullable();
            $t->unsignedTinyInteger('version')->default(1);
            $t->string('status', 20)->default('submitted');
            $t->text('feedback')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliverables');
    }
};
