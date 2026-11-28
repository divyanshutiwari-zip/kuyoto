<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('strikes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->string('source', 20);
            $t->string('reason');
            $t->json('findings')->nullable();
            $t->string('action', 20);
            $t->boolean('is_active')->default(true);
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
            $t->index(['influencer_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('strikes');
    }
};
