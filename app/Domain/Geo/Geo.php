<?php

namespace App\Domain\Geo;

use App\Models\Location;
use App\Support\IndiaCities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;

/**
 * Location brain: nearest city, which cities are live, distances, and the visitor's remembered spot.
 * The city list (≈ a few hundred rows) is cached, so "near me" never scans the creators table.
 * Privacy: a person's own position is rounded to ~1 km before it is stored anywhere.
 */
class Geo
{
    public const COOKIE = 'kuyoto_geo';

    /** [id, name, name_hi, slug, lat, lng, is_live, tier, state] for every approved city/town with coordinates. */
    public function cities(): array
    {
        return Cache::remember('geo.cities.v'.Cache::get('geo.v', 1), 3600, fn () => Location::query()->from('locations as l')
            ->leftJoin('locations as p', 'p.id', '=', 'l.parent_id')
            ->whereIn('l.type', ['city', 'town', 'district'])->where('l.is_approved', true)->whereNotNull('l.lat')
            ->get(['l.id', 'l.name', 'l.name_hi', 'l.slug', 'l.lat', 'l.lng', 'l.is_live', 'l.tier', 'l.creators_count', 'l.votes_count', 'p.name as state'])
            ->map(fn ($c) => ['id' => (int) $c->id, 'name' => $c->name, 'name_hi' => $c->name_hi, 'slug' => $c->slug, 'lat' => (float) $c->lat, 'lng' => (float) $c->lng,
                'live' => (bool) $c->is_live, 'tier' => $c->tier, 'creators' => (int) $c->creators_count, 'votes' => (int) $c->votes_count, 'state' => $c->state])->all());
    }

    public function flush(): void
    {
        Cache::increment('geo.v') ?: Cache::put('geo.v', 2);
        Cache::forget('geo.live_ids');
    }

    /** IDs of live cities (used by search & booking guards). */
    public function liveIds(): array
    {
        return Cache::remember('geo.live_ids', 600, fn () => Location::where('is_live', true)->pluck('id')->all());
    }

    public function restricted(): bool
    {
        return (bool) setting('geo.only_live_cities', true);
    }

    public function isLive(?int $cityId): bool
    {
        return ! $this->restricted() || ($cityId && in_array($cityId, $this->liveIds(), true));
    }

    /** Cities sorted by distance from a point, each with `km`. */
    public function around(float $lat, float $lng, int $limit = 10, ?bool $live = null, ?float $maxKm = null): array
    {
        $out = [];
        foreach ($this->cities() as $c) {
            if ($live !== null && $c['live'] !== $live) {
                continue;
            }
            $c['km'] = IndiaCities::km($lat, $lng, $c['lat'], $c['lng']);
            if ($maxKm !== null && $c['km'] > $maxKm) {
                continue;
            }
            $out[] = $c;
        }
        usort($out, fn ($a, $b) => $a['km'] <=> $b['km']);

        return array_slice($out, 0, $limit);
    }

    /**
     * "Your area" = your own city + its sub-areas + other cities within `geo.area_km` (default 40 km).
     * Feeds, home and search use this so a Kanpur brand never sees Varanasi creators unless they choose another city.
     */
    public function areaIds(?int $cityId, ?float $lat = null, ?float $lng = null): array
    {
        $km = (float) setting('geo.area_km', 40);
        if ($cityId && ($lat === null || $lng === null)) {
            foreach ($this->cities() as $c) {
                if ($c['id'] === $cityId) {
                    [$lat, $lng] = [$c['lat'], $c['lng']];
                    break;
                }
            }
        }
        $ids = $cityId ? [$cityId] : [];
        if ($lat !== null && $lng !== null) {
            if (! $cityId && ($n = $this->nearest($lat, $lng)) && $n['km'] <= $km) {
                $ids[] = $n['id'];
            }
            foreach ($this->around($lat, $lng, 25, null, $km) as $c) {
                $ids[] = $c['id'];
            }
        }
        if ($ids) {
            $ids = array_merge($ids, Location::whereIn('parent_id', $ids)->pluck('id')->all());
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /** City row for an id (from the cached list). */
    public function city(?int $id): ?array
    {
        foreach ($id ? $this->cities() : [] as $c) {
            if ($c['id'] === $id) {
                return $c;
            }
        }

        return null;
    }

    public function nearest(float $lat, float $lng): ?array
    {
        return $this->around($lat, $lng, 1)[0] ?? null;
    }

    /** Distance from a point to a city id (null if unknown). */
    public function kmTo(?float $lat, ?float $lng, ?int $cityId): ?float
    {
        if ($lat === null || $lng === null || ! $cityId) {
            return null;
        }
        foreach ($this->cities() as $c) {
            if ($c['id'] === $cityId) {
                return IndiaCities::km($lat, $lng, $c['lat'], $c['lng']);
            }
        }

        return null;
    }

    /** The visitor's spot: cookie → account → account's city. Returns [lat, lng, cityId, source] or null. */
    public function current(?Request $r = null, ?object $who = null): ?array
    {
        $r ??= request();
        $raw = (string) $r->cookie(self::COOKIE, '');
        if (preg_match('/^(-?\d+\.\d+),(-?\d+\.\d+),(\d*)$/', $raw, $m)) {
            return [(float) $m[1], (float) $m[2], $m[3] !== '' ? (int) $m[3] : null, 'device'];
        }
        if ($who && $who->geo_lat !== null) {
            return [(float) $who->geo_lat, (float) $who->geo_lng, $who->city_id, 'account'];
        }
        if ($who && $who->city_id) {
            foreach ($this->cities() as $c) {
                if ($c['id'] === (int) $who->city_id) {
                    return [$c['lat'], $c['lng'], $c['id'], 'city'];
                }
            }
        }

        return null;
    }

    /** Remember a position (rounded ~1 km) on this device and, if logged in, on the account (max once per 30 min). */
    public function remember(float $lat, float $lng, ?int $cityId, ?object $who = null): void
    {
        $lat = round($lat, 2);
        $lng = round($lng, 2);
        Cookie::queue(self::COOKIE, "$lat,$lng,".($cityId ?? ''), 60 * 24 * 30, null, null, null, false); // readable by JS for instant UI
        if ($who && (! $who->geo_at || $who->geo_at->lt(now()->subMinutes(30)))) {
            $who->forceFill(['geo_lat' => $lat, 'geo_lng' => $lng, 'geo_at' => now()])->saveQuietly();
        }
    }

    public static function inIndia(float $lat, float $lng): bool
    {
        return $lat >= 6 && $lat <= 37.5 && $lng >= 68 && $lng <= 97.5;
    }
}
