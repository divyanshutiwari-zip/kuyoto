<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_logins', function (Blueprint $t) {
            $t->id();
            $t->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $t->string('email');
            $t->string('ip', 45)->nullable();
            $t->string('user_agent')->nullable();
            $t->boolean('success')->default(false);
            $t->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_logins');
    }
};
