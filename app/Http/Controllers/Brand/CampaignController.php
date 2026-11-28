<?php

namespace App\Http\Controllers\Brand;

use App\Domain\Booking\BookingService;
use App\Domain\Notify\Notifier;
use App\Domain\Settings\Entitlements;
use App\Domain\Verification\VerificationRules;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\CampaignApplication;
use App\Models\Category;
use App\Models\Influencer;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Campaigns: a brief that can be private (invite creators) or open (creators apply). Accepting an application creates a booking. */
class CampaignController extends Controller
{
    private function mine(Request $r, Campaign $c): void
    {
        $this->own($c->user_id === $r->user('web')->id);
    }

    public function index(Request $r)
    {
        return Inertia::render('App/Brand/Campaigns', ['items' => Campaign::where('user_id', $r->user('web')->id)->with('city:id,name')->latest()->get()
            ->map(fn ($c) => ['id' => $c->public_id, 'title' => $c->title, 'type' => $c->type, 'status' => $c->status, 'applications' => $c->applications_count, 'budget' => [$c->budget_min, $c->budget_max],
                'city' => $c->city?->name, 'dates' => [$c->start_date?->toDateString(), $c->end_date?->toDateString()]]), 'openEnabled' => feature('open_campaigns')]);
    }

    private function form(Request $r, ?Campaign $c)
    {
        return Inertia::render('App/Brand/CampaignForm', ['campaign' => $c ? [...$c->only('title', 'type', 'description', 'deliverables', 'dos', 'donts', 'hashtags', 'references', 'city_id', 'category_id', 'status'),
            'id' => $c->public_id, 'budget_min' => $c->budget_min / 100, 'budget_max' => $c->budget_max / 100, 'start_date' => $c->start_date?->toDateString(), 'end_date' => $c->end_date?->toDateString(), 'city' => $c->city?->name] : null,
            'categories' => Category::where('is_active', true)->whereNull('parent_id')->orderBy('sort')->get(['id', 'name', 'name_hi'])->map(fn ($x) => ['id' => $x->id, 'name' => $x->label()]),
            'deliverableTypes' => (array) setting('commerce.deliverable_types', ['reel', 'story', 'post', 'carousel', 'youtube_video', 'youtube_short', 'visit', 'event', 'ugc']), 'openEnabled' => feature('open_campaigns')]);
    }

    public function create(Request $r)
    {
        return $this->form($r, null);
    }

    public function edit(Request $r, Campaign $campaign)
    {
        $this->mine($r, $campaign);

        return $this->form($r, $campaign->load('city'));
    }

    private function validated(Request $r): array
    {
        $d = $r->validate(['title' => 'required|string|max:120', 'type' => 'required|in:brief,open', 'description' => 'required|string|max:5000', 'budget_min' => 'nullable|numeric|min:0', 'budget_max' => 'nullable|numeric|gte:budget_min',
            'deliverables' => 'nullable|array|max:10', 'deliverables.*.type' => 'required|string|max:30', 'deliverables.*.qty' => 'required|integer|min:1|max:50',
            'start_date' => 'nullable|date', 'end_date' => 'nullable|date|after_or_equal:start_date', 'dos' => 'nullable|string|max:2000', 'donts' => 'nullable|string|max:2000', 'hashtags' => 'nullable|string|max:300',
            'references' => 'nullable|array|max:5', 'references.*' => 'url|max:255', 'city_id' => 'nullable|exists:locations,id', 'category_id' => 'nullable|exists:categories,id']);
        $d['budget_min'] = (int) round(((float) ($d['budget_min'] ?? 0)) * 100);
        $d['budget_max'] = (int) round(((float) ($d['budget_max'] ?? 0)) * 100);

        return array_map(fn ($v) => is_string($v) ? strip_tags($v) : $v, $d);
    }

    public function store(Request $r)
    {
        $u = $r->user('web');
        $d = $this->validated($r);
        $c = Campaign::create($d + ['user_id' => $u->id, 'status' => 'draft']);

        return redirect()->route('brand.campaigns.show', $c)->with('success', __('ui.campaign.created'));
    }

