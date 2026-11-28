<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shortlist_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shortlist_id')->constrained('shortlists')->cascadeOnDelete();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->string('note')->nullable();
            $t->timestamps();
            $t->unique(['shortlist_id', 'influencer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shortlist_items');
    }
};
