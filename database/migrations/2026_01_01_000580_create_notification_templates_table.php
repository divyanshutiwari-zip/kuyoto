<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_templates', function (Blueprint $t) {
            $t->id();
            $t->string('key', 60);
            $t->string('channel', 20);
            $t->string('locale', 5);
            $t->string('subject')->nullable();
            $t->text('body');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['key', 'channel', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_templates');
    }
};
