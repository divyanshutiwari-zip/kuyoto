<?php

namespace App\Http\Controllers\Web;

use App\Domain\Analytics\Analytics;
use App\Domain\Ads\AdService;
use App\Domain\Search\CreatorSearch;
use App\Domain\Seo\Seo;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Influencer;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** Public creator directory + programmatic SEO landing pages (/city/x, /category/y, /varanasi/food-influencers). */
class DirectoryController extends Controller
{
    public const FILTERS = ['q', 'city', 'state', 'category', 'followers', 'price_min', 'price_max', 'language', 'gender', 'rating', 'verified', 'available', 'platform', 'sort', 'lat', 'lng'];

    public function __construct(private readonly CreatorSearch $search, private readonly Seo $seo) {}

    private function filters(Request $r, array $extra = []): array
    {
        $f = array_filter($r->only(self::FILTERS), fn ($v) => $v !== null && $v !== '') + $extra;

        return array_map(fn ($v) => is_string($v) ? mb_substr(strip_tags($v), 0, 80) : $v, $f);
    }

    private function page(Request $r, array $f): array
    {
        $per = (int) setting('discovery.per_page', 24);
        $origin = isset($f['lat'], $f['lng']) && $f['lat'] !== '' ? [(float) $f['lat'], (float) $f['lng']] : array_slice(app(\App\Domain\Geo\Geo::class)->current($r, $r->user('web') ?? $r->user('influencer')) ?? [], 0, 2);
        $origin = count($origin) === 2 ? [round($origin[0], 2), round($origin[1], 2)] : null;
        $run = function () use ($f, $per, $origin) {
            // Offset pagination: the ranking uses expression ORDER BYs, which cursor pagination can't handle.
            $page = $this->search->query($f)->simplePaginate($per)->withQueryString();

            return ['ids' => collect($page->items())->pluck('id')->all(), 'items' => $this->search->cards($page->items(), $origin), 'next' => $page->hasMorePages() ? $page->currentPage() + 1 : null];
        };
        // Visitors who aren't signed in see the same results for the same search → serve from cache (big DB saving at scale).
        $ttl = (int) setting('performance.search_cache_seconds', 60);
        $guest = ! $r->user('web') && ! $r->user('influencer');
        $out = $guest && $ttl > 0
            ? Cache::remember('dir.'.Cache::get('dir.v', 1).'.'.sha1(json_encode([$f, $origin, (int) $r->query('page', 1), app()->getLocale()])), $ttl, $run)
            : $run();
        \App\Support\Counters::add('influencers', 'search_appearances', $out['ids']);

        return ['items' => $out['items'], 'next' => $out['next']];
    }

    /** For a city that isn't live yet: votes + the closest live cities, so nobody hits a dead end. */
    private function cityStatus(?string $slug): ?array
    {
        if (! $slug || ! ($loc = $this->search->city($slug))) {
            return null;
        }
        $geo = app(\App\Domain\Geo\Geo::class);
        $live = $geo->isLive($loc->id);

        return ['id' => $loc->id, 'name' => $loc->label(), 'slug' => $loc->slug, 'live' => $live, 'votes' => (int) $loc->votes_count,
            'nearby_live' => ! $live && $loc->lat ? array_map(fn ($c) => ['name' => $c['name'], 'slug' => $c['slug'], 'km' => $c['km']], $geo->around((float) $loc->lat, (float) $loc->lng, 4, true)) : []];
    }

