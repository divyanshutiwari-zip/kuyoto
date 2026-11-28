<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->morphs('requester');
            $t->string('subject');
            $t->string('category', 40);
            $t->string('priority', 10)->default('normal');
            $t->string('status', 20)->default('open')->index();
            $t->foreignId('assigned_to')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamp('last_reply_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};
