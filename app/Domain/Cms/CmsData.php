<?php

namespace App\Domain\Cms;

use App\Domain\Ads\AdService;
use App\Domain\Search\CreatorSearch;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Form;
use App\Models\Influencer;
use App\Models\Location;
use App\Models\Plan;
use App\Models\Portfolio;
use App\Models\User;
use App\Models\Campaign;
use App\Models\PageSection;
use App\Models\WaitlistEntry;
use Illuminate\Support\Facades\Cache;

/**
 * Resolves dynamic data for CMS sections (server-side, cached, no N+1) so the React renderer
 * only receives plain JSON. Cache is versioned: bumping the version invalidates everything.
 */
class CmsData
{
    private const TTL = 120;

    public function key(string $k): string
    {
        return 'cms.v'.Cache::get('cms.version', 1).'.'.app()->getLocale().'.'.$k;
    }

    public function flush(): void
    {
        Cache::forever('cms.version', (int) Cache::get('cms.version', 1) + 1);
    }

    public function resolve(PageSection $s, array $ctx = []): array
    {
        $d = $s->data();

        return match ($s->type) {
            'hero_facewall' => ['wall' => $this->wall($d), 'counters' => array_map(fn ($c) => ['value' => $this->counter($c['value'] ?? ''), 'label' => $c['label'] ?? ''], $d['counters'] ?? []),
                'cities' => $this->cities(60)->pluck('name'), 'categories' => $this->categories(['limit' => 30])] + $d, // computed values first: `+` keeps the left side
            'hero_split' => $d + ($d['show_creator_stack'] ? ['stack' => $this->wall(['wall_source' => 'creators'], 5)] : []),
            'categories_grid' => $d + ['items' => $this->categories($d)],
            'creators_spotlight' => $d + ['items' => $this->creators($d, $ctx)],
            'work_showcase' => $d + ['items' => $this->showcase($d)],
            'showcase_reels', 'showcase_cases', 'showcase_reviews', 'showcase_brands' => $d + ['items' => app(Showcase::class)->items(
                match ($s->page?->slug) { 'home' => 'home', 'for-brands' => 'for_brands', 'for-creators' => 'for_creators', default => '' },
                ['showcase_reels' => ['reel'], 'showcase_cases' => ['case_study'], 'showcase_reviews' => ['review'], 'showcase_brands' => ['brand']][$s->type],
                (int) ($d['limit'] ?? 10), (bool) ($d['featured_only'] ?? false))],
            'cities_marquee' => $d + ['items' => $this->cities((int) ($d['limit'] ?? 30))->map(fn ($c) => ['name' => $c->label(), 'slug' => $c->slug, 'count' => $c->creators_count])->merge(collect($d['extra'] ?? [])->map(fn ($n) => ['name' => $n, 'slug' => str($n)->slug()->toString(), 'count' => null]))->values()],
            'pricing_plans' => $d + ['plans' => $this->plans($d['audience'] ?? 'both')],
            'earning_calculator' => $d + ['calc' => ['per1k' => (int) setting('calculator.rate_per_1k_followers', 15000), 'min' => (int) setting('calculator.min_rate', 50000), 'commission' => (float) setting('commerce.influencer_commission_percent', 10)]],
            'blog_feed' => $d + ['posts' => $this->posts($d)],
            'custom_form' => $d + ['form' => ($f = Form::where('slug', $d['form_slug'] ?? '')->where('is_active', true)->first()) ? ['slug' => $f->slug, 'fields' => $f->fields, 'success' => $f->t('success_message')] : null],
            'waitlist_form' => $d + ['leaderboard' => ! empty($d['show_leaderboard']) ? $this->leaderboard() : [], 'total' => Cache::remember($this->key('wl.total'), self::TTL, fn () => WaitlistEntry::count())],
            'ad_slot' => $d + ['ad' => app(AdService::class)->serve($d['slot_key'] ?? '', $ctx)],
            'video_embed' => $d + ['embed' => app(\App\Domain\Media\LinkPreview::class)->embedUrl((string) ($d['url'] ?? ''))],
            default => $d,
        };
    }

