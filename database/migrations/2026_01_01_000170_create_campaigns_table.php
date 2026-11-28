<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('title');
            $t->string('type', 20)->default('brief');
            $t->text('description')->nullable();
            $t->unsignedInteger('budget_min')->default(0);
            $t->unsignedInteger('budget_max')->default(0);
            $t->json('deliverables')->nullable();
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->text('dos')->nullable();
            $t->text('donts')->nullable();
            $t->string('hashtags')->nullable();
            $t->json('references')->nullable();
            $t->foreignId('city_id')->nullable()->constrained('locations')->nullOnDelete();
            $t->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('status', 20)->default('draft')->index();
            $t->unsignedInteger('applications_count')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
