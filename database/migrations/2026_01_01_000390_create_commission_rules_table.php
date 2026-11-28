<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_rules', function (Blueprint $t) {
            $t->id();
            $t->string('scope', 20)->index();
            $t->foreignId('influencer_id')->nullable()->constrained('influencers')->nullOnDelete();
            $t->foreignId('city_id')->nullable()->constrained('locations')->nullOnDelete();
            $t->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->decimal('brand_markup_percent', 5, 2)->nullable();
            $t->unsignedInteger('platform_fee_flat')->nullable();
            $t->decimal('influencer_commission_percent', 5, 2)->nullable();
            $t->decimal('gst_percent', 5, 2)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_rules');
    }
};
