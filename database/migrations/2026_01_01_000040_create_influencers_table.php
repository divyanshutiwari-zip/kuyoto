<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('influencers', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('name');
            $t->string('username', 30)->unique();
            $t->string('email')->unique();
            $t->string('phone', 20)->nullable()->unique();
            $t->string('password');
            $t->timestamp('email_verified_at')->nullable();
            $t->timestamp('phone_verified_at')->nullable();
            $t->string('face_photo_path')->nullable();
            $t->string('cover_path')->nullable();
            $t->text('bio')->nullable();
            $t->foreignId('city_id')->nullable()->constrained('locations')->nullOnDelete();
            $t->unsignedSmallInteger('travel_radius_km')->default(0);
            $t->string('gender', 20)->nullable();
            $t->string('age_band', 10)->nullable();
            $t->date('date_of_birth')->nullable();
            $t->string('languages')->nullable();
            $t->unsignedBigInteger('followers_count')->default(0)->index();
            $t->decimal('avg_engagement', 5, 2)->default(0);
            $t->unsignedInteger('starting_rate')->default(0);
            $t->decimal('rating', 3, 2)->default(0);
            $t->unsignedInteger('reviews_count')->default(0);
            $t->unsignedInteger('response_minutes')->nullable();
            $t->decimal('completion_rate', 5, 2)->default(0);
            $t->unsignedTinyInteger('profile_strength')->default(0);
            $t->unsignedSmallInteger('trust_score')->default(0);
            $t->string('status', 20)->default('active');
            $t->string('status_reason')->nullable();
            $t->timestamp('hidden_until')->nullable();
            $t->boolean('is_verified')->default(false);
            $t->timestamp('verified_at')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->timestamp('featured_until')->nullable();
            $t->boolean('vacation_mode')->default(false);
            $t->date('vacation_until')->nullable();
            $t->unsignedBigInteger('profile_views')->default(0);
            $t->unsignedBigInteger('search_appearances')->default(0);
            $t->unsignedInteger('commission_due')->default(0);
            $t->json('dashboard_prefs')->nullable();
            $t->string('locale', 5)->default('en');
            $t->string('theme', 10)->default('system');
            $t->string('accent', 20)->nullable();
            $t->string('referral_code', 16)->nullable()->unique();
            $t->string('referred_by_type', 20)->nullable();
            $t->unsignedBigInteger('referred_by_id')->nullable();
            $t->string('google_id')->nullable()->unique();
            $t->timestamp('last_active_at')->nullable();
            $t->string('remember_token', 100)->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['status', 'city_id', 'followers_count']);
            $t->index(['status', 'is_featured', 'rating']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('influencers');
    }
};
