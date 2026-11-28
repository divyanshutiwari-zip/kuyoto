<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// v1.7: every email the site sends is listed in Superadmin → Emails (to, subject, when). Bodies are not stored.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email_logs')) {
            return;
        }
        Schema::create('email_logs', function (Blueprint $t) {
            $t->id();
            $t->string('to', 255);
            $t->string('subject', 255)->nullable();
            $t->string('mailer', 30)->nullable();
            $t->string('status', 20)->default('sent');
            $t->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
    }
};
