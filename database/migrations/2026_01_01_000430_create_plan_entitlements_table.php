<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_entitlements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $t->string('key', 60);
            $t->string('value', 60);
            $t->timestamps();
            $t->unique(['plan_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_entitlements');
    }
};
