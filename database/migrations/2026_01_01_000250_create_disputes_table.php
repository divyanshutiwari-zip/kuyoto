<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disputes', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $t->string('raised_by_type', 20);
            $t->unsignedBigInteger('raised_by_id');
            $t->string('reason');
            $t->text('description');
            $t->string('status', 30)->default('open')->index();
            $t->text('resolution_note')->nullable();
            $t->unsignedInteger('refund_amount')->default(0);
            $t->foreignId('decided_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disputes');
    }
};
