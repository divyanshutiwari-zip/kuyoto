<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** v1.2 add-on features: link-in-bio, learning, squads, reports, barter, drafts, retainers, agency, gift cards, contests, events, tracked links. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creator_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->string('label', 80);
            $t->string('url', 255);
            $t->string('icon', 40)->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->unsignedInteger('clicks')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('lessons', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 120)->unique();
            $t->json('title');
            $t->json('summary')->nullable();
            $t->json('body')->nullable();
            $t->string('video_url', 255)->nullable();
            $t->string('audience', 10)->default('creator');
            $t->unsignedSmallInteger('minutes')->default(3);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('is_published')->default(true);
            $t->timestamps();
        });
        Schema::create('lesson_progress', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $t->morphs('learner');
            $t->timestamp('completed_at')->nullable();
            $t->unique(['lesson_id', 'learner_type', 'learner_id']);
        });
        Schema::create('squads', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 80)->unique();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->string('name', 80);
            $t->text('description')->nullable();
            $t->unsignedBigInteger('price')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('squad_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('squad_id')->constrained('squads')->cascadeOnDelete();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->decimal('share_percent', 5, 2)->default(0);
            $t->string('status', 12)->default('invited');
            $t->timestamps();
            $t->unique(['squad_id', 'influencer_id']);
        });
        Schema::create('booking_metrics', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            foreach (['views', 'reach', 'likes', 'comments', 'shares', 'saves', 'clicks'] as $c) {
                $t->unsignedBigInteger($c)->nullable();
            }
            $t->string('screenshot_path', 255)->nullable();
            $t->timestamp('reported_at')->nullable();
            $t->timestamps();
        });
        Schema::create('booking_drafts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $t->string('url', 255)->nullable();
            $t->string('file_path', 255)->nullable();
            $t->text('note')->nullable();
            $t->string('status', 12)->default('pending');
            $t->text('feedback')->nullable();
            $t->timestamps();
        });
        Schema::create('agency_clients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('gstin', 15)->nullable();
            $t->string('contact', 120)->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('retainers', function (Blueprint $t) {
            $t->id();
            $t->string('public_id', 26)->unique();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->foreignId('rate_card_id')->constrained('rate_cards')->cascadeOnDelete();
            $t->text('brief')->nullable();
            $t->string('status', 12)->default('pending');
            $t->unsignedSmallInteger('months_total')->nullable();
            $t->unsignedSmallInteger('months_done')->default(0);
            $t->boolean('auto_pay')->default(false);
            $t->timestamp('next_run_at')->nullable();
            $t->timestamps();
        });
        Schema::create('gift_cards', function (Blueprint $t) {
            $t->id();
            $t->string('code', 24)->unique();
            $t->unsignedBigInteger('amount');
            $t->foreignId('purchaser_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('recipient_email', 190)->nullable();
            $t->string('message', 255)->nullable();
            $t->nullableMorphs('redeemer');
            $t->timestamp('redeemed_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('referral_contests', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('audience', 10)->default('all');
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
            $t->json('prizes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 120)->unique();
            $t->string('title', 160);
            $t->foreignId('city_id')->nullable()->constrained('locations')->nullOnDelete();
            $t->string('venue', 190)->nullable();
            $t->timestamp('starts_at');
            $t->timestamp('ends_at')->nullable();
            $t->unsignedBigInteger('price')->default(0);
            $t->unsignedInteger('capacity')->nullable();
            $t->string('cover_path', 255)->nullable();
            $t->text('description')->nullable();
            $t->string('audience', 10)->default('all');
            $t->boolean('is_published')->default(true);
            $t->timestamps();
        });
        Schema::create('event_tickets', function (Blueprint $t) {
            $t->id();
            $t->string('public_id', 26)->unique();
            $t->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $t->morphs('buyer');
            $t->unsignedSmallInteger('qty')->default(1);
            $t->unsignedBigInteger('amount')->default(0);
            $t->string('status', 12)->default('pending');
            $t->timestamp('checked_in_at')->nullable();
            $t->timestamps();
        });
        Schema::create('tracked_links', function (Blueprint $t) {
            $t->id();
            $t->string('code', 16)->unique();
            $t->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('target_url', 255);
            $t->decimal('commission_percent', 5, 2)->default(0);
            $t->string('secret', 40);
            $t->unsignedInteger('clicks')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('link_conversions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tracked_link_id')->constrained('tracked_links')->cascadeOnDelete();
            $t->string('order_ref', 80)->nullable();
            $t->unsignedBigInteger('amount')->default(0);
            $t->unsignedBigInteger('commission')->default(0);
            $t->string('status', 10)->default('due');
            $t->timestamps();
            $t->unique(['tracked_link_id', 'order_ref']);
        });

        Schema::table('bookings', function (Blueprint $t) {
            $t->boolean('is_barter')->default(false);
            $t->text('barter_offer')->nullable();
            $t->unsignedBigInteger('barter_value')->default(0);
            $t->unsignedBigInteger('repeat_of_id')->nullable();
            $t->unsignedBigInteger('client_id')->nullable();
            $t->unsignedBigInteger('squad_id')->nullable();
            $t->unsignedBigInteger('retainer_id')->nullable();
            $t->boolean('draft_required')->default(false);
            $t->unsignedBigInteger('advance_released')->default(0);
            $t->decimal('checkin_lat', 10, 7)->nullable();
            $t->decimal('checkin_lng', 10, 7)->nullable();
            $t->timestamp('checkin_at')->nullable();
            $t->unsignedInteger('checkin_distance_m')->nullable();
            $t->json('sign_meta')->nullable();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->unsignedBigInteger('owner_id')->nullable()->index();
            $t->string('team_role', 12)->nullable();
            $t->decimal('shop_lat', 10, 7)->nullable();
            $t->decimal('shop_lng', 10, 7)->nullable();
        });
        Schema::table('influencers', function (Blueprint $t) {
            $t->boolean('accepts_barter')->default(false);
            $t->boolean('is_ambassador')->default(false);
            $t->unsignedBigInteger('ambassador_city_id')->nullable();
            $t->string('level', 20)->nullable();
        });
        Schema::table('rate_cards', function (Blueprint $t) {
            $t->string('billing', 10)->default('once');
            $t->unsignedSmallInteger('posts_per_month')->default(0);
        });
        Schema::table('payouts', function (Blueprint $t) {
            $t->boolean('is_instant')->default(false);
            $t->unsignedBigInteger('fee')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('payouts', fn (Blueprint $t) => $t->dropColumn(['is_instant', 'fee']));
        Schema::table('rate_cards', fn (Blueprint $t) => $t->dropColumn(['billing', 'posts_per_month']));
        Schema::table('influencers', fn (Blueprint $t) => $t->dropColumn(['accepts_barter', 'is_ambassador', 'ambassador_city_id', 'level']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['owner_id', 'team_role', 'shop_lat', 'shop_lng']));
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn(['is_barter', 'barter_offer', 'barter_value', 'repeat_of_id', 'client_id', 'squad_id', 'retainer_id', 'draft_required', 'advance_released', 'checkin_lat', 'checkin_lng', 'checkin_at', 'checkin_distance_m', 'sign_meta']));
        foreach (['link_conversions', 'tracked_links', 'event_tickets', 'events', 'referral_contests', 'gift_cards', 'retainers', 'agency_clients', 'booking_drafts', 'booking_metrics', 'squad_members', 'squads', 'lesson_progress', 'lessons', 'creator_links'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
