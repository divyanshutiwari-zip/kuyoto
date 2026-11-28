<?php

namespace App\Http\Controllers\Web;

use App\Domain\Pricing\Pricing;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Creator\GrowthController;
use App\Models\AvailabilityBlock;
use App\Models\Booking;
use App\Models\CreatorLink;
use App\Models\Influencer;
use App\Models\Location;
use App\Models\Squad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

/** Public add-on pages: link-in-bio, calendar feed, squads, leaderboard. */
class CommunityController extends Controller
{
    public function bio(Request $r, string $username, Pricing $pricing)
    {
        $c = Influencer::public()->with(['city', 'categories'])->where('username', $username)->firstOrFail();
        app(\App\Domain\Seo\Seo::class)->set(['title' => $c->name.' (@'.$c->username.')', 'description' => mb_substr((string) $c->bio, 0, 150)]);

        return Inertia::render('Standalone/Bio', [
            'creator' => $c->toCard($pricing->display($c)) + ['bio' => $c->bio, 'level' => feature('creator_levels') ? app(\App\Domain\Growth\Levels::class)->tier($c->level) : null],
            'links' => CreatorLink::where('influencer_id', $c->id)->where('is_active', true)->orderBy('sort')->get()->map(fn ($l) => ['id' => $l->id, 'label' => $l->label, 'icon' => $l->icon, 'go' => route('bio.go', [$c->username, $l->id])]),
            'book' => route('creators.show', $c->username),
        ]);
    }

    public function go(string $username, int $link)
    {
        $l = CreatorLink::where('is_active', true)->whereHas('influencer', fn ($q) => $q->where('username', $username))->findOrFail($link);
        $l->increment('clicks');

        return redirect()->away($l->url);
    }

    /** Private calendar feed (.ics) — subscribe from Google / Apple Calendar. */
    public function ics(string $username, string $token)
    {
        $c = Influencer::where('username', $username)->firstOrFail();
        abort_unless(hash_equals(GrowthController::feedToken($c), $token) && feature('calendar', $c), 404);
        $esc = fn (?string $s) => addcslashes(str_replace(["\r", "\n"], ' ', (string) $s), ',;\\');
        $out = ["BEGIN:VCALENDAR", 'VERSION:2.0', 'PRODID:-//Kuyoto//Bookings//EN', 'CALSCALE:GREGORIAN', 'X-WR-CALNAME:'.$esc(setting('site.name', 'Kuyoto').' bookings')];
        foreach (Booking::with('user:id,name,business_name')->where('influencer_id', $c->id)->whereNotNull('due_date')->whereNotIn('state', ['cancelled', 'rejected', 'expired', 'refunded'])->where('due_date', '>=', now()->subMonths(3))->limit(500)->get() as $b) {
            array_push($out, 'BEGIN:VEVENT', 'UID:booking-'.$b->public_id.'@kuyoto', 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'), 'DTSTART;VALUE=DATE:'.$b->due_date->format('Ymd'), 'DTEND;VALUE=DATE:'.$b->due_date->copy()->addDay()->format('Ymd'),
                'SUMMARY:'.$esc($b->title.' — '.($b->user?->business_name ?: $b->user?->name)), 'DESCRIPTION:'.$esc('Status: '.$b->state), 'URL:'.route('creator.bookings.show', $b), 'END:VEVENT');
        }
        foreach (AvailabilityBlock::where('influencer_id', $c->id)->where('ends_on', '>=', now()->subMonth())->get() as $x) {
            array_push($out, 'BEGIN:VEVENT', 'UID:block-'.$x->id.'@kuyoto', 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'), 'DTSTART;VALUE=DATE:'.$x->starts_on->format('Ymd'), 'DTEND;VALUE=DATE:'.$x->ends_on->copy()->addDay()->format('Ymd'),
                'SUMMARY:'.$esc('Busy'.($x->reason ? ': '.$x->reason : '')), 'TRANSP:OPAQUE', 'END:VEVENT');
        }
        $out[] = 'END:VCALENDAR';

        return response(implode("\r\n", $out)."\r\n", 200, ['Content-Type' => 'text/calendar; charset=utf-8', 'Cache-Control' => 'private, max-age=600']);
    }

