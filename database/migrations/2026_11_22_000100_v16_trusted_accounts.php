<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Trusted" accounts (your team / testers): skip fake-booking limits, device checks and the IP flood guard. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'influencers'] as $table) {
            if (! Schema::hasColumn($table, 'is_trusted')) {
                Schema::table($table, fn (Blueprint $t) => $t->boolean('is_trusted')->default(false));
            }
        }
    }

    public function down(): void
    {
        foreach (['users', 'influencers'] as $table) {
            if (Schema::hasColumn($table, 'is_trusted')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('is_trusted'));
            }
        }
    }
};
