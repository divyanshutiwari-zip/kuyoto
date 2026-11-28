<?php

namespace App\Http\Controllers\Brand;

use App\Domain\Booking\BookingService;
use App\Domain\Notify\Notifier;
use App\Domain\Pricing\Pricing;
use App\Domain\Search\CreatorSearch;
use App\Domain\Settings\Entitlements;
use App\Http\Controllers\Controller;
use App\Models\AgencyClient;
use App\Models\Booking;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\Influencer;
use App\Models\Squad;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Brand add-ons: squad request, bulk booking, budget planner, results, team, agency clients. */
class ExtrasController extends Controller
{
    // ---------- Squad request ----------
    public function squadRequest(Request $r, Squad $squad, BookingService $bookings, Pricing $pricing)
    {
        abort_unless($squad->is_active, 404);
        $d = $r->validate(['brief' => 'required|string|min:10|max:5000', 'due_date' => 'nullable|date|after:today']);
        $members = $squad->members()->where('status', 'accepted')->with('influencer')->get();
        $made = 0;
        foreach ($members as $m) {
            try {
                $bookings->request($r->user('web'), $m->influencer, array_filter(['title' => $squad->name, 'brief' => strip_tags($d['brief']), 'due_date' => $d['due_date'] ?? null,
                    'rate' => max((int) setting('commerce.min_rate', 50000), (int) round($squad->price * $m->share_percent / 100)), 'squad_id' => $squad->id], fn ($v) => $v !== null));
                $made++;
            } catch (ValidationException $e) {
                if ($made === 0 && $m->is($members->last())) {
                    throw $e;
                }
            }
        }
        abort_if($made === 0, 422, __('ui.booking.creator_unavailable'));

        return redirect()->route('brand.bookings')->with('success', __('ui.squads.requested', ['n' => $made]));
    }

    // ---------- Brief helper ----------
    public function briefHelper(Request $r)
    {
        $d = $r->validate(['idea' => 'required|string|min:4|max:1000', 'deliverable' => 'nullable|string|max:30']);

        return response()->json(['ok' => true, 'text' => app(\App\Domain\Ai\AiService::class)->brief($r->user('web'), $d['idea'], $d['deliverable'] ?? null)]);
    }

    // ---------- Bulk booking ----------
    public function bulk(Request $r, BookingService $bookings)
    {
        $max = (int) setting('addons.bulk_max', 20);
        $d = $r->validate(['creators' => 'required|array|min:1|max:'.$max, 'creators.*' => 'string|max:30', 'deliverable' => 'nullable|string|max:30', 'brief' => 'required|string|min:10|max:5000',
            'due_date' => 'nullable|date|after:today', 'draft_required' => 'boolean']);
        $list = Influencer::whereIn('public_id', $d['creators'])->orWhereIn('username', $d['creators'])->with(['rateCards' => fn ($q) => $q->where('is_active', true)->orderBy('rate')])->get();
        $ok = [];
        $failed = [];
        foreach ($list as $c) {
            $card = $c->rateCards->firstWhere('deliverable', $d['deliverable'] ?? '') ?? $c->rateCards->first();
            try {
                $bookings->request($r->user('web'), $c, array_filter(['rate_card_id' => $card?->id, 'brief' => strip_tags($d['brief']), 'due_date' => $d['due_date'] ?? null, 'draft_required' => $d['draft_required'] ?? false], fn ($v) => $v !== null && $v !== false));
                $ok[] = $c->name;
            } catch (ValidationException $e) {
                $failed[] = ['name' => $c->name, 'why' => collect($e->errors())->flatten()->first()];
            }
        }
        if (! $ok) {
            throw ValidationException::withMessages(['creators' => $failed[0]['why'] ?? __('ui.booking.creator_unavailable')]);
        }

        return redirect()->route('brand.bookings')->with('success', __('ui.bulk.sent', ['n' => count($ok)]).($failed ? ' '.__('ui.bulk.skipped', ['n' => count($failed)]) : ''))->with('data', ['sent' => $ok, 'failed' => $failed]);
    }

