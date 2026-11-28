<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('locations')->nullOnDelete();
            $t->string('type', 20)->index();
            $t->string('name');
            $t->string('name_hi')->nullable();
            $t->string('slug')->index();
            $t->string('pincode', 6)->nullable()->index();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->unsignedTinyInteger('tier')->nullable();
            $t->boolean('is_approved')->default(true)->index();
            $t->boolean('is_featured')->default(false);
            $t->string('suggested_by_type', 20)->nullable();
            $t->unsignedBigInteger('suggested_by_id')->nullable();
            $t->unsignedInteger('creators_count')->default(0);
            $t->timestamps();
            $t->unique(['parent_id', 'slug']);
            $t->index(['type', 'is_approved', 'creators_count']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
