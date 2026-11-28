<?php

namespace App\Domain\Home;

use App\Domain\Cms\CmsData;
use App\Domain\Growth\Levels;
use App\Domain\Ledger\Wallets;
use App\Domain\Search\CreatorSearch;
use App\Models\Booking;
use App\Models\Campaign;
use App\Models\Event;
use App\Models\Influencer;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * The home screen a logged-in person sees instead of the marketing page.
 * A brand gets discovery (categories, creators near them, top rated…); a creator gets their own numbers,
 * where they stand, who is trending in their category, and open work. No "join" pitches for either.
 * Which rows show, and in which order, is set in Superadmin → Settings → Logged-in home.
 */
class HomeFeed
{
    public const BRAND_RAILS = ['for_you', 'categories', 'nearby', 'trending', 'top_rated', 'budget', 'new', 'events', 'learn'];

    public const CREATOR_RAILS = ['standing', 'campaigns', 'category_top', 'trending', 'city_rising', 'events', 'learn'];

    public function __construct(private readonly CreatorSearch $search, private readonly CmsData $cms) {}

    public function brand(User $u): array
    {
        $owner = $u->owner_id ? (User::find($u->owner_id) ?? $u) : $u;
        $city = $owner->city_id ? \App\Models\Location::find($owner->city_id) : null;
        $n = max(4, min(16, (int) setting('home.rail_size', 10)));
        $rails = [];
        // Every creator rail is limited to the brand's area (own city + nearby). No city set → whole country.
        $seen = [];
        $area = $city ? ['city_ids' => app(\App\Domain\Geo\Geo::class)->areaIds($city->id) ?: [0]] : [];
        foreach ($this->order('home.brand_rails', self::BRAND_RAILS) as $key) {
            $rail = match ($key) {
                'for_you' => $this->forYou($u, $owner, $city, $n, $area),
                'categories' => ['kind' => 'categories', 'title' => __('ui.home.r_categories'), 'href' => '/creators', 'items' => collect($this->cms->categories(['limit' => 12]))->map(fn ($c) => ['slug' => $c['slug'], 'name' => $c['name'], 'icon' => $c['icon'] ?? null, 'image' => $c['image'] ?? null, 'count' => $c['count'] ?? 0])->all()],
                'nearby' => $city ? $this->creators('nearby', __('ui.home.r_nearby', ['city' => $city->label()]), '/creators', $area, $n) : null,
                'trending' => $this->creators('trending', __('ui.home.r_trending'), '/creators', $area + ['_order' => 'views'], $n),
                'top_rated' => $this->creators('top_rated', __('ui.home.r_top'), '/creators?sort=rating', $area + ['sort' => 'rating'], $n),
                'budget' => $this->creators('budget', __('ui.home.r_budget'), '/creators?sort=price_low', $area + ['sort' => 'price_low'], $n),
                'new' => $this->creators('new', __('ui.home.r_new'), '/creators?sort=newest', $area + ['sort' => 'newest'], $n),
                'events' => setting('features.brand_advanced_tools', false) ? $this->events('brand', '/app/events') : null,
                'learn' => $this->lessons('brand', '/app/learn'),
                default => null,
            };
            // Don't show the same few faces in every row: drop creators already shown, skip rows with too little new.
            if ($rail && ($rail['kind'] ?? '') === 'creators') {
                $fresh = array_values(array_filter($rail['items'], fn ($x) => ! isset($seen[$x['id']])));
                if (count($fresh) < ($seen === [] ? 1 : 2)) { // the first creator row may be short (small city), later rows need 2+ new faces
                    continue;
                }
                foreach ($fresh as $x) {
                    $seen[$x['id']] = true;
                }
                $rail['items'] = $fresh;
            }
            if ($rail && ! empty($rail['items'])) {
                $rails[] = ['key' => $key] + $rail;
            }
        }
        $toPay = Booking::where('user_id', $owner->id)->where('state', 'accepted')->where('is_barter', false)->count();
        $review = Booking::where('user_id', $owner->id)->where('state', 'delivered')->count();
        $active = Booking::where('user_id', $owner->id)->whereIn('state', ['requested', 'countered', 'paid', 'in_progress', 'revision_requested'])->count();

        return [
            'role' => 'brand', 'name' => $owner->business_name ?: $u->name, 'first' => explode(' ', trim($u->name))[0], 'city' => $city?->label(),
            'search' => true,
            'alerts' => array_values(array_filter([
                $city && ! app(\App\Domain\Geo\Geo::class)->isLive($city->id) ? ['tone' => 'pop', 'icon' => 'hourglass-half', 'text' => __('ui.home.a_city_soon', ['city' => $city->label()]), 'href' => '/creators?city='.$city->slug] : null,
                $toPay ? ['tone' => 'accent', 'icon' => 'indian-rupee-sign', 'text' => trans_choice('ui.home.a_pay', $toPay, ['n' => $toPay]), 'href' => '/app/bookings?tab=action'] : null,
                $review ? ['tone' => 'brand', 'icon' => 'circle-check', 'text' => trans_choice('ui.home.a_review', $review, ['n' => $review]), 'href' => '/app/bookings?tab=action'] : null,
            ])),
            'stats' => [
                ['label' => __('ui.home.s_active'), 'value' => (string) $active, 'href' => '/app/bookings', 'icon' => 'calendar-check'],
                feature('wallet') ? ['label' => __('ui.home.s_wallet'), 'value' => rupees((int) app(Wallets::class)->for($owner)->balance), 'href' => '/app/wallet', 'icon' => 'wallet'] : null,
            ],
            'actions' => array_values(array_filter([
                ['label' => __('ui.home.q_find'), 'icon' => 'magnifying-glass', 'href' => '/creators'],
                ['label' => __('ui.nav.bookings'), 'icon' => 'calendar-check', 'href' => '/app/bookings'],
                feature('chat') ? ['label' => __('ui.nav.chat'), 'icon' => 'comments', 'href' => '/app/chat'] : null,
                setting('features.brand_advanced_tools', false) && feature('budget_planner') ? ['label' => __('ui.nav.planner'), 'icon' => 'wand-magic-sparkles', 'href' => '/app/planner'] : null,
                ['label' => __('ui.home.q_saved'), 'icon' => 'heart', 'href' => '/app/shortlists'],
                feature('reports') ? ['label' => __('ui.nav.reports'), 'icon' => 'chart-simple', 'href' => '/app/reports'] : null,
            ])),
            'rails' => $rails,
        ];
    }

