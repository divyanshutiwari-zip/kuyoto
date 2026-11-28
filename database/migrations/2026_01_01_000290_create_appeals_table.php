<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appeals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('strike_id')->constrained('strikes')->cascadeOnDelete();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->text('message');
            $t->boolean('email_admin')->default(false);
            $t->string('status', 20)->default('open')->index();
            $t->text('admin_note')->nullable();
            $t->foreignId('decided_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appeals');
    }
};
