<?php

namespace App\Http\Controllers\Api;

use App\Domain\Pricing\Pricing;
use App\Domain\Search\CreatorSearch;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Influencer;
use App\Models\Location;
use Illuminate\Http\Request;

/** Partner read API. Same privacy rules as the public site: no contact details, no handles. */
class V1Controller extends Controller
{
    private function can(Request $r, string $ability): void
    {
        abort_unless(feature('api_access'), 404);
        abort_unless(in_array($ability, (array) $r->attributes->get('api_key')?->abilities, true), 403, 'Missing ability: '.$ability);
    }

    public function creators(Request $r, CreatorSearch $search)
    {
        $this->can($r, 'creators.read');
        $page = $search->query($r->only(['q', 'city', 'category', 'followers', 'price_min', 'price_max', 'verified', 'sort']))->simplePaginate(min(50, (int) $r->query('per_page', 20)));

        return response()->json(['data' => $search->cards($page->items()), 'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null]);
    }

    public function creator(Request $r, string $username, Pricing $pricing)
    {
        $this->can($r, 'creators.read');
        $c = Influencer::public()->where('username', $username)->with(['city', 'categories', 'rateCards' => fn ($q) => $q->where('is_active', true)])->firstOrFail();

        return response()->json(['data' => [...$c->toCard($pricing->display($c)), 'bio' => $c->bio, 'url' => url('/@'.$c->username),
            'rates' => $c->rateCards->map(fn ($x) => ['deliverable' => $x->deliverable, 'price' => $pricing->display($c, $x->rate)])]]);
    }

    public function categories(Request $r)
    {
        $this->can($r, 'categories.read');

        return response()->json(['data' => Category::where('is_active', true)->orderBy('sort')->get(['slug', 'name', 'name_hi', 'parent_id', 'creators_count'])]);
    }

    public function locations(Request $r)
    {
        $this->can($r, 'locations.read');

        return response()->json(['data' => Location::where('is_approved', true)->when($r->query('type'), fn ($q, $t) => $q->where('type', $t))->orderByDesc('creators_count')->limit(500)->get(['slug', 'name', 'name_hi', 'type', 'pincode', 'creators_count'])]);
    }
}