    public function counters(): array
    {
        return Cache::remember($this->key('counters'), self::TTL, fn () => [
            '{creators}' => compact_number(Influencer::public()->count()).'+',
            '{cities}' => compact_number(Location::whereIn('type', ['city', 'town'])->where('is_approved', true)->count()).'+',
            '{brands}' => compact_number(User::count()).'+',
            '{campaigns}' => compact_number(Campaign::count()).'+',
        ]);
    }

    public function counter(string $v): string
    {
        return strtr($v, $this->counters());
    }

    public function wall(array $d, int $limit = 40): array
    {
        $img = [];
        if (in_array($d['wall_source'] ?? 'both', ['creators', 'both'], true)) {
            // Only REAL uploaded face photos. Seed/placeholder art is used only when nobody has uploaded yet.
            $img = Cache::remember($this->key('wall.'.$limit), self::TTL, fn () => Influencer::public()->whereNotNull('face_photo_path')
                ->where('face_photo_path', 'not like', 'images/%')->where('face_photo_path', 'not like', 'brand/%')
                ->orderByDesc('is_featured')->orderByDesc('profile_views')->limit($limit)
                ->get(['id', 'name', 'face_photo_path'])->map(fn ($i) => ['src' => $i->facePhotoUrl(), 'alt' => $i->name])->all());
        }
        if (in_array($d['wall_source'] ?? 'both', ['uploaded', 'both'], true)) {
            foreach ($d['wall_images'] ?? [] as $r) {
                if (! empty($r['image'])) {
                    $img[] = ['src' => media_url($r['image']), 'alt' => $r['alt'] ?? ''];
                }
            }
        }

        $placeholders = array_map(fn ($n) => ['src' => asset("images/placeholders/face-{$n}.svg"), 'alt' => ''], range(1, 12));
        if ($img === []) {
            return $placeholders;
        }
        // A few real faces only: mix them with neutral tiles so the wall doesn't repeat one person 50 times.
        // Once there are 8+ real photos the wall is 100% real creators.
        $min = 8;
        if (count($img) < $min) {
            $out = [];
            foreach (range(0, $min - 1) as $i) {
                $out[] = $i % 2 === 0 && isset($img[intdiv($i, 2)]) ? $img[intdiv($i, 2)] : ($img[$i] ?? $placeholders[$i]);
            }

            return array_values(array_unique(array_merge($img, $out), SORT_REGULAR));
        }

        return $img;
    }

