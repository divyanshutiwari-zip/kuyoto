<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_replies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('support_ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $t->morphs('author');
            $t->text('body');
            $t->string('attachment_path')->nullable();
            $t->boolean('is_internal')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_replies');
    }
};
