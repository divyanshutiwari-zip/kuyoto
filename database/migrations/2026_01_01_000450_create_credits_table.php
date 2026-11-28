<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credits', function (Blueprint $t) {
            $t->id();
            $t->morphs('owner');
            $t->string('type', 20);
            $t->integer('amount');
            $t->string('reason', 60);
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
            $t->index(['owner_type', 'owner_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credits');
    }
};
