<?php

namespace App\Http\Controllers\Creator;

use App\Domain\Moderation\Moderation;
use App\Domain\Notify\Notifier;
use App\Domain\Settings\Entitlements;
use App\Domain\Verification\VerificationRules;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\CampaignApplication;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CampaignController extends Controller
{
    public function index(Request $r)
    {
        $c = $r->user('influencer');
        $mine = CampaignApplication::where('influencer_id', $c->id)->pluck('status', 'campaign_id');
        $open = feature('open_campaigns') ? Campaign::where('type', 'open')->where('status', 'live')->with(['user:id,business_name,logo_path', 'city:id,name', 'category:id,name'])
            ->when($r->query('nearby', '1') === '1', fn ($q) => $q->where(fn ($w) => $w->whereNull('city_id')->orWhere('city_id', $c->city_id)))
            ->latest()->paginate(20)->withQueryString() : null;

        return Inertia::render('App/Creator/Campaigns', [
            'open' => $open?->through(fn ($x) => $this->card($x, $mine[$x->id] ?? null)),
            'invites' => Campaign::whereIn('id', CampaignApplication::where('influencer_id', $c->id)->whereIn('status', ['invited', 'applied', 'shortlisted'])->pluck('campaign_id'))->with(['user:id,business_name,logo_path', 'city:id,name', 'category:id,name'])->get()
                ->map(fn ($x) => $this->card($x, $mine[$x->id] ?? null)),
            'enabled' => feature('open_campaigns'), 'nearby' => $r->query('nearby', '1') === '1',
        ]);
    }

    private function card(Campaign $x, ?string $status): array
    {
        return ['id' => $x->public_id, 'title' => $x->title, 'brand' => $x->user?->business_name, 'logo' => $x->user?->logoUrl(), 'city' => $x->city?->name, 'category' => $x->category?->name,
            'budget' => [$x->budget_min, $x->budget_max], 'deliverables' => $x->deliverables ?? [], 'dates' => [$x->start_date?->toDateString(), $x->end_date?->toDateString()], 'applications' => $x->applications_count, 'my' => $status, 'at' => $x->created_at?->diffForHumans()];
    }

    public function show(Request $r, Campaign $campaign)
    {
        $c = $r->user('influencer');
        $app = CampaignApplication::where('campaign_id', $campaign->id)->where('influencer_id', $c->id)->first();
        $this->own(($campaign->type === 'open' && in_array($campaign->status, ['live', 'paused', 'closed'], true)) || $app);
        $campaign->load(['user:id,business_name,logo_path,brand_type', 'city:id,name', 'category:id,name']);
        app(\App\Domain\Growth\Interests::class)->record($c, 'campaign_view', ['cat' => [$campaign->category_id], 'city' => [$campaign->city_id]]);

        return Inertia::render('App/Creator/CampaignShow', ['campaign' => $this->card($campaign, $app?->status) + $campaign->only('description', 'dos', 'donts', 'hashtags', 'references', 'status'),
            'application' => $app ? ['status' => $app->status, 'pitch' => $app->pitch, 'quote' => $app->quote] : null, 'needs' => app(VerificationRules::class)->missing($c, 'campaign.apply')]);
    }

    public function apply(Request $r, Campaign $campaign)
    {
        $c = $r->user('influencer');
        $app = CampaignApplication::where('campaign_id', $campaign->id)->where('influencer_id', $c->id)->first();
        $this->own(($campaign->type === 'open' && $campaign->status === 'live') || $app);
        if ($m = app(VerificationRules::class)->missing($c, 'campaign.apply')) {
            return redirect()->route('creator.verification')->with('error', __('ui.verify.needed', ['items' => implode(', ', $m)]));
        }
        $used = CampaignApplication::where('influencer_id', $c->id)->where('source', 'applied')->where('created_at', '>=', now()->startOfMonth())->count();
        if (! $app && ! app(Entitlements::class)->within($c, 'campaign.apply_per_month', $used)) {
            return $this->fail(__('ui.plan.limit_reached'));
        }
        $d = $r->validate(['pitch' => 'required|string|min:20|max:1500', 'quote' => 'required|numeric|min:'.((int) setting('commerce.min_rate', 50000) / 100)]);
        if (app(Moderation::class)->review($c, $d['pitch'], 'campaign')) {
            throw ValidationException::withMessages(['pitch' => __('ui.moderation.contact_found')]);
        }
        CampaignApplication::updateOrCreate(['campaign_id' => $campaign->id, 'influencer_id' => $c->id], ['pitch' => strip_tags($d['pitch']), 'quote' => (int) round($d['quote'] * 100), 'status' => 'applied', 'source' => $app?->source ?? 'applied']);
        $campaign->update(['applications_count' => $campaign->applications()->count()]);
        app(Notifier::class)->send($campaign->user, 'campaign.application', ['creator' => $c->name, 'title' => $campaign->title, 'campaign' => $campaign->title, 'url' => route('brand.campaigns.show', $campaign)]);

        return $this->ok(__('ui.campaign.applied'));
    }
}
