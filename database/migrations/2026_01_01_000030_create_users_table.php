<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('phone', 20)->nullable()->unique();
            $t->string('password');
            $t->timestamp('email_verified_at')->nullable();
            $t->timestamp('phone_verified_at')->nullable();
            $t->string('brand_type', 30)->default('local_business');
            $t->string('business_name')->nullable();
            $t->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('city_id')->nullable()->constrained('locations')->nullOnDelete();
            $t->string('gstin', 20)->nullable();
            $t->string('website')->nullable();
            $t->string('logo_path')->nullable();
            $t->string('status', 20)->default('active')->index();
            $t->string('status_reason')->nullable();
            $t->string('locale', 5)->default('en');
            $t->string('theme', 10)->default('system');
            $t->string('accent', 20)->nullable();
            $t->string('referral_code', 16)->nullable()->unique();
            $t->string('referred_by_type', 20)->nullable();
            $t->unsignedBigInteger('referred_by_id')->nullable();
            $t->string('google_id')->nullable()->unique();
            $t->boolean('marketing_consent')->default(false);
            $t->timestamp('last_active_at')->nullable()->index();
            $t->string('remember_token', 100)->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
