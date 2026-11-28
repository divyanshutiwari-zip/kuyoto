<?php

namespace App\Http\Controllers\Brand;

use App\Domain\Search\CreatorSearch;
use App\Domain\Settings\Entitlements;
use App\Http\Controllers\Controller;
use App\Models\Influencer;
use App\Models\Shortlist;
use App\Models\ShortlistItem;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ShortlistController extends Controller
{
    public function index(Request $r, CreatorSearch $search)
    {
        $u = $r->user('web');
        $lists = Shortlist::where('user_id', $u->id)->with(['items.influencer' => fn ($q) => $q->with(['city:id,name,name_hi,slug', 'categories:id,name,name_hi,slug'])])->get();

        return Inertia::render('App/Brand/Shortlists', ['lists' => $lists->map(fn ($l) => ['id' => $l->id, 'name' => $l->name,
            'items' => $search->cards($l->items->pluck('influencer')->filter(fn ($i) => $i && $i->isActive())->values()),
            'notes' => $l->items->mapWithKeys(fn ($it) => [$it->influencer?->public_id => $it->note])->filter()])]);
    }

    public function store(Request $r)
    {
        $u = $r->user('web');
        $d = $r->validate(['name' => 'required|string|max:60']);
        if (! app(Entitlements::class)->within($u, 'shortlists', Shortlist::where('user_id', $u->id)->count())) {
            return $this->fail(__('ui.plan.limit_reached'));
        }
        $l = Shortlist::create(['user_id' => $u->id, 'name' => strip_tags($d['name'])]);

        return $this->ok(__('ui.shortlist.created'), ['id' => $l->id]);
    }

    /** Heart button: add/remove a creator (default list auto-created). */
    public function toggle(Request $r)
    {
        $u = $r->user('web');
        $d = $r->validate(['creator' => 'required|string|max:30', 'list' => 'nullable|integer', 'note' => 'nullable|string|max:200']);
        $c = Influencer::where('public_id', $d['creator'])->firstOrFail();
        $list = ! empty($d['list']) ? Shortlist::where('user_id', $u->id)->findOrFail($d['list']) : Shortlist::firstOrCreate(['user_id' => $u->id, 'name' => __('ui.shortlist.default')]);
        $item = ShortlistItem::where('shortlist_id', $list->id)->where('influencer_id', $c->id)->first();
        if ($item && ! $r->has('note')) {
            $item->delete();
            $on = false;
        } else {
            ShortlistItem::updateOrCreate(['shortlist_id' => $list->id, 'influencer_id' => $c->id], ['note' => isset($d['note']) ? strip_tags($d['note']) : $item?->note]);
            app(\App\Domain\Growth\Interests::class)->record($u, 'shortlist', \App\Domain\Growth\Interests::ofCreator($c));
            $on = true;
        }

        return $r->wantsJson() ? response()->json(['on' => $on]) : $this->ok($on ? __('ui.shortlist.added') : __('ui.shortlist.removed'));
    }

    public function destroy(Request $r, Shortlist $shortlist)
    {
        $this->own($shortlist->user_id === $r->user('web')->id);
        $shortlist->items()->delete();
        $shortlist->delete();

        return $this->ok(__('ui.common.deleted'));
    }
}
