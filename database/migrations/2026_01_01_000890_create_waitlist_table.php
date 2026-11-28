<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waitlist', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('role', 20);
            $t->string('name');
            $t->string('email')->unique();
            $t->string('phone', 20)->nullable();
            $t->string('city')->nullable();
            $t->string('instagram')->nullable();
            $t->string('referral_code', 12)->unique();
            $t->foreignId('referred_by')->nullable()->constrained('waitlist')->nullOnDelete();
            $t->unsignedInteger('referrals_count')->default(0);
            $t->integer('score')->default(0)->index();
            $t->unsignedInteger('batch')->nullable()->index();
            $t->timestamp('invited_at')->nullable();
            $t->boolean('consent')->default(false);
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist');
    }
};
