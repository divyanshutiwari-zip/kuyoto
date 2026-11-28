<?php

use App\Support\IndiaCities;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** v1.6: live cities + votes, location (people & shoot venue), security (devices, blocks, risk), indexes for scale. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $t) {
            $t->boolean('is_live')->default(true)->index();      // Owner switches cities on/off in Superadmin → Locations
            $t->unsignedInteger('votes_count')->default(0);
            $t->index(['lat', 'lng']);
        });
        IndiaCities::backfill();

        Schema::create('city_votes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('location_id')->nullable()->constrained('locations')->cascadeOnDelete();
            $t->string('city_name', 120)->nullable();          // when the city isn't in the list yet
            $t->string('state_name', 80)->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->string('role', 10)->default('brand');            // brand | creator
            $t->string('voter_hash', 64);                        // device/IP/account fingerprint — one vote per city
            $t->string('voter_type', 20)->nullable();
            $t->unsignedBigInteger('voter_id')->nullable();
            $t->string('contact', 190)->nullable();              // email or phone to tell them at launch (optional)
            $t->timestamp('notified_at')->nullable();
            $t->timestamps();
            $t->unique(['location_id', 'voter_hash']);
            $t->index(['city_name']);
        });

        foreach (['users', 'influencers'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->decimal('geo_lat', 8, 4)->nullable();            // ~10 m precision is NOT kept: rounded to ~1 km for privacy
                $t->decimal('geo_lng', 8, 4)->nullable();
                $t->timestamp('geo_at')->nullable();
                $t->unsignedSmallInteger('risk_score')->default(0);
            });
        }

        Schema::table('bookings', function (Blueprint $t) {
            $t->string('venue_type', 10)->nullable();              // onsite | remote
            $t->string('venue_address', 300)->nullable();
            $t->decimal('venue_lat', 10, 7)->nullable();
            $t->decimal('venue_lng', 10, 7)->nullable();
            $t->unsignedInteger('venue_accuracy_m')->nullable();
            $t->timestamp('venue_captured_at')->nullable();
            $t->unsignedSmallInteger('risk_score')->default(0);
            $t->json('risk_reasons')->nullable();
            $t->timestamp('held_for_review_at')->nullable();
        });

        Schema::create('device_links', function (Blueprint $t) {
            $t->id();
            $t->string('device_hash', 64)->index();
            $t->string('actor_type', 20);
            $t->unsignedBigInteger('actor_id');
            $t->string('ip', 45)->nullable();
            $t->string('ua', 160)->nullable();
            $t->unsignedInteger('hits')->default(1);
            $t->timestamps();
            $t->unique(['device_hash', 'actor_type', 'actor_id']);
            $t->index(['actor_type', 'actor_id']);
        });

        Schema::create('security_events', function (Blueprint $t) {
            $t->id();
            $t->string('type', 40)->index();                   // waf_block | ip_banned | booking_held | booking_blocked | captcha_fail | multi_account …
            $t->string('ip', 45)->nullable()->index();
            $t->string('actor_type', 20)->nullable();
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->string('path', 300)->nullable();
            $t->json('meta')->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });

        // Indexes for 100k+ users (hot queries: search, dashboards, notifications).
        $idx = function (string $table, array $cols, string $name) {
            try {
                Schema::table($table, fn (Blueprint $t) => $t->index($cols, $name));
            } catch (\Throwable) {
            }
        };
        $idx('influencers', ['status', 'city_id', 'trust_score'], 'inf_search_idx');
        $idx('influencers', ['status', 'last_active_at'], 'inf_active_idx');
        $idx('bookings', ['user_id', 'state', 'created_at'], 'bk_user_state_idx');
        $idx('bookings', ['influencer_id', 'state', 'created_at'], 'bk_creator_state_idx');
        $idx('users', ['status', 'last_active_at'], 'usr_active_idx');
        $idx('notifications', ['notifiable_type', 'notifiable_id', 'read_at'], 'notif_unread_idx');
        $idx('messages', ['conversation_id', 'id'], 'msg_conv_idx');
    }

    public function down(): void
    {
        Schema::dropIfExists('security_events');
        Schema::dropIfExists('device_links');
        Schema::dropIfExists('city_votes');
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn(['venue_type', 'venue_address', 'venue_lat', 'venue_lng', 'venue_accuracy_m', 'venue_captured_at', 'risk_score', 'risk_reasons', 'held_for_review_at']));
        foreach (['users', 'influencers'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['geo_lat', 'geo_lng', 'geo_at', 'risk_score']));
        }
        Schema::table('locations', fn (Blueprint $t) => $t->dropColumn(['is_live', 'votes_count']));
    }
};
