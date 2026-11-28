<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Index that matches the default "best match" sort, so search stays fast with lakhs of creators. */
return new class extends Migration
{
    public function up(): void
    {
        rescue(fn () => Schema::table('influencers', fn (Blueprint $t) => $t->index(['status', 'is_featured', 'trust_score', 'rating', 'id'], 'inf_rank_idx')), null, false);
        rescue(fn () => Schema::table('influencers', fn (Blueprint $t) => $t->index(['status', 'city_id', 'is_featured', 'trust_score'], 'inf_city_rank_idx')), null, false);
    }

    public function down(): void
    {
        rescue(fn () => Schema::table('influencers', fn (Blueprint $t) => $t->dropIndex('inf_rank_idx')), null, false);
        rescue(fn () => Schema::table('influencers', fn (Blueprint $t) => $t->dropIndex('inf_city_rank_idx')), null, false);
    }
};
