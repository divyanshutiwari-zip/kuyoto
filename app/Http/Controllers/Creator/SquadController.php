<?php

namespace App\Http\Controllers\Creator;

use App\Domain\Notify\Notifier;
use App\Http\Controllers\Controller;
use App\Models\Influencer;
use App\Models\Squad;
use App\Models\SquadMember;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** Collab squads: a few creators sell one package together and split it by agreed shares. */
class SquadController extends Controller
{
    public function index(Request $r)
    {
        $c = $r->user('influencer');
        $map = fn (Squad $s) => ['id' => $s->id, 'slug' => $s->slug, 'name' => $s->name, 'description' => $s->description, 'price' => $s->price / 100, 'is_active' => $s->is_active, 'url' => route('squads.show', $s),
            'mine' => $s->influencer_id === $c->id,
            'members' => $s->members->map(fn ($m) => ['id' => $m->id, 'name' => $m->influencer?->name, 'username' => $m->influencer?->username, 'avatar' => $m->influencer?->facePhotoUrl(), 'share' => (float) $m->share_percent, 'status' => $m->status, 'me' => $m->influencer_id === $c->id])];

        return Inertia::render('App/Creator/Squads', [
            'squads' => Squad::with('members.influencer')->where('influencer_id', $c->id)->orWhereHas('members', fn ($q) => $q->where('influencer_id', $c->id))->latest()->get()->map($map),
            'max_members' => (int) setting('addons.squad_max_members', 5), 'min_price' => (int) setting('commerce.min_rate', 50000) / 100,
        ]);
    }

    public function store(Request $r)
    {
        $c = $r->user('influencer');
        $max = (int) setting('addons.squad_max_members', 5);
        $d = $r->validate(['name' => 'required|string|min:3|max:80', 'description' => 'nullable|string|max:1000', 'price' => 'required|numeric|min:'.((int) setting('commerce.min_rate', 50000) / 100).'|max:10000000',
            'my_share' => 'required|numeric|min:1|max:100', 'members' => 'required|array|min:1|max:'.($max - 1), 'members.*.username' => 'required|string|max:30', 'members.*.share' => 'required|numeric|min:1|max:99']);
        if (app(\App\Domain\Moderation\Moderation::class)->findings($d['name'].' '.($d['description'] ?? ''))) {
            return $this->fail(__('ui.moderation.contact_found'));
        }
        $total = (float) $d['my_share'] + collect($d['members'])->sum(fn ($m) => (float) $m['share']);
        abort_if(abs($total - 100) > 0.01, 422, __('ui.squads.shares_100'));
        $people = Influencer::whereIn('username', collect($d['members'])->pluck('username')->map(fn ($u) => ltrim(strtolower($u), '@')))->where('status', 'active')->get()->keyBy('username');
        abort_if($people->count() !== count($d['members']) || $people->has($c->username), 422, __('ui.squads.member_missing'));

        $s = Squad::create(['slug' => Str::slug($d['name']).'-'.Str::lower(Str::random(4)), 'influencer_id' => $c->id, 'name' => strip_tags($d['name']), 'description' => isset($d['description']) ? strip_tags($d['description']) : null,
            'price' => (int) round($d['price'] * 100), 'is_active' => true]);
        $s->members()->create(['influencer_id' => $c->id, 'share_percent' => $d['my_share'], 'status' => 'accepted']);
        foreach ($d['members'] as $m) {
            $p = $people[ltrim(strtolower($m['username']), '@')];
            $s->members()->create(['influencer_id' => $p->id, 'share_percent' => $m['share'], 'status' => 'invited']);
            app(Notifier::class)->send($p, 'squad.invited', ['squad' => $s->name, 'from' => $c->name, 'url' => route('creator.squads')]);
        }

        return $this->ok(__('ui.squads.created'));
    }

    public function respond(Request $r, SquadMember $member)
    {
        $this->own($member->influencer_id === $r->user('influencer')->id && $member->status === 'invited');
        $member->update(['status' => $r->validate(['accept' => 'required|boolean'])['accept'] ? 'accepted' : 'declined']);

        return $this->ok(__('ui.common.saved'));
    }

    public function toggle(Request $r, Squad $squad)
    {
        $this->own($squad->influencer_id === $r->user('influencer')->id);
        $squad->update(['is_active' => ! $squad->is_active]);

        return $this->ok(__('ui.common.saved'));
    }

    public function destroy(Request $r, Squad $squad)
    {
        $this->own($squad->influencer_id === $r->user('influencer')->id);
        $squad->delete();

        return $this->ok(__('ui.common.deleted'));
    }
}
