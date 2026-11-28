<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_clicks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('affiliate_id')->constrained('affiliates')->cascadeOnDelete();
            $t->string('ip_hash', 64)->index();
            $t->string('ua_hash', 64);
            $t->string('landing')->nullable();
            $t->string('referer')->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_clicks');
    }
};