    // ---------- Budget planner ----------
    public function planner(Request $r, Pricing $pricing, CreatorSearch $search)
    {
        $d = $r->validate(['budget' => 'nullable|numeric|min:0|max:100000000', 'city' => 'nullable|string|max:80', 'category' => 'nullable|string|max:80', 'deliverable' => 'nullable|string|max:30']);
        $plan = null;
        if (! empty($d['budget'])) {
            $budget = (int) round($d['budget'] * 100);
            $city = ! empty($d['city']) ? $search->city($d['city']) : null;
            $q = Influencer::public()->with(['city', 'categories', 'rateCards' => fn ($x) => $x->where('is_active', true)->orderBy('rate')])
                ->when($city, fn ($x) => $x->where('city_id', $city->id))
                ->when(! empty($d['category']), fn ($x) => $x->whereHas('categories', fn ($c) => $c->where('slug', $d['category'])))
                ->where(fn ($x) => $x->whereNull('vacation_mode')->orWhere('vacation_mode', false))->orderByDesc('trust_score')->limit(150)->get();
            $cands = $q->map(function (Influencer $i) use ($pricing, $d) {
                $card = $i->rateCards->firstWhere('deliverable', $d['deliverable'] ?? '') ?? (empty($d['deliverable']) ? $i->rateCards->first() : null);
                if (! $card) {
                    return null;
                }
                $price = $pricing->display($i, (int) $card->rate);
                $reach = max(1, (int) $i->followers_count);
                // value = expected reach per rupee, nudged by rating and trust
                $score = ($reach / max(1, $price)) * (0.6 + ((float) $i->rating ?: 4.0) / 10) * (0.7 + (int) $i->trust_score / 333);

                return ['c' => $i, 'card' => $card, 'price' => $price, 'score' => $score, 'reach' => $reach];
            })->filter()->sortByDesc('score')->values();
            $picks = [];
            $left = $budget;
            foreach ($cands as $x) {
                if ($x['price'] <= $left && count($picks) < (int) setting('addons.bulk_max', 20)) {
                    $picks[] = $x;
                    $left -= $x['price'];
                }
            }
            $plan = ['budget' => $budget, 'spent' => $budget - $left, 'left' => $left, 'reach' => array_sum(array_column($picks, 'reach')), 'considered' => $cands->count(),
                'picks' => array_map(fn ($x) => $x['c']->toCard($x['price']) + ['deliverable' => $x['card']->deliverable, 'package' => $x['card']->title ?: __('ui.deliverable.'.$x['card']->deliverable), 'followers_count' => $x['reach']], $picks)];
        }

        return Inertia::render('App/Brand/Planner', ['filters' => $d, 'plan' => $plan,
            'categories' => Category::where('is_active', true)->whereNull('parent_id')->orderBy('sort')->get()->map(fn ($c) => ['value' => $c->slug, 'label' => $c->label()]),
            'deliverables' => collect((array) setting('commerce.deliverable_types', []))->map(fn ($x) => ['value' => $x, 'label' => __('ui.deliverable.'.$x)])->values()]);
    }

    // ---------- Results ----------
    public function reports(Request $r)
    {
        $u = $r->user('web');
        $campaign = $r->query('campaign') ? Campaign::where('user_id', $u->id)->where('public_id', $r->query('campaign'))->first() : null;
        $client = $r->query('client') ? AgencyClient::where('user_id', $u->id)->find((int) $r->query('client')) : null;
        $rows = Booking::with(['influencer:id,name,username,face_photo_path', 'metrics', 'financials'])->where('user_id', $u->id)
            ->whereIn('state', ['delivered', 'approved', 'payout_released', 'completed'])->when($campaign, fn ($q) => $q->where('campaign_id', $campaign->id))->when($client, fn ($q) => $q->where('client_id', $client->id))
            ->latest('delivered_at')->limit(200)->get();
        $sum = fn (string $k) => (int) $rows->sum(fn ($b) => (int) ($b->metrics?->{$k} ?? 0));
        $spend = (int) $rows->sum(fn ($b) => (int) ($b->financials?->brand_pays_total ?? 0));
        $views = $sum('views');
        $data = ['totals' => ['bookings' => $rows->count(), 'reported' => $rows->filter(fn ($b) => $b->metrics)->count(), 'spend' => $spend, 'views' => $views, 'reach' => $sum('reach'), 'likes' => $sum('likes'),
            'comments' => $sum('comments'), 'shares' => $sum('shares'), 'saves' => $sum('saves'), 'clicks' => $sum('clicks'), 'cpv' => $views > 0 ? round($spend / 100 / $views, 2) : null],
            'rows' => $rows->map(fn ($b) => ['id' => $b->public_id, 'title' => $b->title, 'creator' => ['name' => $b->influencer?->name, 'username' => $b->influencer?->username, 'avatar' => $b->influencer?->facePhotoUrl()],
                'spend' => (int) ($b->financials?->brand_pays_total ?? 0), 'date' => $b->delivered_at?->toFormattedDateString(), 'barter' => (bool) $b->is_barter,
                'metrics' => $b->metrics ? $b->metrics->only(['views', 'reach', 'likes', 'comments', 'shares', 'saves', 'clicks']) : null])];
        if ($r->query('format') === 'pdf') {
            return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.report', $data + ['brand' => $u, 'campaign' => $campaign, 'client' => $client, 'site' => setting('site.name', 'Kuyoto')])->download('kuyoto-results.pdf');
        }

        return Inertia::render('App/Brand/Reports', $data + ['campaign' => $campaign ? ['id' => $campaign->public_id, 'title' => $campaign->title] : null, 'client' => $client?->only('id', 'name'),
            'campaigns' => Campaign::where('user_id', $u->id)->latest()->limit(50)->get()->map(fn ($c) => ['value' => $c->public_id, 'label' => $c->title]),
            'clients' => feature('agency_mode', $u) ? AgencyClient::where('user_id', $u->id)->orderBy('name')->get()->map(fn ($c) => ['value' => $c->id, 'label' => $c->name]) : []]);
    }

