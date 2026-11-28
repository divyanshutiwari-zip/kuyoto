<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verifications', function (Blueprint $t) {
            $t->id();
            $t->morphs('verifiable');
            $t->string('type', 20);
            $t->string('status', 20)->default('pending')->index();
            $t->text('data')->nullable();
            $t->string('document_path')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifications');
    }
};
