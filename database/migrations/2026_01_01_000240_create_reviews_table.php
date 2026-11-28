<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $t->string('reviewer_type', 20);
            $t->unsignedBigInteger('reviewer_id');
            $t->string('reviewee_type', 20);
            $t->unsignedBigInteger('reviewee_id');
            $t->unsignedTinyInteger('rating');
            $t->text('comment')->nullable();
            $t->text('reply')->nullable();
            $t->timestamp('replied_at')->nullable();
            $t->string('status', 20)->default('visible');
            $t->timestamps();
            $t->unique(['booking_id', 'reviewer_type']);
            $t->index(['reviewee_type', 'reviewee_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
