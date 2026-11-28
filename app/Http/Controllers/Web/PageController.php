<?php

namespace App\Http\Controllers\Web;

use App\Domain\Cms\PageRenderer;
use App\Domain\Seo\Seo;
use App\Http\Controllers\Controller;
use App\Models\NotFoundLog;
use App\Models\Page;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Every marketing page is a CMS page: home, for-brands, for-creators, about, pricing, legal, waitlist… */
class PageController extends Controller
{
    public function __construct(private readonly PageRenderer $renderer, private readonly Seo $seo) {}

    public function home(Request $r)
    {
        if (! feature('waitlist_mode') && feature('personal_home') && ! $r->boolean('site')) {
            $feed = app(\App\Domain\Home\HomeFeed::class);
            if ($u = $r->user('web')) {
                return Inertia::render('Public/Feed', ['feed' => $feed->brand($u)]);
            }
            if ($c = $r->user('influencer')) {
                return Inertia::render('Public/Feed', ['feed' => $feed->creator($c)]);
            }
        }
        $slug = feature('waitlist_mode') ? (string) setting('waitlist.page_slug', 'waitlist') : 'home';

        return $this->render($r, Page::where('slug', $slug)->where('status', 'published')->first() ?? Page::where('slug', 'home')->first() ?? abort(404));
    }

    public function show(Request $r, string $slug)
    {
        if ($slug === 'home') {
            return redirect('/', 301);
        }
        $page = Page::where('slug', $slug)->where('status', 'published')->first();
        if (! $page) {
            rescue(fn () => NotFoundLog::query()->upsert([['path' => '/'.$slug, 'hits' => 1, 'last_referer' => mb_substr((string) $r->headers->get('referer'), 0, 250), 'last_seen_at' => now(), 'created_at' => now(), 'updated_at' => now()]],
                ['path'], ['hits' => \Illuminate\Support\Facades\DB::raw('hits + 1'), 'last_referer' => mb_substr((string) $r->headers->get('referer'), 0, 250), 'last_seen_at' => now(), 'updated_at' => now()]), null, false);
            abort(404);
        }

        return $this->render($r, $page);
    }

    private function render(Request $r, Page $page)
    {
        $audience = $r->user('web') ? 'brand' : ($r->user('influencer') ? 'creator' : 'guest');
        // Creator rows on CMS pages follow the visitor's area once we know it (account city or "use my location").
        $geo = app(\App\Domain\Geo\Geo::class);
        $cur = $geo->current($r, $r->user('web') ?? $r->user('influencer'));
        $areaCity = $cur ? ($geo->city($cur[2]) ?? (($n = $geo->nearest($cur[0], $cur[1])) && $n['km'] <= (float) setting('geo.area_km', 40) ? $n : null)) : null;
        $area = $areaCity ? $geo->areaIds($areaCity['id'], $cur[0], $cur[1]) : [];
        $sections = $this->renderer->sections($page, ['audience' => $audience, 'city' => $r->query('city'), 'area' => $area, 'city_slug' => $areaCity['slug'] ?? null]);
        $this->seo->forPage($page->load('seo'));
        if ($faq = $this->renderer->faqSchema($sections)) {
            $this->seo->schema($faq);
        }

        return Inertia::render('Public/Page', ['page' => ['slug' => $page->slug, 'template' => $page->template, 'title' => $page->t('title')], 'sections' => $sections, 'preview' => false]);
    }
}