    public function creator(Influencer $c): array
    {
        $c->loadMissing(['city', 'categories']);
        $cat = $c->categories->first();
        $n = max(4, min(16, (int) setting('home.rail_size', 10)));
        $rails = [];
        foreach ($this->order('home.creator_rails', self::CREATOR_RAILS) as $key) {
            $rail = match ($key) {
                'standing' => $this->standing($c, $cat),
                'campaigns' => feature('open_campaigns') ? ['kind' => 'campaigns', 'title' => __('ui.home.r_campaigns'), 'href' => '/creator/campaigns', 'items' => Campaign::where('type', 'open')->where('status', 'live')
                    ->where(fn ($w) => $w->whereNull('city_id')->orWhere('city_id', $c->city_id))->with(['user:id,business_name,name', 'city:id,name,name_hi'])->latest()->limit(8)->get()
                    ->map(fn ($x) => ['id' => $x->public_id, 'title' => $x->title, 'brand' => $x->user?->business_name ?: $x->user?->name, 'city' => $x->city?->label(), 'budget' => $x->budget_max ? rupees($x->budget_max) : null, 'href' => '/creator/campaigns/'.$x->public_id])->all()] : null,
                'category_top' => $cat ? $this->creators('category_top', __('ui.home.r_category', ['cat' => $cat->label()]), '/category/'.$cat->slug, ['category' => $cat->slug, 'sort' => 'rating'], $n, $c->id) : null,
                'trending' => $this->creators('trending', __('ui.home.r_trending_k'), '/leaderboard', ['_order' => 'views'], $n, $c->id),
                'city_rising' => $c->city ? $this->creators('city_rising', __('ui.home.r_city', ['city' => $c->city->label()]), '/city/'.$c->city->slug, ['city' => $c->city->slug, 'sort' => 'newest'], $n, $c->id) : null,
                'events' => $this->events('creator', '/creator/events'),
                'learn' => $this->lessons('creator', '/creator/learn'),
                default => null,
            };
            if ($rail && ! empty($rail['items'])) {
                $rails[] = ['key' => $key] + $rail;
            }
        }
        $requests = Booking::where('influencer_id', $c->id)->where('state', 'requested')->count();
        $todo = Booking::where('influencer_id', $c->id)->whereIn('state', ['paid', 'in_progress', 'revision_requested'])->count();
        $wallet = app(Wallets::class)->for($c);
        $level = feature('creator_levels') ? app(Levels::class)->progress($c) : null;
        $tips = array_values(array_filter([
            ! $c->face_photo_path ? ['text' => __('ui.home.t_photo'), 'href' => '/creator/profile'] : null,
            ! $c->rateCards()->where('is_active', true)->exists() ? ['text' => __('ui.home.t_rates'), 'href' => '/creator/rates'] : null,
            ! $c->is_verified ? ['text' => __('ui.home.t_verify'), 'href' => '/creator/verification'] : null,
            (int) $c->profile_strength < 80 ? ['text' => __('ui.home.t_strength', ['n' => (int) $c->profile_strength]), 'href' => '/creator/profile'] : null,
        ]));

        return [
            'role' => 'creator', 'name' => $c->name, 'first' => explode(' ', trim($c->name))[0], 'city' => $c->city?->label(),
            'search' => false,
            'level' => $level && $level['current'] ? ['name' => $level['current']['name'], 'next' => $level['next']['name'] ?? null, 'need' => $level['need_bookings']] : null,
            'alerts' => array_values(array_filter([
                $requests ? ['tone' => 'accent', 'icon' => 'bell', 'text' => trans_choice('ui.home.a_requests', $requests, ['n' => $requests]), 'href' => '/creator/bookings'] : null,
                $todo ? ['tone' => 'brand', 'icon' => 'clapperboard', 'text' => trans_choice('ui.home.a_todo', $todo, ['n' => $todo]), 'href' => '/creator/bookings'] : null,
                $c->status !== 'active' ? ['tone' => 'pop', 'icon' => 'circle-info', 'text' => __('ui.home.a_status'), 'href' => '/creator'] : null,
            ])),
            'stats' => [
                ['label' => __('ui.home.s_views'), 'value' => compact_number((int) $c->profile_views), 'href' => '/creator/profile', 'icon' => 'eye'],
                ['label' => __('ui.home.s_available'), 'value' => rupees((int) $wallet->balance), 'href' => '/creator/earnings', 'icon' => 'wallet'],
                ['label' => __('ui.home.s_rating'), 'value' => $c->reviews_count ? number_format((float) $c->rating, 1) : '—', 'href' => '/@'.$c->username, 'icon' => 'star'],
            ],
            'actions' => array_values(array_filter([
                ['label' => __('ui.nav.bookings'), 'icon' => 'calendar-check', 'href' => '/creator/bookings'],
                ['label' => __('ui.nav.earnings'), 'icon' => 'wallet', 'href' => '/creator/earnings'],
                ['label' => __('ui.home.q_rates'), 'icon' => 'tags', 'href' => '/creator/rates'],
                ['label' => __('ui.home.q_profile'), 'icon' => 'id-badge', 'href' => '/@'.$c->username],
                feature('link_in_bio') ? ['label' => __('ui.nav.links'), 'icon' => 'link', 'href' => '/creator/links'] : null,
                feature('calendar') ? ['label' => __('ui.nav.calendar'), 'icon' => 'calendar-days', 'href' => '/creator/calendar'] : null,
                feature('squads') ? ['label' => __('ui.nav.squads'), 'icon' => 'people-group', 'href' => '/creator/squads'] : null,
            ])),
            'tips' => array_slice($tips, 0, 3),
            'rails' => $rails,
        ];
    }