    public function categories(array $d): array
    {
        $limit = (int) ($d['limit'] ?? 8);
        $src = $d['source'] ?? 'auto';
        $slugs = $d['slugs'] ?? [];

        return Cache::remember($this->key('cats.'.md5(json_encode([$limit, $src, $slugs]))), self::TTL, function () use ($limit, $src, $slugs) {
            $q = Category::where('is_active', true)->whereNull('parent_id');
            $list = match ($src) {
                'manual' => $q->whereIn('slug', $slugs)->get()->sortBy(fn ($c) => array_search($c->slug, $slugs, true)),
                'featured' => $q->where('is_featured', true)->orderBy('sort')->limit($limit)->get(),
                default => $q->orderByDesc('creators_count')->orderBy('sort')->limit($limit)->get(),
            };

            return $list->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->label(), 'image' => $c->imageUrl(), 'accent' => $c->accent, 'icon' => $c->icon, 'count' => $c->creators_count])->values()->all();
        });
    }

    public function creators(array $d, array $ctx = []): array
    {
        $limit = (int) ($d['limit'] ?? 8);
        $city = $d['city_slug'] ?? null; // a section pinned to one city by the owner stays on that city
        $area = ! $city && ! empty($ctx['area']) ? $ctx['area'] : null; // otherwise: the visitor's own area
        $sort = match ($d['source'] ?? 'trending') { 'top_rated' => 'rating', 'newest' => 'newest', default => 'relevance' };
        $key = $this->key('cr.'.md5(json_encode([$d['source'] ?? '', $city, $area, $d['category_slug'] ?? '', $limit])));

        return Cache::remember($key, self::TTL, function () use ($d, $city, $area, $sort, $limit) {
            $s = app(CreatorSearch::class);
            $q = $s->query(array_filter(['city' => $city, 'city_ids' => $area, 'category' => $d['category_slug'] ?? null, 'sort' => $sort]));
            if (($d['source'] ?? '') === 'featured') {
                $q->where('is_featured', true);
            } elseif (($d['source'] ?? '') === 'trending') {
                $q->reorder()->orderByDesc('profile_views')->orderBy('influencers.id');
            }

            return $s->cards($q->limit($limit)->get());
        });
    }

    public function cities(int $limit)
    {
        return Cache::remember($this->key('cities.'.$limit), self::TTL, fn () => Location::whereIn('type', ['city', 'town'])->where('is_approved', true)
            ->orderByDesc('is_featured')->orderByDesc('creators_count')->orderBy('name')->limit($limit)->get(['id', 'name', 'name_hi', 'slug', 'creators_count']));
    }

    public function showcase(array $d): array
    {
        $limit = (int) ($d['limit'] ?? 10);
        $items = [];
        if (in_array($d['source'] ?? 'both', ['auto', 'both'], true)) {
            $items = Cache::remember($this->key('show.'.$limit), self::TTL, fn () => Portfolio::where('is_showcased', true)->where('status', 'visible')
                ->whereHas('influencer', fn ($q) => $q->public())->with('influencer:id,name,username')->latest()->limit($limit)->get()
                ->map(fn ($p) => ['type' => $p->type, 'url' => $p->url, 'thumbnail' => $p->thumbnailUrl(), 'creator' => $p->influencer->name, 'username' => $p->influencer->username, 'caption' => $p->caption, 'metric' => $p->metric])->all());
        }
        if (in_array($d['source'] ?? 'both', ['manual', 'both'], true)) {
            foreach ($d['items'] ?? [] as $r) {
                $items[] = $r + ['thumbnail' => media_url($r['thumbnail'] ?? null)];
            }
        }

        return array_slice($items, 0, $limit);
    }

    public function plans(string $audience): array
    {
        return Cache::remember($this->key('plans.'.$audience), self::TTL, fn () => Plan::with('entitlements')->where('is_active', true)
            ->when($audience !== 'both', fn ($q) => $q->where('audience', $audience))->orderBy('sort')->get()
            ->map(fn ($p) => ['slug' => $p->slug, 'name' => $p->t('name'), 'description' => $p->t('description'), 'audience' => $p->audience, 'price' => $p->price, 'interval' => $p->interval,
                'trial_days' => $p->trial_days, 'badge' => $p->badge, 'features' => $p->entitlements->filter(fn ($e) => $e->value !== '0' && $e->value !== 'false' && config('entitlements.'.$p->audience.'.'.$e->key))
                    ->map(fn ($e) => ['key' => $e->key, 'value' => $e->value, 'label' => config('entitlements.'.$p->audience.'.'.$e->key)[0], 'type' => config('entitlements.'.$p->audience.'.'.$e->key)[1]])->values()])->all());
    }

    public function posts(array $d): array
    {
        return Cache::remember($this->key('posts.'.md5(json_encode($d['category'] ?? '').($d['limit'] ?? 3))), self::TTL, fn () => BlogPost::published()->with(['author:id,name,slug', 'blogCategory:id,slug,name'])
            ->when(! empty($d['category']), fn ($q) => $q->whereHas('blogCategory', fn ($c) => $c->where('slug', $d['category'])))
            ->latest('published_at')->limit((int) ($d['limit'] ?? 3))->get()->map(fn ($p) => self::postCard($p))->all());
    }

    public static function postCard(BlogPost $p): array
    {
        return ['slug' => $p->slug, 'title' => $p->t('title'), 'excerpt' => $p->t('excerpt'), 'cover' => media_url($p->cover_path), 'author' => $p->author?->name,
            'category' => $p->blogCategory?->t('name'), 'date' => $p->published_at?->toDateString(), 'minutes' => $p->reading_minutes, 'sponsored' => $p->is_sponsored];
    }

    public function leaderboard(): array
    {
        return Cache::remember($this->key('wl.lb'), self::TTL, fn () => WaitlistEntry::where('referrals_count', '>', 0)->orderByDesc('referrals_count')->limit(10)->get(['name', 'city', 'referrals_count'])
            ->map(fn ($w) => ['name' => mb_substr($w->name, 0, 1).str_repeat('•', 3).' '.mb_substr(strrchr(' '.$w->name, ' ') ?: '', 1, 1), 'city' => $w->city, 'referrals' => $w->referrals_count])->all());
    }
}
