<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $t->unsignedInteger('amount');
            $t->string('reason')->nullable();
            $t->string('status', 20)->default('requested');
            $t->string('gateway_refund_id')->nullable();
            $t->foreignId('requested_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