    /** Where this creator stands among others in the same category (and city when there are enough). */
    private function standing(Influencer $c, $cat): ?array
    {
        if (! $cat || $c->status !== 'active') {
            return null;
        }
        $data = Cache::remember("home.standing.{$c->id}", 900, function () use ($c, $cat) {
            $base = fn () => Influencer::public()->whereHas('categories', fn ($q) => $q->where('categories.id', $cat->id));
            $inCity = $c->city_id ? $base()->where('city_id', $c->city_id)->count() : 0;
            $scope = $inCity >= 3 ? $base()->where('city_id', $c->city_id) : $base();
            $total = (clone $scope)->count();
            $rank = (clone $scope)->where(fn ($q) => $q->where('trust_score', '>', $c->trust_score)->orWhere(fn ($w) => $w->where('trust_score', $c->trust_score)->where('rating', '>', $c->rating)))->count() + 1;
            $avg = (int) (clone $scope)->where('starting_rate', '>', 0)->avg('starting_rate');

            return ['rank' => $rank, 'total' => $total, 'in_city' => $inCity >= 3, 'avg_rate' => $avg];
        });
        if ($data['total'] < 2) {
            return null;
        }

        return ['kind' => 'standing', 'title' => __('ui.home.r_standing'), 'href' => feature('leaderboard') ? '/leaderboard' : null, 'items' => [[
            'rank' => $data['rank'], 'total' => $data['total'], 'category' => $cat->label(), 'place' => $data['in_city'] ? $c->city?->label() : __('ui.home.india'),
            'your_rate' => $c->starting_rate ? rupees(app(\App\Domain\Pricing\Pricing::class)->display($c)) : null,
            'avg_rate' => $data['avg_rate'] ? rupees(app(\App\Domain\Pricing\Pricing::class)->display($c, $data['avg_rate'])) : null,
            'hint' => $data['rank'] === 1 ? __('ui.home.st_first') : __('ui.home.st_climb'),
        ]]];
    }

