<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsored_post_orders', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('sponsored_post_package_id')->constrained('sponsored_post_packages')->cascadeOnDelete();
            $t->morphs('buyer');
            $t->string('title');
            $t->longText('body')->nullable();
            $t->string('target_url');
            $t->string('status', 20)->default('pending_payment')->index();
            $t->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $t->foreignId('blog_post_id')->nullable()->constrained('blog_posts')->nullOnDelete();
            $t->string('admin_note')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsored_post_orders');
    }
};
