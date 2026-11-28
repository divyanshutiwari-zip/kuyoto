<?php

namespace App\Http\Controllers\Web;

use App\Domain\Pricing\Pricing;
use App\Domain\Seo\Seo;
use App\Http\Controllers\Controller;
use App\Models\MediaKit;
use Inertia\Inertia;

/** Shareable creator media kit (/kit/slug) — built in the management tool; contact still via Kuyoto. */
class MediaKitController extends Controller
{
    public function show(string $slug, Pricing $pricing, Seo $seo)
    {
        $kit = MediaKit::where('slug', $slug)->where('is_public', true)->firstOrFail();
        $c = $kit->influencer()->with(['city', 'categories', 'socialAccounts', 'rateCards' => fn ($q) => $q->where('is_active', true), 'portfolios' => fn ($q) => $q->where('status', 'visible')->orderByDesc('is_showcased')->limit(9), 'audience'])->firstOrFail();
        abort_unless($c->isActive(), 404);
        MediaKit::whereKey($kit->id)->toBase()->increment('views');
        $seo->set(['title' => $c->name.' — media kit', 'noindex' => true]);

        return Inertia::render('Public/MediaKit', ['kit' => ['headline' => $kit->headline, 'accent' => $kit->accent, 'sections' => $kit->sections ?? ['stats', 'audience', 'work', 'rates']],
            'creator' => [...$c->toCard($pricing->display($c)), 'bio' => $c->bio, 'engagement' => (float) $c->avg_engagement],
            'socials' => $c->socialAccounts->map(fn ($s) => ['platform' => $s->platform, 'followers' => compact_number((int) $s->followers_count), 'er' => $s->engagement_rate]),
            'audience' => $c->audience ? ['cities' => $c->audience->top_cities, 'age' => $c->audience->age_split, 'gender' => $c->audience->gender_split] : null,
            'rates' => $c->rateCards->map(fn ($x) => ['deliverable' => $x->deliverable, 'title' => $x->title, 'price' => $pricing->display($c, $x->rate)]),
            'work' => $c->portfolios->map(fn ($p) => ['url' => $p->url, 'thumb' => $p->thumbnailUrl(), 'metric' => $p->metric, 'brand' => $p->brand_name]),
            'bookUrl' => url('/@'.$c->username)]);
    }
}