    /** "Picked for you": creators from the niches/cities this brand actually browses and books. */
    private function forYou(User $u, User $owner, ?\App\Models\Location $city, int $n, array $area = []): ?array
    {
        $int = app(\App\Domain\Growth\Interests::class);
        $cats = $int->top($u, 'cat', 2) ?: array_filter([$owner->category_id]);
        if (! $cats) {
            return null;
        }
        $booked = Booking::where('user_id', $owner->id)->whereIn('state', ['paid', 'in_progress', 'delivered', 'completed'])->pluck('influencer_id')->all();
        $items = [];
        foreach (\App\Models\Category::whereIn('id', $cats)->pluck('slug') as $slug) {
            foreach ([['category' => $slug] + $area] as $f) {
                $items = array_merge($items, $this->creators('for_you', '', '', $f + ['sort' => 'rating'], $n)['items']);
                if (count($items) >= $n) {
                    break 2;
                }
            }
        }
        $bookedIds = $booked ? Influencer::whereIn('id', $booked)->pluck('public_id')->all() : [];
        $items = array_values(array_filter(collect($items)->unique('id')->all(), fn ($x) => ! in_array($x['id'], $bookedIds, true)));

        return ['kind' => 'creators', 'title' => __('ui.home.r_for_you'), 'subtitle' => __('ui.home.r_for_you_sub'), 'href' => '/creators?category='.(\App\Models\Category::whereKey($cats[0])->value('slug')), 'items' => array_slice($items, 0, $n)];
    }

    private function creators(string $key, string $title, string $href, array $filter, int $limit, ?int $except = null): array
    {
        $items = Cache::remember('home.rail.'.app()->getLocale().'.'.md5(json_encode([$key, $filter, $limit])), 600, function () use ($filter, $limit) {
            $q = $this->search->query(array_diff_key($filter, ['_order' => 1]));
            if (($filter['_order'] ?? '') === 'views') {
                $q->reorder()->orderByDesc('profile_views')->orderBy('influencers.id');
            }

            return $this->search->cards($q->limit($limit + 1)->get());
        });
        $me = $except ? Influencer::whereKey($except)->value('public_id') : null;

        return ['kind' => 'creators', 'title' => $title, 'href' => $href, 'items' => array_slice(array_values(array_filter($items, fn ($x) => $x['id'] !== $me)), 0, $limit)];
    }

    private function events(string $aud, string $href): ?array
    {
        if (! feature('events')) {
            return null;
        }

        return ['kind' => 'events', 'title' => __('ui.home.r_events'), 'href' => $href, 'items' => Event::where('is_published', true)->where('starts_at', '>', now())->whereIn('audience', ['all', $aud])->with('city:id,name,name_hi')->orderBy('starts_at')->limit(6)->get()
            ->map(fn ($e) => ['slug' => $e->slug, 'title' => $e->title, 'when' => $e->starts_at->translatedFormat('D, j M'), 'city' => $e->city?->label(), 'price' => (int) $e->price, 'href' => $href])->all()];
    }

    private function lessons(string $aud, string $href): ?array
    {
        if (! feature('learning')) {
            return null;
        }

        return ['kind' => 'lessons', 'title' => __('ui.home.r_learn'), 'href' => $href, 'items' => Lesson::where('is_published', true)->whereIn('audience', ['all', $aud])->orderBy('sort')->limit(6)->get()
            ->map(fn ($l) => ['slug' => $l->slug, 'title' => $l->t('title'), 'summary' => $l->t('summary'), 'minutes' => (int) $l->minutes, 'href' => $href])->all()];
    }

    private function order(string $setting, array $all): array
    {
        $v = setting($setting, $all);
        $v = is_array($v) ? $v : preg_split('/[\s,]+/', (string) $v, -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_intersect(array_map('strval', $v), $all));
    }
}
