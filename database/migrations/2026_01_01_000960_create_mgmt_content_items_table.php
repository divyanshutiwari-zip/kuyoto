<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mgmt_content_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->string('title');
            $t->string('platform', 20)->nullable();
            $t->string('format', 20)->nullable();
            $t->string('status', 20)->default('idea');
            $t->timestamp('due_at')->nullable();
            $t->text('notes')->nullable();
            $t->string('link')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mgmt_content_items');
    }
};
