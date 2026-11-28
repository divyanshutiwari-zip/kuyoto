<?php

namespace App\Http\Controllers\Creator;

use App\Domain\Media\LinkPreview;
use App\Domain\Media\MediaService;
use App\Domain\Moderation\Moderation;
use App\Domain\Settings\Entitlements;
use App\Domain\Verification\VerificationRules;
use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Portfolio = links to reels/posts/videos (D8: video upload only when the flag is on). */
class PortfolioController extends Controller
{
    public function index(Request $r)
    {
        $c = $r->user('influencer');
        $ent = app(Entitlements::class);

        return Inertia::render('App/Creator/Portfolio', ['items' => Portfolio::where('influencer_id', $c->id)->orderBy('sort')->get()->map(fn ($p) => [...$p->only('id', 'type', 'platform', 'url', 'caption', 'metric', 'brand_name', 'is_showcased', 'status'),
            'thumb' => $p->thumbnailUrl() ?? app(LinkPreview::class)->thumbnail($p->url)]),
            'limit' => $ent->limit($c, 'portfolio.items', 12), 'video' => feature('video_upload', $c) && app(VerificationRules::class)->passes($c, 'media.video_upload')]);
    }

    public function store(Request $r, MediaService $media, LinkPreview $preview)
    {
        $c = $r->user('influencer');
        $count = Portfolio::where('influencer_id', $c->id)->count();
        if (! app(Entitlements::class)->within($c, 'portfolio.items', $count)) {
            return $this->fail(__('ui.plan.limit_reached'));
        }
        $d = $r->validate(['url' => 'nullable|required_without:video|url|max:255', 'type' => 'required|in:reel,post,video,short,story,carousel,photo', 'caption' => 'nullable|string|max:200',
            'metric' => 'nullable|string|max:40', 'brand_name' => 'nullable|string|max:80', 'thumbnail' => 'nullable|image|max:4096', 'video' => 'nullable|file|mimetypes:video/mp4,video/quicktime|max:51200']);
        foreach (['caption', 'brand_name', 'metric'] as $f) {
            if (! empty($d[$f]) && app(Moderation::class)->findings($d[$f])) {
                app(Moderation::class)->review($c, $d[$f], 'portfolio');
                throw ValidationException::withMessages([$f => __('ui.moderation.contact_found')]);
            }
        }
        $video = null;
        if ($r->file('video')) {
            abort_unless(feature('video_upload', $c) && app(VerificationRules::class)->passes($c, 'media.video_upload'), 403);
            $video = $r->file('video')->store('portfolio-video/'.$c->id, config('kuyoto.media_disk'));
        }
        Portfolio::create(['influencer_id' => $c->id, 'type' => $d['type'], 'url' => $d['url'] ?? '', 'platform' => isset($d['url']) ? $preview->platform($d['url']) : null,
            'thumbnail_path' => $r->file('thumbnail') ? $media->image($r->file('thumbnail'), 'portfolio', 900, $c, false, false) : null, 'video_path' => $video,
            'caption' => isset($d['caption']) ? strip_tags($d['caption']) : null, 'metric' => $d['metric'] ?? null, 'brand_name' => $d['brand_name'] ?? null, 'sort' => $count, 'status' => 'visible']);
        $c->forceFill(['profile_strength' => $c->computeProfileStrength()])->save();

        return $this->ok(__('ui.portfolio.added'));
    }

    public function update(Request $r, Portfolio $portfolio)
    {
        $c = $r->user('influencer');
        $this->own($portfolio->influencer_id === $c->id);
        $d = $r->validate(['caption' => 'nullable|string|max:200', 'metric' => 'nullable|string|max:40', 'brand_name' => 'nullable|string|max:80', 'is_showcased' => 'boolean']);
        foreach (['caption', 'brand_name', 'metric'] as $f) {
            if (! empty($d[$f]) && app(Moderation::class)->review($c, $d[$f], 'portfolio')) {
                throw ValidationException::withMessages([$f => __('ui.moderation.contact_found')]);
            }
        }
        $portfolio->update($d);

        return $this->ok(__('ui.common.saved'));
    }

    public function destroy(Request $r, Portfolio $portfolio)
    {
        $this->own($portfolio->influencer_id === $r->user('influencer')->id);
        $portfolio->delete();

        return $this->ok(__('ui.common.deleted'));
    }

    public function reorder(Request $r)
    {
        $c = $r->user('influencer');
        foreach (array_values((array) $r->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids']) as $i => $id) {
            Portfolio::where('influencer_id', $c->id)->whereKey($id)->update(['sort' => $i]);
        }

        return back();
    }
}
