<?php

namespace App\Domain\Search;

use App\Domain\Pricing\Pricing;
use App\Models\Category;
use App\Models\Influencer;
use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;

/**
 * Discovery engine (database driver, indexed + eager-loaded; a Meilisearch driver can replace
 * `query()` via KUYOTO_SEARCH=meilisearch). Filters: q, city (with child towns), state, category
 * (+ sub), followers, price, language, gender, rating, verified, available, platform; sort incl. near-me.
 */
class CreatorSearch
{
    public const SORTS = ['relevance', 'price_low', 'price_high', 'rating', 'followers', 'response', 'newest', 'near'];

    public function query(array $f): Builder
    {
        $q = Influencer::public()->with(['city:id,name,name_hi,slug,parent_id', 'categories:id,name,name_hi,slug'])
            ->select(array_map(fn ($c) => 'influencers.'.$c, ['id', 'public_id', 'name', 'username', 'face_photo_path', 'city_id', 'followers_count', 'starting_rate', 'rating', 'reviews_count', 'is_verified', 'is_featured', 'featured_until', 'response_minutes', 'profile_views', 'created_at', 'languages', 'gender', 'trust_score', 'avg_engagement']));
        $geo = app(\App\Domain\Geo\Geo::class);
        if ($geo->restricted()) {
            $q->whereIn('influencers.city_id', $geo->liveIds() ?: [0]); // only cities the owner switched live
        }
        if (! empty($f['q'])) {
            $t = '%'.addcslashes((string) $f['q'], '%_').'%';
            $q->where(fn ($w) => $w->where('influencers.name', 'like', $t)->orWhere('influencers.username', 'like', $t)->orWhere('influencers.bio', 'like', $t)
                ->orWhereHas('categories', fn ($c) => $c->where('name', 'like', $t)));
        }
        if (! empty($f['city_ids']) && empty($f['city'])) { // "your area" (see Geo::areaIds)
            $ids = array_map('intval', (array) $f['city_ids']);
            $q->where(fn ($w) => $w->whereIn('influencers.city_id', $ids)->orWhereHas('workCities', fn ($c) => $c->whereIn('locations.id', $ids)));
        }
        if (($f['city'] ?? null) !== 'all' && $city = $this->city($f['city'] ?? null)) {
            $ids = Location::where('parent_id', $city->id)->pluck('id')->push($city->id);
            $q->where(fn ($w) => $w->whereIn('city_id', $ids)->orWhereHas('workCities', fn ($c) => $c->whereIn('locations.id', $ids)));
        } elseif (! empty($f['state'])) {
            $state = Location::where('type', 'state')->where('slug', $f['state'])->first();
            if ($state) {
                $q->whereIn('city_id', Location::where('parent_id', $state->id)->pluck('id'));
            }
        }
        if (! empty($f['category']) && ($cat = Category::where('slug', $f['category'])->first())) {
            $ids = Category::where('parent_id', $cat->id)->pluck('id')->push($cat->id);
            $q->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $ids));
        }
        if (! empty($f['followers'])) {
            [$min, $max] = array_map('intval', explode('-', (string) $f['followers']) + [1 => 0]);
            $q->whereBetween('followers_count', [$min, $max ?: PHP_INT_MAX]);
        }
        if (! empty($f['price_max'])) {
            $q->where('starting_rate', '<=', (int) $f['price_max'] * 100);
        }
        if (! empty($f['price_min'])) {
            $q->where('starting_rate', '>=', (int) $f['price_min'] * 100);
        }
        foreach (['language' => 'languages'] as $k => $col) {
            if (! empty($f[$k])) {
                $q->where($col, 'like', '%'.addcslashes((string) $f[$k], '%_').'%');
            }
        }
        if (! empty($f['gender'])) {
            $q->where('gender', $f['gender']);
        }
        if (! empty($f['rating'])) {
            $q->where('rating', '>=', (float) $f['rating']);
        }
        if (! empty($f['verified'])) {
            $q->where('is_verified', true);
        }
        if (! empty($f['available'])) {
            $q->where('vacation_mode', false);
        }
        if (! empty($f['platform'])) {
            $q->whereHas('socialAccounts', fn ($s) => $s->where('platform', $f['platform']));
        }
        $sort = in_array($f['sort'] ?? '', self::SORTS, true) ? $f['sort'] : 'relevance';
        if ($sort === 'near' && isset($f['lat'], $f['lng'])) {
            $q->join('locations as nl', 'nl.id', '=', 'influencers.city_id')
                ->orderByRaw('((nl.lat - ?) * (nl.lat - ?) + (nl.lng - ?) * (nl.lng - ?)) asc', [(float) $f['lat'], (float) $f['lat'], (float) $f['lng'], (float) $f['lng']]);
        }
        // Pro creators get search priority if their plan allows it (Plans & entitlements).
        // Plain column (expired features are switched off every few minutes by the scheduler) so the DB can walk an index instead of sorting every row.
        $q->orderByDesc('influencers.is_featured');
        match ($sort) {
            'price_low' => $q->orderBy('starting_rate'),
            'price_high' => $q->orderByDesc('starting_rate'),
            'rating' => $q->orderByDesc('rating')->orderByDesc('reviews_count'),
            'followers' => $q->orderByDesc('followers_count'),
            'response' => $q->orderByRaw('response_minutes IS NULL')->orderBy('response_minutes'),
            'newest' => $q->orderByDesc('influencers.created_at'),
            default => $q->orderByDesc('trust_score')->orderByDesc('rating'),
        };

        return $q->orderBy('influencers.id');
    }

    public function city(?string $v): ?Location
    {
        if (! $v) {
            return null;
        }

        return Location::whereIn('type', ['city', 'town', 'district'])->where('is_approved', true)
            ->where(fn ($w) => $w->where('slug', str($v)->slug())->orWhere('name', $v)->orWhere('pincode', $v))->orderByDesc('creators_count')->first();
    }

    /** Cards for the UI. With an origin [lat, lng] each card gets `km` (distance to the creator's city). */
    public function cards($creators, ?array $origin = null): array
    {
        $p = app(Pricing::class);
        $geo = $origin ? app(\App\Domain\Geo\Geo::class) : null;
        $value = app(\App\Domain\Pricing\FairPrice::class);

        return collect($creators)->map(function (Influencer $i) use ($p, $geo, $origin, $value) {
            $card = $i->toCard($price = $p->display($i));
            if ($geo) {
                $card['km'] = $geo->kmTo($origin[0], $origin[1], $i->city_id);
            }
            $card['value'] = $value->badge($i, $price);

            return $card;
        })->all();
    }
}
