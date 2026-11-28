<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** v1.5: interest profile (what each person browses/books) + safer browser-push subscriptions. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'influencers'] as $table) {
            if (! Schema::hasColumn($table, 'interests')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->json('interests')->nullable();
                    $t->timestamp('interest_alert_at')->nullable();
                });
            }
        }
        if (! Schema::hasColumn('users', 'dashboard_prefs')) {
            Schema::table('users', fn (Blueprint $t) => $t->json('dashboard_prefs')->nullable());
        }
        Schema::table('push_subscriptions', function (Blueprint $t) {
            $t->string('endpoint_hash', 64)->nullable()->index();
            $t->string('device', 120)->nullable();
        });
    }

    public function down(): void
    {
        foreach (['users', 'influencers'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['interests', 'interest_alert_at']));
        }
        Schema::table('push_subscriptions', fn (Blueprint $t) => $t->dropColumn(['endpoint_hash', 'device']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('dashboard_prefs'));
    }
};
