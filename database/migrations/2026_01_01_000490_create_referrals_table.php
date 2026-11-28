<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $t) {
            $t->id();
            $t->morphs('referrer');
            $t->morphs('referred');
            $t->string('code', 16);
            $t->string('status', 20)->default('pending');
            $t->unsignedInteger('reward')->default(0);
            $t->timestamp('qualified_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
    }
};