    public function squad(Request $r, Squad $squad, Pricing $pricing)
    {
        abort_unless($squad->is_active, 404);
        $members = $squad->members()->where('status', 'accepted')->with(['influencer' => fn ($q) => $q->with(['city', 'categories'])])->get()->filter(fn ($m) => $m->influencer?->isActive());
        app(\App\Domain\Seo\Seo::class)->set(['title' => $squad->name, 'description' => mb_substr((string) $squad->description, 0, 150)]);

        return Inertia::render('Public/Squad', [
            'squad' => ['slug' => $squad->slug, 'name' => $squad->name, 'description' => $squad->description, 'price' => $this->squadPrice($squad, $members, $pricing), 'owner' => $squad->owner?->username],
            'members' => $members->map(fn ($m) => $m->influencer->toCard())->values(),
            'viewer' => ['brand' => (bool) $r->user('web')],
        ]);
    }

    /** What the brand pays for the whole squad (each member's share goes through normal pricing). */
    private function squadPrice(Squad $squad, $members, Pricing $pricing): int
    {
        return (int) $members->sum(fn ($m) => $pricing->display($m->influencer, (int) round($squad->price * $m->share_percent / 100)));
    }

    public function leaderboard(Request $r)
    {
        $days = in_array((int) $r->query('days'), [7, 30, 90], true) ? (int) $r->query('days') : 30;
        $city = $r->query('city') ? Location::where('slug', $r->query('city'))->first() : null;
        $rows = Cache::remember("leaderboard.$days.".($city?->id ?? 0), 900, function () use ($days, $city) {
            $q = Booking::query()->join('influencers', 'influencers.id', '=', 'bookings.influencer_id')->where('bookings.state', 'completed')->where('bookings.completed_at', '>=', now()->subDays($days))
                ->where('influencers.status', 'active')->when($city, fn ($x) => $x->where('influencers.city_id', $city->id))
                ->selectRaw('bookings.influencer_id, COUNT(*) as done')->groupBy('bookings.influencer_id')->orderByDesc('done')->limit((int) setting('addons.leaderboard_size', 20))->get();
            $creators = Influencer::public()->with(['city', 'categories'])->whereIn('id', $q->pluck('influencer_id'))->get()->keyBy('id');

            return $q->filter(fn ($x) => $creators->has($x->influencer_id))->values()->map(fn ($x, $i) => ['rank' => $i + 1, 'done' => (int) $x->done] + $creators[$x->influencer_id]->toCard())->all();
        });
        app(\App\Domain\Seo\Seo::class)->set(['title' => __('ui.leaderboard.title'), 'description' => __('ui.leaderboard.desc')]);

        return Inertia::render('Public/Leaderboard', ['rows' => $rows, 'days' => $days, 'city' => $city ? ['slug' => $city->slug, 'name' => $city->label()] : null,
            'cities' => Location::where('is_featured', true)->orderBy('name')->get()->map(fn ($l) => ['slug' => $l->slug, 'name' => $l->label()])]);
    }

    // ---------- Tracked sales links ----------
    public function trackGo(Request $r, string $code)
    {
        $l = \App\Models\TrackedLink::where('code', $code)->where('is_active', true)->firstOrFail();
        abort_unless(feature('tracked_links'), 404);
        $key = 'trk:'.$l->id.':'.sha1((string) $r->ip());
        if (Cache::add($key, 1, 3600)) {
            $l->increment('clicks');
        }
        $sep = str_contains($l->target_url, '?') ? '&' : '?';

        return redirect()->away($l->target_url.$sep.'ref='.$l->code.'&utm_source=kuyoto&utm_medium=creator&utm_campaign='.$l->code);
    }

    /** The brand's shop calls this when an order with ?ref=CODE is placed:  /t/{code}/sale?key=SECRET&amount=499&order=1001 */
    public function trackSale(Request $r, string $code)
    {
        $l = \App\Models\TrackedLink::where('code', $code)->first();
        if (! $l || ! $l->is_active || ! hash_equals($l->secret, (string) $r->input('key')) || ! feature('tracked_links')) {
            return response()->json(['ok' => false, 'message' => 'Invalid link or key.'], 403);
        }
        $d = $r->validate(['amount' => 'required|numeric|min:1|max:10000000', 'order' => 'required|string|max:80']);
        $amount = (int) round($d['amount'] * 100);
        $c = \App\Models\LinkConversion::firstOrCreate(['tracked_link_id' => $l->id, 'order_ref' => $d['order']], ['amount' => $amount, 'commission' => (int) floor($amount * (float) $l->commission_percent / 100), 'status' => 'due']);

        return response()->json(['ok' => true, 'new' => $c->wasRecentlyCreated, 'commission' => $c->commission / 100]);
    }
}
