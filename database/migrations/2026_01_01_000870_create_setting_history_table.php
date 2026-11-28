<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('setting_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('setting_id')->constrained('settings')->cascadeOnDelete();
            $t->text('old_value')->nullable();
            $t->text('new_value')->nullable();
            $t->unsignedBigInteger('admin_id')->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setting_history');
    }
};