    // ---------- Team ----------
    public function team(Request $r)
    {
        $u = $r->user('web');

        return Inertia::render('App/Brand/Team', ['members' => User::where('owner_id', $u->id)->orderBy('name')->get()->map(fn ($m) => ['id' => $m->public_id, 'name' => $m->name, 'email' => $m->email, 'role' => $m->team_role, 'last' => $m->last_active_at?->diffForHumans()]),
            'seats' => app(Entitlements::class)->limit($u, 'team.seats', 1), 'roles' => ['manager', 'accountant', 'viewer']]);
    }

    public function addMember(Request $r, Notifier $notify)
    {
        $u = $r->user('web');
        $seats = app(Entitlements::class)->limit($u, 'team.seats', 1);
        abort_if($seats !== -1 && User::where('owner_id', $u->id)->count() >= max(0, $seats - 1), 422, __('ui.plan.limit_reached'));
        $d = $r->validate(['name' => 'required|string|min:2|max:80', 'email' => 'required|email:rfc|max:190|unique:users,email', 'role' => 'required|in:manager,accountant,viewer']);
        $pw = Str::password(12, symbols: false);
        $m = User::create(['name' => strip_tags($d['name']), 'email' => strtolower($d['email']), 'password' => $pw, 'business_name' => $u->business_name, 'brand_type' => $u->brand_type, 'city_id' => $u->city_id,
            'status' => 'active', 'locale' => $u->locale, 'referral_code' => strtoupper(Str::random(8)), 'email_verified_at' => now()]);
        $m->forceFill(['owner_id' => $u->id, 'team_role' => $d['role']])->save();
        $notify->send($m, 'team.invited', ['name' => $m->name, 'business' => $u->business_name ?: $u->name, 'role' => $d['role'], 'email' => $m->email, 'password' => $pw, 'url' => route('login')]);

        return $this->ok(__('ui.team.added'), ['email' => $m->email, 'password' => $pw]);
    }

    public function updateMember(Request $r, User $member)
    {
        $this->own($member->owner_id === $r->user('web')->id);
        $member->forceFill(['team_role' => $r->validate(['role' => 'required|in:manager,accountant,viewer'])['role']])->save();

        return $this->ok(__('ui.common.saved'));
    }

    public function removeMember(Request $r, User $member)
    {
        $this->own($member->owner_id === $r->user('web')->id);
        \App\Models\ApiToken::where('tokenable_type', $member->getMorphClass())->where('tokenable_id', $member->id)->delete();
        $member->forceFill(['status' => 'banned', 'owner_id' => null, 'email' => 'removed+'.$member->id.'@'.Str::after($member->email, '@')])->save();

        return $this->ok(__('ui.common.deleted'));
    }

    // ---------- Agency clients ----------
    public function clients(Request $r)
    {
        $u = $r->user('web');
        $spend = Booking::where('user_id', $u->id)->whereNotNull('client_id')->whereNotNull('paid_at')->join('booking_financials', 'booking_financials.booking_id', '=', 'bookings.id')
            ->selectRaw('client_id, COUNT(*) n, SUM(brand_pays_total) total')->groupBy('client_id')->get()->keyBy('client_id');

        return Inertia::render('App/Brand/Clients', ['clients' => AgencyClient::where('user_id', $u->id)->orderBy('name')->get()->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'gstin' => $c->gstin, 'contact' => $c->contact, 'notes' => $c->notes,
            'bookings' => (int) ($spend[$c->id]->n ?? 0), 'spend' => (int) ($spend[$c->id]->total ?? 0)])]);
    }

    public function saveClient(Request $r)
    {
        $u = $r->user('web');
        $d = $r->validate(['id' => 'nullable|integer', 'name' => 'required|string|max:120', 'gstin' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'], 'contact' => 'nullable|string|max:120', 'notes' => 'nullable|string|max:2000']);
        $data = ['name' => strip_tags($d['name']), 'gstin' => $d['gstin'] ?? null, 'contact' => isset($d['contact']) ? strip_tags($d['contact']) : null, 'notes' => isset($d['notes']) ? strip_tags($d['notes']) : null];
        empty($d['id']) ? AgencyClient::create($data + ['user_id' => $u->id]) : AgencyClient::where('user_id', $u->id)->findOrFail($d['id'])->update($data);

        return $this->ok(__('ui.common.saved'));
    }

    public function removeClient(Request $r, int $client)
    {
        AgencyClient::where('user_id', $r->user('web')->id)->findOrFail($client)->delete();
        Booking::where('user_id', $r->user('web')->id)->where('client_id', $client)->update(['client_id' => null]);

        return $this->ok(__('ui.common.deleted'));
    }
}
