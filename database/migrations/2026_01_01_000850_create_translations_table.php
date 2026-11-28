<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $t) {
            $t->id();
            $t->string('locale', 5);
            $t->string('group', 40);
            $t->string('key', 191);
            $t->text('value');
            $t->timestamps();
            $t->unique(['locale', 'group', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
