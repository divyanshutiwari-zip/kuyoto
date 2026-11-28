<?php

namespace App\Http\Controllers\Web;

use App\Domain\Geo\Geo;
use App\Domain\Notify\Notifier;
use App\Domain\Search\CreatorSearch;
use App\Http\Controllers\Controller;
use App\Models\CityVote;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** "Use my location", nearby creators, and "Vote for your city" for places Kuyoto isn't live in yet. */
class GeoController extends Controller
{
    public function __construct(private readonly Geo $geo) {}

    private function who(Request $r): ?object
    {
        return $r->user('web') ?? $r->user('influencer');
    }

    /** Browser sends GPS position → nearest city, is it live, live cities around, creators near. */
    public function locate(Request $r, CreatorSearch $search)
    {
        $d = $r->validate(['lat' => 'required_without:city_id|nullable|numeric|between:-90,90', 'lng' => 'required_without:city_id|nullable|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0', 'city_id' => 'nullable|integer']);
        if (! empty($d['city_id'])) { // "Pick your city" (no GPS / http site / permission blocked)
            $c = $this->geo->city((int) $d['city_id']);
            abort_unless($c, 422);
            [$d['lat'], $d['lng']] = [$c['lat'], $c['lng']];
        }
        $lat = (float) $d['lat'];
        $lng = (float) $d['lng'];
        if (! Geo::inIndia($lat, $lng)) {
            return response()->json(['outside' => true, 'message' => __('ui.geo.outside_india')]);
        }
        $near = $this->geo->nearest($lat, $lng);
        $this->geo->remember($lat, $lng, $near['id'] ?? null, $this->who($r));
        $live = $this->geo->around($lat, $lng, 6, true, (float) setting('geo.nearby_km', 150));
        $area = $this->geo->areaIds(! empty($d['city_id']) ? (int) $d['city_id'] : (($near['km'] ?? 999) <= (float) setting('geo.area_km', 40) ? $near['id'] : null), $lat, $lng);
        $creators = $area ? $search->cards($search->query(['sort' => 'near', 'lat' => $lat, 'lng' => $lng, 'city_ids' => $area])->limit(12)->get(), [$lat, $lng]) : [];

        return response()->json([
            'city' => $near ? ['id' => $near['id'], 'name' => $near['name'], 'slug' => $near['slug'], 'state' => $near['state'], 'live' => $near['live'] || ! $this->geo->restricted(), 'km' => $near['km'], 'votes' => $near['votes']] : null,
            'live_nearby' => array_map(fn ($c) => ['name' => $c['name'], 'slug' => $c['slug'], 'km' => $c['km'], 'creators' => $c['creators']], $live),
            'creators' => $creators,
            'area' => $area,
        ]);
    }

    /** Cities for the "where are we live" map/list + coming-soon leaderboard. */
    public function cities()
    {
        $all = $this->geo->cities();

        return response()->json([
            'live' => array_values(array_map(fn ($c) => ['name' => $c['name'], 'slug' => $c['slug'], 'state' => $c['state'], 'creators' => $c['creators']], array_filter($all, fn ($c) => $c['live']))),
            'soon' => array_slice(array_values(collect($all)->where('live', false)->sortByDesc('votes')->map(fn ($c) => ['id' => $c['id'], 'name' => $c['name'], 'slug' => $c['slug'], 'state' => $c['state'], 'votes' => $c['votes']])->all()), 0, 50),
        ])->header('Cache-Control', 'public, max-age=300');
    }

    /** One vote per city per device/account. Optional contact so we can tell them at launch. */
    public function vote(Request $r, Notifier $notify)
    {
        $d = $r->validate(['location_id' => 'nullable|integer|exists:locations,id', 'city_name' => 'nullable|required_without:location_id|string|max:120',
            'state_name' => 'nullable|string|max:80', 'role' => 'nullable|in:brand,creator', 'contact' => 'nullable|string|max:190']);
        if (! empty($d['contact']) && ! filter_var($d['contact'], FILTER_VALIDATE_EMAIL) && ! preg_match('/^[6-9]\d{9}$/', preg_replace('/\D/', '', $d['contact']))) {
            throw ValidationException::withMessages(['contact' => __('ui.geo.contact_bad')]);
        }
        $who = $this->who($r);
        $hash = hash('sha256', ($who ? $who->getMorphClass().$who->getKey() : '').'|'.$r->cookie('kuyoto_did', '').'|'.$r->ip());
        $locId = $d['location_id'] ?? null;
        if (! $locId && ! empty($d['city_name'])) {
            $locId = Location::whereIn('type', ['city', 'town', 'district'])->where('name', trim($d['city_name']))->value('id');
        }
        if ($locId && in_array($locId, $this->geo->liveIds(), true)) {
            return response()->json(['live' => true]);
        }
        $exists = CityVote::where('voter_hash', $hash)->where(fn ($q) => $locId ? $q->where('location_id', $locId) : $q->where('city_name', $d['city_name']))->exists();
        if (! $exists) {
            DB::transaction(function () use ($d, $locId, $hash, $who, $r) {
                [$lat, $lng] = ($g = $this->geo->current($r)) ? [$g[0], $g[1]] : [null, null];
                CityVote::create(['location_id' => $locId, 'city_name' => $locId ? null : strip_tags(trim($d['city_name'])), 'state_name' => isset($d['state_name']) ? strip_tags($d['state_name']) : null,
                    'lat' => $lat, 'lng' => $lng, 'role' => $d['role'] ?? ($r->user('influencer') ? 'creator' : 'brand'), 'voter_hash' => $hash,
                    'voter_type' => $who?->getMorphClass(), 'voter_id' => $who?->getKey(), 'contact' => isset($d['contact']) ? strip_tags($d['contact']) : null]);
                if ($locId) {
                    Location::whereKey($locId)->increment('votes_count');
                }
            });
            $this->geo->flush();
        }
        $votes = $locId ? (int) Location::whereKey($locId)->value('votes_count') : CityVote::where('city_name', $d['city_name'] ?? '')->count();

        return response()->json(['ok' => true, 'already' => $exists, 'votes' => $votes, 'message' => __('ui.geo.voted')]);
    }

    /** Owner turned a city live → tell everyone who voted for it (once). Called from Superadmin. */
    public static function announce(Location $city): int
    {
        $n = 0;
        CityVote::where('location_id', $city->id)->whereNull('notified_at')->with('voter')->chunkById(200, function ($votes) use ($city, &$n) {
            foreach ($votes as $v) {
                if ($v->voter) {
                    app(Notifier::class)->send($v->voter, 'city.live', ['city' => $city->name, 'url' => url('/creators?city='.$city->slug)]);
                } elseif ($v->contact && filter_var($v->contact, FILTER_VALIDATE_EMAIL)) {
                    rescue(fn () => \Illuminate\Support\Facades\Mail::raw(__('ui.geo.live_mail', ['city' => $city->name, 'url' => url('/creators?city='.$city->slug)]), fn ($m) => $m->to($v->contact)->subject(__('ui.geo.live_subject', ['city' => $city->name]))), null, false);
                }
                $v->forceFill(['notified_at' => now()])->save();
                $n++;
            }
        });

        return $n;
    }
}