    private function render(Request $r, array $f, array $landing = [], ?array $area = null)
    {
        $data = $this->page($r, $f);
        app(Analytics::class)->track('directory.search', $r->user('web') ?? $r->user('influencer'), ['f' => array_intersect_key($f, array_flip(['city', 'category', 'q']))]);
        if (! $r->user('influencer') && (! empty($f['category']) || ! empty($f['city'])) && ! $r->hasHeader('X-Inertia-Partial-Data')) {
            app(\App\Domain\Growth\Interests::class)->record($r->user('web'), 'search', [
                'cat' => ! empty($f['category']) ? Category::whereIn('slug', (array) $f['category'])->pluck('id')->all() : [],
                'city' => ! empty($f['city']) ? Location::where('slug', $f['city'])->pluck('id')->all() : [],
            ], $r);
        }

        return Inertia::render('Public/Directory', [
            ...$data,
            'cityStatus' => $this->cityStatus($f['city'] ?? ($area['slug'] ?? null)),
            'nearArea' => $area,
            'geo' => ['ask' => (bool) setting('geo.ask_location', true)],
            'filters' => array_diff_key($f, ['city_ids' => 1]),
            'landing' => $landing ?: null,
            'options' => [
                'categories' => Category::where('is_active', true)->whereNull('parent_id')->orderBy('sort')->get(['id', 'name', 'name_hi', 'slug', 'icon'])->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->label(), 'icon' => $c->icon]),
                'followers' => collect(follower_ranges())->map(fn ($x) => ['value' => $x[0].'-'.($x[1] ?: ''), 'label' => $x[2]])->values(),
                'languages' => (array) setting('discovery.languages', ['Hindi', 'English', 'Bhojpuri', 'Marathi', 'Bengali', 'Tamil', 'Telugu', 'Gujarati', 'Punjabi', 'Kannada', 'Malayalam', 'Odia']),
                'platforms' => ['instagram' => 'Instagram', 'youtube' => 'YouTube', 'facebook' => 'Facebook', 'moj' => 'Moj', 'josh' => 'Josh', 'sharechat' => 'ShareChat'],
                'sorts' => CreatorSearch::SORTS,
            ],
            'ad' => feature('ads_enabled') ? app(AdService::class)->serve('directory_inline', ['city' => $f['city'] ?? null, 'category' => $f['category'] ?? null]) : null,
            'shortlisted' => $r->user('web') ? \App\Models\ShortlistItem::whereHas('shortlist', fn ($q) => $q->where('user_id', $r->user('web')->id))->with('influencer:id,public_id')->get()->pluck('influencer.public_id')->filter()->values() : [],
        ]);
    }

    /**
     * Location-first: with no city/keyword chosen, show only the viewer's area (their city + nearby within geo.area_km).
     * `?city=all` shows every city. Returns [filters, area-info-for-UI].
     */
    private function withArea(Request $r, array $f): array
    {
        $geo = app(\App\Domain\Geo\Geo::class);
        if (! empty($f['lat']) && ! empty($f['lng'])) {
            $f['city_ids'] = $geo->areaIds(null, (float) $f['lat'], (float) $f['lng']) ?: [0];

            return [$f, ['name' => __('ui.geo.your_location'), 'auto' => false]];
        }
        if (! empty($f['city']) || ! empty($f['q']) || ! empty($f['state'])) {
            return [$f, null];
        }
        $cur = $geo->current($r, $r->user('web') ?? $r->user('influencer'));
        if (! $cur) {
            return [$f, null];
        }
        [$lat, $lng, $cityId] = $cur;
        $c = $geo->city($cityId) ?? (($n = $geo->nearest($lat, $lng)) && $n['km'] <= (float) setting('geo.area_km', 40) ? $n : null);
        if (! $c) {
            return [$f, null];
        }
        $f['city_ids'] = $geo->areaIds($c['id'], $lat, $lng);

        return [$f, ['name' => $c['name'], 'slug' => $c['slug'], 'auto' => true]];
    }

    public function index(Request $r)
    {
        [$f, $area] = $this->withArea($r, $this->filters($r));
        $city = $this->search->city($f['city'] ?? null);
        $this->seo->set(['title' => $city ? __('ui.seo.creators_in', ['city' => $city->label()]) : ($area && $area['auto'] ? __('ui.seo.creators_in', ['city' => $area['name']]) : __('ui.seo.directory_title')), 'description' => __('ui.seo.directory_desc'),
            'canonical' => url('/creators'), 'noindex' => count($f) > 2]);

        return $this->render($r, $f, [], $area);
    }

    public function json(Request $r)
    {
        return response()->json($this->page($r, $this->withArea($r, $this->filters($r))[0]));
    }

    public function city(Request $r, string $city)
    {
        $loc = Location::whereIn('type', ['city', 'town', 'district'])->where('slug', $city)->where('is_approved', true)->firstOrFail();

        return $this->landing($r, $loc, null);
    }

    public function category(Request $r, string $category)
    {
        $cat = Category::where('slug', $category)->where('is_active', true)->firstOrFail();

        return $this->landing($r, null, $cat);
    }

    public function cityCategory(Request $r, string $city, string $category)
    {
        $loc = Location::whereIn('type', ['city', 'town', 'district'])->where('slug', $city)->where('is_approved', true)->firstOrFail();
        $cat = Category::where('slug', $category)->where('is_active', true)->firstOrFail();

        return $this->landing($r, $loc, $cat);
    }

    private function landing(Request $r, ?Location $loc, ?Category $cat)
    {
        $f = $this->filters($r, array_filter(['city' => $loc?->slug, 'category' => $cat?->slug]));
        $cityName = $loc?->label();
        $catName = $cat?->label();
        $title = match (true) {
            $loc && $cat => __('ui.seo.cat_in_city', ['category' => $catName, 'city' => $cityName]),
            (bool) $loc => __('ui.seo.creators_in', ['city' => $cityName]),
            default => __('ui.seo.cat_creators', ['category' => $catName]),
        };
        $count = $this->search->query(array_filter(['city' => $loc?->slug, 'category' => $cat?->slug]))->count();
        $canonical = $loc && $cat ? url("/{$loc->slug}/{$cat->slug}-influencers") : ($loc ? url('/city/'.$loc->slug) : url('/category/'.$cat->slug));
        $this->seo->set(['title' => $title, 'description' => __('ui.seo.landing_desc', ['count' => $count, 'where' => $cityName ?? 'India', 'what' => $catName ?? __('ui.common.creators')]), 'canonical' => $canonical,
            'noindex' => $count < (int) setting('seo.thin_page_min_results', 3)]);
        $this->seo->schema(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_values(array_filter([
            ['@type' => 'ListItem', 'position' => 1, 'name' => setting('site.name', 'Kuyoto'), 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __('ui.nav.creators'), 'item' => url('/creators')],
            $loc ? ['@type' => 'ListItem', 'position' => 3, 'name' => $cityName, 'item' => url('/city/'.$loc->slug)] : null,
            $cat ? ['@type' => 'ListItem', 'position' => $loc ? 4 : 3, 'name' => $catName, 'item' => $canonical] : null]))]);

        $nearby = $loc ? Location::where('parent_id', $loc->parent_id)->whereKeyNot($loc->id)->where('is_approved', true)->where('creators_count', '>', 0)->orderByDesc('creators_count')->limit(12)->get(['name', 'name_hi', 'slug']) : collect();

        return $this->render($r, $f, ['title' => $title, 'count' => $count, 'city' => $loc ? ['slug' => $loc->slug, 'name' => $cityName] : null, 'category' => $cat ? ['slug' => $cat->slug, 'name' => $catName] : null,
            'intro' => $cat && $loc ? __('ui.seo.landing_intro', ['category' => $catName, 'city' => $cityName]) : null,
            'nearby' => $nearby->map(fn ($n) => ['name' => $n->label(), 'url' => $cat ? url("/{$n->slug}/{$cat->slug}-influencers") : url('/city/'.$n->slug)]),
            'related' => $loc ? Category::where('is_active', true)->whereNull('parent_id')->when($cat, fn ($q) => $q->whereKeyNot($cat->id))->orderByDesc('creators_count')->limit(10)->get(['name', 'name_hi', 'slug'])
                ->map(fn ($c) => ['name' => $c->label(), 'url' => url("/{$loc->slug}/{$c->slug}-influencers")]) : []]);
    }

    /** City/town autocomplete (pickers everywhere). */
    public function locations(Request $r)
    {
        $q = trim((string) $r->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json(['items' => Location::whereIn('type', ['city', 'town'])->where('is_approved', true)->orderByDesc('is_featured')->orderByDesc('creators_count')->limit(12)->get(['id', 'name', 'name_hi', 'slug', 'type'])
                ->map(fn ($l) => ['id' => $l->id, 'name' => $l->label(), 'slug' => $l->slug, 'type' => $l->type])]);
        }
        $like = addcslashes($q, '%_').'%';
        $items = Location::with('parent:id,name')->whereIn('type', ['city', 'town', 'district', 'area'])->where('is_approved', true)
            ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('name_hi', 'like', $like)->orWhere('pincode', 'like', $like))
            ->orderByRaw("CASE type WHEN 'city' THEN 0 WHEN 'town' THEN 1 ELSE 2 END")->orderByDesc('creators_count')->limit(15)->get(['id', 'name', 'name_hi', 'slug', 'type', 'parent_id']);

        return response()->json(['items' => $items->map(fn ($l) => ['id' => $l->id, 'name' => $l->label(), 'slug' => $l->slug, 'type' => $l->type, 'parent' => $l->parent?->name])]);
    }

    /** Anyone can suggest a missing town; admin approves (Superadmin → Locations). */
    public function suggestTown(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|min:2|max:80', 'district' => 'nullable|string|max:80', 'pincode' => 'nullable|digits:6']);
        $parent = ! empty($d['district']) ? Location::where('type', 'district')->where('name', $d['district'])->first() : null;
        $who = $r->user('web') ?? $r->user('influencer');
        $loc = Location::firstOrCreate(['parent_id' => $parent?->id, 'slug' => Str::slug($d['name'])], ['type' => 'town', 'name' => Str::title($d['name']), 'pincode' => $d['pincode'] ?? null,
            'is_approved' => false, 'suggested_by_type' => $who?->getMorphClass(), 'suggested_by_id' => $who?->getKey()]);

        return $r->wantsJson() ? response()->json(['id' => $loc->id, 'name' => $loc->name, 'pending' => ! $loc->is_approved]) : back()->with('success', __('ui.locations.suggested'));
    }
}
