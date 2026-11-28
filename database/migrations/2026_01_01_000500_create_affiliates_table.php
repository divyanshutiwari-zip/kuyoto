<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliates', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('phone', 20)->nullable();
            $t->string('code', 20)->unique();
            $t->string('status', 20)->default('pending')->index();
            $t->string('commission_type', 10)->default('percent');
            $t->decimal('commission_value', 8, 2)->default(0);
            $t->text('payout_details')->nullable();
            $t->unsignedInteger('balance')->default(0);
            $t->string('website')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliates');
    }
};
