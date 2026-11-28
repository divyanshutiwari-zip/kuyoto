<?php

namespace App\Domain\Growth;

use App\Models\Category;
use App\Models\Influencer;
use App\Models\Location;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;

/**
 * Interest profile — "what does this person care about?" — built from what they do:
 * profile views, searches, shortlists, booking requests, campaign views/applications.
 * Scores fade over time (half-life ~2 weeks), so recent behaviour matters most.
 *
 * Cheap by design: signals collect in cache and are written to the DB at most once every 10 minutes
 * per person. Guests keep a small cookie instead (no DB at all).
 * Used for: "For you" rows, ordering of suggestions, and interest-based notifications.
 */
class Interests
{
    public const WEIGHTS = ['view' => 1.0, 'search' => 2.0, 'shortlist' => 3.0, 'chat' => 3.0, 'book' => 5.0, 'campaign_view' => 1.0, 'apply' => 4.0, 'signup' => 6.0];

    private const HALF_LIFE_DAYS = 14;

    private const COOKIE = 'kuyoto_int';

    /** $signals: ['cat' => [ids], 'city' => [ids]] */
    public function record(?object $who, string $action, array $signals, ?Request $r = null): void
    {
        if (! setting('growth.interest_tracking', true)) {
            return;
        }
        // Personalisation must never break a page.
        rescue(fn () => $this->doRecord($who, $action, $signals, $r), null, true);
    }

    private function doRecord(?object $who, string $action, array $signals, ?Request $r): void
    {
        $w = self::WEIGHTS[$action] ?? 1.0;
        $signals = array_map(fn ($ids) => array_slice(array_values(array_unique(array_filter(array_map('intval', (array) $ids)))), 0, 5), $signals);
        if (! $who) {
            $this->recordGuest($signals, $w, $r ?? request());

            return;
        }
        $key = 'int.buf.'.$who->getMorphClass().'.'.$who->getKey();
        $buf = Cache::get($key, []);
        foreach ($signals as $dim => $ids) {
            foreach ($ids as $id) {
                $buf[$dim][$id] = ($buf[$dim][$id] ?? 0) + $w;
            }
        }
        Cache::put($key, $buf, now()->addHour());
        if (Cache::add($key.'.lock', 1, now()->addMinutes(10)) || $action === 'book' || $action === 'signup') {
            $this->flush($who);
        }
    }

    /** Writes buffered signals with time decay. */
    public function flush(object $who): void
    {
        $key = 'int.buf.'.$who->getMorphClass().'.'.$who->getKey();
        $buf = Cache::pull($key, []);
        if (! $buf) {
            return;
        }
        $cur = $this->decayed((array) ($who->interests ?? []));
        foreach ($buf as $dim => $ids) {
            foreach ($ids as $id => $w) {
                $cur[$dim][$id] = round(($cur[$dim][$id] ?? 0) + $w, 2);
            }
        }
        foreach ($cur as $dim => $ids) {
            if (! is_array($ids)) {
                continue;
            }
            arsort($ids);
            $cur[$dim] = array_slice($ids, 0, 12, true); // keep it tiny
        }
        $cur['at'] = now()->timestamp;
        $who->forceFill(['interests' => $cur])->saveQuietly();
    }

    /** Top N ids per dimension, strongest first. Includes not-yet-flushed signals. */
    public function top(?object $who, string $dim, int $n = 3, ?Request $r = null): array
    {
        $scores = $who ? (array) ($this->decayed((array) ($who->interests ?? []))[$dim] ?? []) : (array) ($this->guest($r ?? request())[$dim] ?? []);
        if ($who) {
            foreach ((array) (Cache::get('int.buf.'.$who->getMorphClass().'.'.$who->getKey(), [])[$dim] ?? []) as $id => $w) {
                $scores[$id] = ($scores[$id] ?? 0) + $w;
            }
        }
        arsort($scores);

        return array_map('intval', array_slice(array_keys(array_filter($scores, fn ($s) => $s >= 1)), 0, $n));
    }

    /** Readable summary for the person's own "Your interests" chips. */
    public function labels(?object $who): array
    {
        $cats = $this->top($who, 'cat', 4);
        $cities = $this->top($who, 'city', 3);

        return [
            'categories' => $cats ? Category::whereIn('id', $cats)->get()->sortBy(fn ($c) => array_search($c->id, $cats))->map(fn ($c) => ['id' => $c->id, 'slug' => $c->slug, 'name' => $c->label()])->values()->all() : [],
            'cities' => $cities ? Location::whereIn('id', $cities)->get()->sortBy(fn ($c) => array_search($c->id, $cities))->map(fn ($c) => ['id' => $c->id, 'slug' => $c->slug, 'name' => $c->label()])->values()->all() : [],
        ];
    }

    public function forget(object $who): void
    {
        Cache::forget('int.buf.'.$who->getMorphClass().'.'.$who->getKey());
        $who->forceFill(['interests' => null])->saveQuietly();
    }

    /** Helper: signals from a creator (their categories + city). */
    public static function ofCreator(Influencer $c): array
    {
        return ['cat' => $c->relationLoaded('categories') ? $c->categories->pluck('id')->all() : $c->categories()->pluck('categories.id')->all(), 'city' => [$c->city_id]];
    }

    private function decayed(array $i): array
    {
        $at = (int) ($i['at'] ?? 0);
        unset($i['at']);
        if (! $at) {
            return $i;
        }
        $f = 0.5 ** (max(0, now()->timestamp - $at) / 86400 / self::HALF_LIFE_DAYS);
        foreach ($i as $dim => $ids) {
            foreach ((array) $ids as $id => $s) {
                $i[$dim][$id] = round($s * $f, 2);
            }
        }

        return $i;
    }

    private function guest(Request $r): array
    {
        $raw = json_decode((string) $r->cookie(self::COOKIE, ''), true);

        return is_array($raw) ? $raw : [];
    }

    private function recordGuest(array $signals, float $w, Request $r): void
    {
        $g = $this->guest($r);
        foreach ($signals as $dim => $ids) {
            if (! in_array($dim, ['cat', 'city'], true) || ! $ids) {
                continue;
            }
            $g[$dim] = (array) ($g[$dim] ?? []);
            foreach ($ids as $id) {
                $g[$dim][$id] = min(50, ($g[$dim][$id] ?? 0) + $w);
            }
            arsort($g[$dim]);
            $g[$dim] = array_slice($g[$dim], 0, 6, true);
        }
        Cookie::queue(self::COOKIE, json_encode($g), 60 * 24 * 60);
    }
}
