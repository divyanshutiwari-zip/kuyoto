<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Write-behind counters for hot, non-critical numbers (search appearances, profile views).
 * Instead of one UPDATE per page view (thousands per minute at scale), hits are added in cache
 * and written to the database in one batch every minute by the scheduler (`counters:flush`).
 */
class Counters
{
    private const ALLOWED = ['influencers' => ['search_appearances', 'profile_views']];

    public static function add(string $table, string $column, array $ids, int $by = 1): void
    {
        if (! in_array($column, self::ALLOWED[$table] ?? [], true) || ! $ids) {
            return;
        }
        if (! setting('performance.buffer_counters', true)) {
            DB::table($table)->whereIn('id', $ids)->increment($column, $by);

            return;
        }
        $dirtyKey = "ctr.dirty.$table.$column";
        foreach ($ids as $id) {
            $k = "ctr.$table.$column.$id";
            Cache::add($k, 0, 86400);
            Cache::increment($k, $by);
        }
        rescue(fn () => Cache::lock("lock.$dirtyKey", 5)->block(2, function () use ($dirtyKey, $ids) {
            Cache::put($dirtyKey, array_values(array_unique([...Cache::get($dirtyKey, []), ...array_map('intval', $ids)])), 86400);
        }), null, false);
    }

    /** Called every minute. Returns rows updated. */
    public static function flush(): int
    {
        $n = 0;
        foreach (self::ALLOWED as $table => $cols) {
            foreach ($cols as $column) {
                $dirtyKey = "ctr.dirty.$table.$column";
                $ids = rescue(fn () => Cache::lock("lock.$dirtyKey", 5)->block(2, fn () => Cache::pull($dirtyKey, [])), [], false) ?: [];
                $byAmount = [];
                foreach ($ids as $id) {
                    $v = (int) Cache::pull("ctr.$table.$column.$id", 0);
                    if ($v > 0) {
                        $byAmount[$v][] = $id;
                    }
                }
                foreach ($byAmount as $v => $group) {
                    foreach (array_chunk($group, 500) as $chunk) {
                        $n += DB::table($table)->whereIn('id', $chunk)->increment($column, $v);
                    }
                }
            }
        }

        return $n;
    }
}
