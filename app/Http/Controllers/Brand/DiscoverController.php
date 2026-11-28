<?php

namespace App\Http\Controllers\Brand;

use App\Domain\Ai\AiService;
use App\Domain\Pricing\Pricing;
use App\Domain\Search\CreatorSearch;
use App\Domain\Settings\Entitlements;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\DirectoryController;
use App\Models\Category;
use App\Models\Influencer;
use App\Models\SavedSearch;
use App\Models\Shortlist;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** In-app discovery for brands: filters, saved searches with alerts, AI match, side-by-side compare. */
class DiscoverController extends Controller
{
    public function index(Request $r, CreatorSearch $search)
    {
        $u = $r->user('web');
        $f = array_filter($r->only(DirectoryController::FILTERS), fn ($v) => $v !== null && $v !== '');
        if (! $r->hasAny(['city', 'q']) && $u->city_id) {
            $f['city_ids'] = app(\App\Domain\Geo\Geo::class)->areaIds($u->city_id) ?: [0];
        }
        $page = $search->query($f)->simplePaginate((int) setting('discovery.per_page', 24))->withQueryString();

        return Inertia::render('App/Brand/Discover', [
            'items' => $search->cards($page->items()), 'next' => $page->hasMorePages() ? $page->currentPage() + 1 : null, 'filters' => array_diff_key($f, ['city_ids' => 1]), 'areaCity' => isset($f['city_ids']) ? $u->city?->label() : null,
            'options' => ['categories' => Category::where('is_active', true)->whereNull('parent_id')->orderBy('sort')->get(['name', 'name_hi', 'slug', 'icon'])->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->label(), 'icon' => $c->icon]),
                'followers' => collect(follower_ranges())->map(fn ($x) => ['value' => $x[0].'-'.($x[1] ?: ''), 'label' => $x[2]])->values(),
                'languages' => (array) setting('discovery.languages', ['Hindi', 'English', 'Bhojpuri', 'Marathi', 'Bengali', 'Tamil', 'Telugu', 'Gujarati', 'Punjabi']), 'sorts' => CreatorSearch::SORTS,
                'platforms' => ['instagram' => 'Instagram', 'youtube' => 'YouTube', 'facebook' => 'Facebook', 'moj' => 'Moj', 'josh' => 'Josh', 'sharechat' => 'ShareChat']],
            'saved' => SavedSearch::where('user_id', $u->id)->latest()->get(['id', 'name', 'query', 'alert']),
            'shortlists' => Shortlist::where('user_id', $u->id)->withCount('items')->get(['id', 'name']),
            'shortlisted' => \App\Models\ShortlistItem::whereHas('shortlist', fn ($q) => $q->where('user_id', $u->id))->with('influencer:id,public_id')->get()->pluck('influencer.public_id')->filter()->values(),
            'ai' => feature('ai_match', $u),
            'compareMax' => max(2, app(Entitlements::class)->limit($u, 'compare.max', 3)),
        ]);
    }

    public function compare(Request $r, Pricing $pricing)
    {
        $u = $r->user('web');
        $max = max(2, app(Entitlements::class)->limit($u, 'compare.max', 3));
        $ids = array_slice(array_filter(explode(',', (string) $r->query('ids'))), 0, $max);
        $list = Influencer::public()->whereIn('public_id', $ids)->with(['city', 'categories', 'socialAccounts', 'rateCards' => fn ($q) => $q->where('is_active', true), 'audience'])->get()
            ->sortBy(fn ($i) => array_search($i->public_id, $ids, true))->values();

        return Inertia::render('App/Brand/Compare', ['max' => $max, 'creators' => $list->map(fn (Influencer $i) => [...$i->toCard($pricing->display($i)),
            'engagement' => (float) $i->avg_engagement, 'response' => $i->response_minutes, 'completion' => (float) $i->completion_rate, 'trust' => $i->trust_score, 'languages' => $i->languages,
            'platforms' => $i->socialAccounts->map(fn ($s) => ['platform' => $s->platform, 'followers' => compact_number((int) $s->followers_count), 'verified' => (bool) $s->verified_at]),
            'rates' => $i->rateCards->mapWithKeys(fn ($c) => [$c->deliverable => $pricing->display($i, $c->rate)]),
            'audience_top_city' => $i->audience?->top_cities[0]['city'] ?? null])]);
    }

    public function aiMatch(Request $r, AiService $ai, CreatorSearch $search)
    {
        $d = $r->validate(['brief' => 'required|string|min:10|max:600', 'city' => 'nullable|string|max:80', 'budget' => 'nullable|integer|min:0|max:10000000']);
        $res = $ai->match($r->user('web'), $d['brief'], $d['city'] ?? $r->user('web')->city?->slug, $d['budget'] ?? null);

        return response()->json(['items' => isset($res['items']) ? $res['items'] : $res]);
    }

    public function saveSearch(Request $r)
    {
        $u = $r->user('web');
        $d = $r->validate(['name' => 'required|string|max:60', 'query' => 'required|array', 'alert' => 'boolean']);
        $count = SavedSearch::where('user_id', $u->id)->count();
        if (! app(Entitlements::class)->within($u, 'saved_searches', $count)) {
            return $this->fail(__('ui.plan.limit_reached'));
        }
        SavedSearch::create(['user_id' => $u->id, 'name' => strip_tags($d['name']), 'query' => array_intersect_key($d['query'], array_flip(DirectoryController::FILTERS)), 'alert' => (bool) ($d['alert'] ?? false)]);

        return $this->ok(__('ui.discover.saved'));
    }

    public function deleteSearch(Request $r, SavedSearch $saved)
    {
        $this->own($saved->user_id === $r->user('web')->id);
        $saved->delete();

        return $this->ok(__('ui.common.deleted'));
    }
}
