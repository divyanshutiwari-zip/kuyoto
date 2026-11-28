<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rate_cards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->string('deliverable', 30);
            $t->string('title')->nullable();
            $t->unsignedInteger('rate');
            $t->unsignedSmallInteger('delivery_days')->default(3);
            $t->unsignedTinyInteger('revisions')->default(1);
            $t->unsignedSmallInteger('usage_rights_days')->default(30);
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['influencer_id', 'deliverable']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rate_cards');
    }
};
