<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_conversions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('affiliate_id')->constrained('affiliates')->cascadeOnDelete();
            $t->morphs('convertible');
            $t->string('event', 20);
            $t->unsignedInteger('amount')->default(0);
            $t->unsignedInteger('commission')->default(0);
            $t->string('status', 20)->default('pending');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_conversions');
    }
};
