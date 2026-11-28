<?php

namespace App\Http\Controllers\Web;

use App\Domain\Analytics\Analytics;
use App\Domain\Media\LinkPreview;
use App\Domain\Pricing\Pricing;
use App\Domain\Search\CreatorSearch;
use App\Domain\Seo\Seo;
use App\Domain\Trust\Badges;
use App\Http\Controllers\Controller;
use App\Models\Influencer;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

/**
 * Public creator profile /@username. Contact details & social handles are NEVER shown —
 * platform + follower range only — until a paid booking unlocks them for that brand.
 */
class ProfileController extends Controller
{
    public function show(Request $r, string $username, Pricing $pricing, Seo $seo)
    {
        $c = Influencer::where('username', $username)->with(['city:id,name,name_hi,slug,parent_id', 'categories:id,name,name_hi,slug', 'socialAccounts', 'audience',
            'rateCards' => fn ($q) => $q->where('is_active', true)->orderBy('rate'), 'rateExtras' => fn ($q) => $q->where('is_active', true),
            'portfolios' => fn ($q) => $q->where('status', 'visible')->orderByDesc('is_showcased')->orderBy('sort')->limit(24),
            'availabilityBlocks' => fn ($q) => $q->where('ends_on', '>=', now()->toDateString())->orderBy('starts_on')])->firstOrFail();

        $me = $r->user('influencer');
        $isOwner = $me && $me->id === $c->id;
        abort_unless($c->isActive() || $isOwner, 404);
        $brand = $r->user('web');
        $unlocked = $brand && $brand->hasUnlocked($c->id);

        if (! $isOwner && ! $r->hasHeader('X-Inertia-Partial-Data')) {
            $key = 'pv.'.$c->id.'.'.sha1($r->ip().$r->userAgent());
            if (Cache::add($key, 1, 3600)) {
                \App\Support\Counters::add('influencers', 'profile_views', [$c->id]);
                app(Analytics::class)->track('profile.view', $brand, ['creator' => $c->id]);
            }
            if (! $me) {
                app(\App\Domain\Growth\Interests::class)->record($brand, 'view', \App\Domain\Growth\Interests::ofCreator($c), $r);
            }
        }

        $reviews = Review::where('reviewee_type', 'creator')->where('reviewee_id', $c->id)->where('status', 'visible')->latest()->limit(10)->get();
        $brandNames = \App\Models\User::whereIn('id', $reviews->where('reviewer_type', 'brand')->pluck('reviewer_id'))->get(['id', 'name', 'business_name'])->keyBy('id');
        $preview = app(LinkPreview::class);
        $hidden = $c->isHidden() || $c->status !== 'active';

        $seo->set(['title' => __('ui.seo.profile_title', ['name' => $c->name, 'city' => $c->city?->label() ?? 'India']), 'description' => mb_substr(strip_tags((string) $c->bio), 0, 155) ?: __('ui.seo.profile_desc', ['name' => $c->name]),
            'canonical' => url('/@'.$c->username), 'og_image' => $c->facePhotoUrl(), 'noindex' => $hidden]);
        $seo->schema(array_filter(['@context' => 'https://schema.org', '@type' => 'Person', 'name' => $c->name, 'image' => $c->facePhotoUrl(), 'url' => url('/@'.$c->username),
            'homeLocation' => $c->city ? ['@type' => 'Place', 'name' => $c->city->name] : null, 'jobTitle' => 'Content creator',
            'aggregateRating' => $c->reviews_count > 0 ? ['@type' => 'AggregateRating', 'ratingValue' => round((float) $c->rating, 1), 'reviewCount' => $c->reviews_count] : null]));

        $similar = app(CreatorSearch::class)->query(['city' => $c->city?->slug, 'category' => $c->categories->first()?->slug])->where('influencers.id', '!=', $c->id)->limit(8)->get();

        return Inertia::render('Public/Profile', [
            'creator' => [
                ...$c->toCard($pricing->display($c)),
                'bio' => $c->bio, 'cover' => media_url($c->cover_path), 'languages' => array_values(array_filter(array_map('trim', explode(',', (string) $c->languages)))),
                'gender' => $c->gender, 'age_band' => $c->age_band, 'travel_km' => $c->travel_radius_km, 'vacation' => (bool) $c->vacation_mode, 'vacation_until' => $c->vacation_until?->toDateString(),
                'response' => $c->response_minutes, 'completion' => (float) $c->completion_rate, 'engagement' => (float) $c->avg_engagement, 'trust' => $c->trust_score,
                'joined' => $c->created_at?->format('M Y'), 'hidden' => $hidden, 'status' => $c->status,
            ],
            'socials' => $c->socialAccounts->map(fn ($s) => ['platform' => $s->platform, 'followers' => compact_number((int) $s->followers_count), 'er' => $s->engagement_rate ? (float) $s->engagement_rate : null,
                'verified' => (bool) $s->verified_at, 'handle' => $unlocked || $isOwner ? $s->handle : null, 'url' => $unlocked || $isOwner ? $s->url : null])->values(),
            'audience' => $c->audience ? ['cities' => $c->audience->top_cities, 'age' => $c->audience->age_split, 'gender' => $c->audience->gender_split, 'verified' => (bool) $c->audience->verified_at] : null,
            'rates' => $c->rateCards->map(fn ($x) => ['id' => $x->id, 'deliverable' => $x->deliverable, 'title' => $x->title, 'price' => $pricing->display($c, $x->rate), 'days' => $x->delivery_days,
                'revisions' => $x->revisions, 'usage_days' => $x->usage_rights_days, 'description' => $x->description, 'monthly' => $x->billing === 'monthly' && feature('retainers'), 'posts' => (int) $x->posts_per_month])->values(),
            'extras' => $c->rateExtras->map(fn ($x) => ['id' => $x->id, 'kind' => $x->kind, 'label' => $x->label, 'price' => $x->amount ? $pricing->display($c, $x->amount) - $pricing->display($c, 0) : null, 'percent' => (float) $x->percent])->values(),
            'portfolio' => $c->portfolios->map(fn ($p) => ['id' => $p->id, 'type' => $p->type, 'platform' => $p->platform ?? $preview->platform($p->url), 'thumb' => $p->thumbnailUrl() ?? $preview->thumbnail($p->url),
                'embed' => $preview->embedUrl($p->url), 'url' => $p->url, 'caption' => $p->caption, 'metric' => $p->metric, 'brand' => $p->brand_name])->values(),
            'busy' => $c->availabilityBlocks->map(fn ($b) => ['from' => $b->starts_on->toDateString(), 'to' => $b->ends_on->toDateString()])->values(),
            'reviews' => $reviews->map(fn ($x) => ['rating' => $x->rating, 'comment' => $x->comment, 'reply' => $x->reply, 'by' => $x->reviewer_type === 'brand' ? ($brandNames[$x->reviewer_id]?->business_name ?: $brandNames[$x->reviewer_id]?->name ?? 'Brand') : 'Creator',
                'at' => $x->created_at?->format('M Y')])->values(),
            'similar' => app(CreatorSearch::class)->cards($similar),
            'badgeLabels' => collect(['verified', 'top_rated', 'fast_responder', 'new_rising'])->mapWithKeys(fn ($b) => [$b => __('ui.badges.'.$b)]),
            'viewer' => ['brand' => (bool) $brand, 'phone' => $brand?->phone, 'owner' => $isOwner, 'unlocked' => $unlocked, 'creator' => (bool) $me],
            'checkout' => ['show_fee_line' => (bool) setting('checkout.show_fee_line', true)],
            'extra' => $this->extra($r, $c, $brand),
            'addons' => ['barter' => feature('barter') && (bool) $c->accepts_barter, 'draft' => feature('draft_approval'), 'voice' => feature('voice_brief'), 'brief_helper' => feature('brief_helper'),
                'level' => feature('creator_levels') ? app(\App\Domain\Growth\Levels::class)->tier($c->level) : null, 'ambassador' => feature('ambassadors') && $c->is_ambassador,
                'quality' => $brand && feature('authenticity_score') ? app(\App\Domain\Ai\AiService::class)->authenticity($c) : null,
                'clients' => $brand && feature('agency_mode', $brand) ? \App\Models\AgencyClient::where('user_id', $brand->id)->orderBy('name')->get(['id', 'name']) : []],
        ]);
    }