    public function show(Request $r, Campaign $campaign)
    {
        $this->mine($r, $campaign);
        $campaign->load(['applications.influencer' => fn ($q) => $q->with(['city:id,name,name_hi', 'categories:id,name,name_hi,slug']), 'city', 'category', 'bookings:id,public_id,campaign_id,title,state,influencer_id']);
        $pricing = app(\App\Domain\Pricing\Pricing::class);

        return Inertia::render('App/Brand/CampaignShow', ['campaign' => [...$campaign->only('title', 'type', 'status', 'description', 'deliverables', 'dos', 'donts', 'hashtags', 'references'),
            'id' => $campaign->public_id, 'budget' => [$campaign->budget_min, $campaign->budget_max], 'city' => $campaign->city?->name, 'category' => $campaign->category?->name,
            'dates' => [$campaign->start_date?->toDateString(), $campaign->end_date?->toDateString()]],
            'applications' => $campaign->applications->sortByDesc('created_at')->values()->map(fn ($a) => ['id' => $a->id, 'status' => $a->status, 'source' => $a->source, 'pitch' => $a->pitch, 'quote' => $a->quote ? $pricing->display($a->influencer, $a->quote) : null,
                'creator' => $a->influencer ? $a->influencer->toCard($pricing->display($a->influencer)) : null, 'at' => $a->created_at?->diffForHumans()]),
            'bookings' => $campaign->bookings->map(fn ($b) => ['id' => $b->public_id, 'title' => $b->title, 'state' => $b->state])]);
    }

    public function update(Request $r, Campaign $campaign)
    {
        $this->mine($r, $campaign);
        $campaign->update($this->validated($r));

        return $this->ok(__('ui.common.saved'));
    }

    public function status(Request $r, Campaign $campaign)
    {
        $this->mine($r, $campaign);
        $u = $r->user('web');
        $to = $r->validate(['status' => 'required|in:live,paused,closed,draft'])['status'];
        if ($to === 'live' && $campaign->type === 'open') {
            abort_unless(feature('open_campaigns'), 404);
            if ($m = app(VerificationRules::class)->missing($u, 'campaign.publish')) {
                return redirect()->route('brand.verification')->with('error', __('ui.verify.needed', ['items' => implode(', ', $m)]));
            }
            $live = Campaign::where('user_id', $u->id)->where('type', 'open')->where('status', 'live')->whereKeyNot($campaign->id)->count();
            if (! app(Entitlements::class)->within($u, 'campaigns.active', $live)) {
                return $this->fail(__('ui.plan.limit_reached'));
            }
        }
        $was = $campaign->status;
        $campaign->update(['status' => $to]);
        if ($to === 'live' && $was !== 'live' && $campaign->type === 'open') {
            dispatch(fn () => app(\App\Domain\Growth\InterestAlerts::class)->campaignLive($campaign->fresh()))->afterResponse();
        }

        return $this->ok(__('ui.campaign.status_'.$to));
    }

    public function invite(Request $r, Campaign $campaign)
    {
        $this->mine($r, $campaign);
        $d = $r->validate(['creators' => 'required|array|min:1|max:50', 'creators.*' => 'string|max:30']);
        $n = 0;
        foreach (Influencer::public()->whereIn('public_id', $d['creators'])->get() as $c) {
            $app = CampaignApplication::firstOrCreate(['campaign_id' => $campaign->id, 'influencer_id' => $c->id], ['source' => 'invited', 'status' => 'invited']);
            if ($app->wasRecentlyCreated) {
                $n++;
                app(Notifier::class)->send($c, 'campaign.invited', ['brand' => $r->user('web')->business_name, 'title' => $campaign->title, 'campaign' => $campaign->title, 'url' => route('creator.campaigns.show', $campaign)]);
            }
        }
        $campaign->update(['applications_count' => $campaign->applications()->count()]);
        if ($campaign->status === 'draft') {
            $campaign->update(['status' => 'live']);
        }

        return $this->ok(__('ui.campaign.invited', ['n' => $n]));
    }

    /** Shortlist / reject / hire an applicant (hire = booking request at their quote). */
    public function application(Request $r, Campaign $campaign, CampaignApplication $application, BookingService $bookings)
    {
        $this->mine($r, $campaign);
        $this->own($application->campaign_id === $campaign->id);
        $to = $r->validate(['action' => 'required|in:shortlist,reject,hire'])['action'];
        if ($to === 'hire') {
            $b = $bookings->request($r->user('web'), $application->influencer, ['campaign_id' => $campaign->id, 'title' => $campaign->title, 'brief' => $campaign->description,
                'deliverables' => $campaign->deliverables, 'rate' => $application->quote ?: $application->influencer->starting_rate, 'due_date' => $campaign->end_date?->toDateString()]);
            $application->update(['status' => 'hired']);

            return redirect()->route('brand.bookings.show', $b)->with('success', __('ui.campaign.hired'));
        }
        $application->update(['status' => $to === 'shortlist' ? 'shortlisted' : 'rejected']);

        return $this->ok(__('ui.common.saved'));
    }
}
