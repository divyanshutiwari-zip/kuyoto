<?php

namespace App\Http\Controllers\Web;

use App\Domain\Seo\Seo;
use App\Http\Controllers\Controller;
use App\Models\ShowcaseItem;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Public "Our work" — reels, client reviews, case studies and client brands (Superadmin → Our work). */
class WorkController extends Controller
{
    public function __construct(private readonly Seo $seo) {}

    public function index(Request $r)
    {
        abort_unless((bool) setting('work.enabled', true), 404);
        $type = in_array($r->query('type'), array_keys(ShowcaseItem::TYPES), true) ? $r->query('type') : null;
        $base = ShowcaseItem::live()->for('work')->with('influencer:id,name,username,face_photo_path');
        $items = (clone $base)->whereIn('type', $type ? [$type] : ['reel', 'case_study', 'review', 'photo'])->orderByDesc('is_featured')->orderBy('sort')->latest('id')->paginate(24)->withQueryString();
        $counts = ShowcaseItem::live()->for('work')->selectRaw('type, COUNT(*) c')->groupBy('type')->pluck('c', 'type');
        $this->seo->set(['title' => (string) setting('work.page_title', 'Our work — reels, results & reviews'), 'description' => (string) setting('work.page_subtitle', ''), 'canonical' => url('/work')]);

        return Inertia::render('Public/Work/Index', [
            'items' => $items->through(fn ($i) => $i->card()), 'type' => $type, 'counts' => $counts,
            'brands' => (clone $base)->where('type', 'brand')->orderBy('sort')->limit(40)->get()->map->card(),
            'head' => ['title' => (string) setting('work.page_title', 'Our work — reels, results & reviews'), 'subtitle' => (string) setting('work.page_subtitle', 'Collabs we have done for local businesses, the reels that came out of them, and what our clients say.')],
        ]);
    }

    public function show(string $slug)
    {
        abort_unless((bool) setting('work.enabled', true), 404);
        $w = ShowcaseItem::live()->where('type', 'case_study')->where('slug', $slug)->with('influencer')->firstOrFail();
        $w->increment('views');
        $this->seo->set(['title' => ($w->title ?: $w->brand_name).' — Kuyoto case study', 'description' => \Illuminate\Support\Str::limit(strip_tags((string) ($w->quote ?: $w->body)), 155), 'canonical' => url('/work/'.$w->slug), 'og_image' => media_url($w->cover),
            'schemas' => [['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $w->title, 'image' => media_url($w->cover), 'datePublished' => $w->created_at?->toAtomString(), 'publisher' => ['@type' => 'Organization', 'name' => setting('site.name', 'Kuyoto')]]]]);

        return Inertia::render('Public/Work/Show', [
            'w' => $w->card() + ['body' => \App\Domain\Cms\HtmlSanitizer::clean((string) $w->body)],
            'more' => ShowcaseItem::live()->where('type', 'case_study')->whereKeyNot($w->id)->orderByDesc('is_featured')->latest('id')->limit(3)->get()->map->card(),
            'reels' => ShowcaseItem::live()->where('type', 'reel')->where(fn ($q) => $q->where('brand_name', $w->brand_name)->orWhere('influencer_id', $w->influencer_id))->limit(4)->get()->map->card(),
        ]);
    }
}
