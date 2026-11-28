<?php

namespace App\Http\Controllers\Creator;

use App\Domain\Ai\AiService;
use App\Domain\Pricing\Pricing;
use App\Domain\Settings\Entitlements;
use App\Http\Controllers\Controller;
use App\Models\RateCard;
use App\Models\RateCardExtra;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Rate cards per deliverable + extras (rush, usage rights, travel). Shows what brands will see vs. what the creator earns. */
class RateController extends Controller
{
    public function index(Request $r, Pricing $pricing)
    {
        $c = $r->user('influencer');

        return Inertia::render('App/Creator/Rates', [
            'cards' => RateCard::where('influencer_id', $c->id)->orderBy('rate')->get()->map(fn ($x) => [...$x->only('id', 'deliverable', 'title', 'delivery_days', 'revisions', 'usage_rights_days', 'billing', 'posts_per_month', 'description', 'is_active'),
                'rate' => $x->rate / 100, 'brand_sees' => $pricing->display($c, $x->rate), 'you_get' => $pricing->breakdown($x->rate, $c)->influencerNetPayout]),
            'extras' => RateCardExtra::where('influencer_id', $c->id)->get()->map(fn ($x) => [...$x->only('id', 'kind', 'label', 'percent', 'is_active'), 'amount' => $x->amount / 100]),
            'deliverables' => (array) setting('commerce.deliverable_types', ['reel', 'story', 'post', 'carousel', 'youtube_video', 'youtube_short', 'visit', 'event', 'ugc']),
            'commission' => $pricing->rule($c)->commissionPercent, 'limit' => app(Entitlements::class)->limit($c, 'rate_cards', 10),
            'minRate' => (int) setting('commerce.min_rate', 50000) / 100,
            'barter' => feature('barter', $c) ? ['accepts' => (bool) $c->accepts_barter] : null, 'retainers' => feature('retainers', $c),
        ]);
    }

    public function store(Request $r)
    {
        $c = $r->user('influencer');
        $d = $r->validate(['id' => 'nullable|integer', 'deliverable' => 'required|string|max:30', 'title' => 'nullable|string|max:80', 'rate' => 'required|numeric|min:'.((int) setting('commerce.min_rate', 50000) / 100).'|max:10000000',
            'delivery_days' => 'required|integer|min:1|max:90', 'revisions' => 'required|integer|min:0|max:5', 'usage_rights_days' => 'required|integer|min:0|max:3650', 'description' => 'nullable|string|max:600', 'is_active' => 'boolean', 'billing' => 'nullable|in:once,monthly', 'posts_per_month' => 'nullable|integer|min:1|max:60']);
        if (empty($d['id']) && ! RateCard::where('influencer_id', $c->id)->where('deliverable', $d['deliverable'])->exists()
            && ! app(Entitlements::class)->within($c, 'rate_cards', RateCard::where('influencer_id', $c->id)->count())) {
            return $this->fail(__('ui.plan.limit_reached'));
        }
        RateCard::updateOrCreate(['influencer_id' => $c->id, 'deliverable' => $d['deliverable']], ['title' => isset($d['title']) ? strip_tags($d['title']) : null, 'rate' => (int) round($d['rate'] * 100),
            'delivery_days' => $d['delivery_days'], 'revisions' => $d['revisions'], 'usage_rights_days' => $d['usage_rights_days'], 'description' => isset($d['description']) ? strip_tags($d['description']) : null, 'is_active' => $d['is_active'] ?? true,
            'billing' => feature('retainers', $c) ? ($d['billing'] ?? 'once') : 'once', 'posts_per_month' => ($d['billing'] ?? 'once') === 'monthly' ? (int) ($d['posts_per_month'] ?? 4) : 0]);
        $this->syncStarting($c);
        if ($c->face_photo_path && ! $c->interest_alert_at) {
            dispatch(fn () => app(\App\Domain\Growth\InterestAlerts::class)->creatorLive($c->fresh()))->afterResponse();
        }

        return $this->ok(__('ui.rates.saved'));
    }

    private function syncStarting($c): void
    {
        $c->forceFill(['starting_rate' => (int) RateCard::where('influencer_id', $c->id)->where('is_active', true)->min('rate')])->save();
        $c->forceFill(['profile_strength' => $c->computeProfileStrength()])->save();
    }

    public function destroy(Request $r, RateCard $rate)
    {
        $this->own($rate->influencer_id === $r->user('influencer')->id);
        $rate->delete();
        $this->syncStarting($r->user('influencer'));

        return $this->ok(__('ui.common.deleted'));
    }

    public function extra(Request $r)
    {
        $c = $r->user('influencer');
        $d = $r->validate(['kind' => 'required|in:rush,usage,travel,raw_files,exclusivity,other', 'label' => 'required|string|max:80', 'amount' => 'nullable|numeric|min:0', 'percent' => 'nullable|numeric|min:0|max:200']);
        RateCardExtra::create(['influencer_id' => $c->id, 'kind' => $d['kind'], 'label' => strip_tags($d['label']), 'amount' => (int) round(((float) ($d['amount'] ?? 0)) * 100), 'percent' => (float) ($d['percent'] ?? 0), 'is_active' => true]);

        return $this->ok(__('ui.common.saved'));
    }

    public function removeExtra(Request $r, RateCardExtra $extra)
    {
        $this->own($extra->influencer_id === $r->user('influencer')->id);
        $extra->delete();

        return $this->ok(__('ui.common.deleted'));
    }

    public function suggest(Request $r, string $deliverable, AiService $ai)
    {
        // Kuyoto's own fair-price model (followers, engagement, city tier, category, real paid bookings nearby). Works without any AI key.
        $c = $r->user('influencer');
        $fair = app(\App\Domain\Pricing\FairPrice::class)->range($c, $deliverable);

        return response()->json([...$fair, 'note' => $fair['basis'] === 'market' ? __('ui.rates.basis_market') : __('ui.rates.basis_model')]);
    }
}