    /** v1.6 profile helpers: distance from the viewer, fair-price signal, first-booking offer, plain-language summary, venue capture. */
    private function extra(Request $r, Influencer $c, $brand): array
    {
        $geo = app(\App\Domain\Geo\Geo::class);
        $here = $geo->current($r, $brand ?? $r->user('influencer'));
        $fair = app(\App\Domain\Pricing\FairPrice::class);
        $platforms = $c->socialAccounts->map(fn ($s) => ucfirst($s->platform))->unique()->values()->all();
        $cats = $c->categories->map(fn ($x) => $x->label())->take(2)->all();
        $summary = trim(implode(' ', array_filter([
            $cats ? __('ui.profile.sum_who', ['cats' => implode(' & ', $cats), 'city' => $c->city?->label() ?? 'India']) : null,
            $platforms ? __('ui.profile.sum_where', ['n' => compact_number((int) $c->followers_count), 'platforms' => implode(', ', $platforms)]) : null,
            $c->languages ? __('ui.profile.sum_lang', ['langs' => $c->languages]) : null,
        ])));

        return [
            'km' => $here ? $geo->kmTo($here[0], $here[1], $c->city_id) : null,
            'city_live' => $geo->isLive($c->city_id),
            'value' => $fair->badge($c),
            'offer' => ! $r->user('influencer') ? $fair->firstBookingOffer($brand) : null,
            'summary' => $summary,
            'venue' => ['ask' => (bool) setting('geo.capture_venue', true), 'required' => (bool) setting('geo.venue_required', false), 'onsite_types' => ['visit', 'event', 'reel', 'ugc', 'post', 'carousel']],
            'is_new' => $c->created_at?->gt(now()->subDays(45)) && (int) $c->reviews_count === 0,
        ];
    }
}
