<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Settings\Settings;
use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\NotFoundLog;
use App\Models\Page;
use App\Models\Redirect;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** SEO hub: per-page scores, robots.txt, llms.txt, sitemap status, 404s, redirects. */
class SeoController extends Controller
{
    public function index(Request $r)
    {
        return Inertia::render('Admin/Seo', [
            'pages' => Page::with('seo')->where('status', 'published')->get()->map(fn ($p) => ['id' => $p->id, 'title' => $p->t('title'), 'url' => $p->url(),
                'en' => (int) ($p->seo->firstWhere('locale', 'en')?->score ?? 0), 'hi' => (int) ($p->seo->firstWhere('locale', 'hi')?->score ?? 0), 'noindex' => (bool) $p->seo->firstWhere('locale', 'en')?->noindex])->sortBy('en')->values(),
            'posts' => BlogPost::published()->with('seo')->latest('published_at')->limit(50)->get()->map(fn ($p) => ['id' => $p->id, 'title' => $p->t('title'), 'has_meta' => (bool) $p->seo->firstWhere('locale', 'en')?->description]),
            'files' => ['robots' => (string) setting('seo.robots_txt', ''), 'llms' => (string) setting('seo.llms_txt', ''), 'title_template' => (string) setting('seo.title_template', '{title} | {site}'),
                'default_description' => (string) setting('seo.default_description', ''), 'ga4' => (string) setting('seo.ga4_id', ''), 'gsc' => (string) setting('seo.google_site_verification', ''),
                'head_scripts' => (string) setting('seo.head_scripts', ''), 'body_scripts' => (string) setting('seo.body_scripts', '')],
            'notFound' => NotFoundLog::orderByDesc('hits')->limit(15)->get(['path', 'hits', 'last_seen_at']),
            'redirects' => Redirect::count(), 'sitemap' => url('/sitemap.xml'), 'robotsUrl' => url('/robots.txt'), 'llmsUrl' => url('/llms.txt'),
        ]);
    }

    public function files(Request $r, Settings $settings)
    {
        $d = $r->validate(['robots' => 'nullable|string|max:20000', 'llms' => 'nullable|string|max:50000', 'title_template' => 'required|string|max:80', 'default_description' => 'nullable|string|max:320',
            'ga4' => 'nullable|regex:/^G-[A-Z0-9]{4,12}$/', 'gsc' => 'nullable|string|max:120', 'head_scripts' => 'nullable|string|max:20000', 'body_scripts' => 'nullable|string|max:20000']);
        $map = ['robots' => 'seo.robots_txt', 'llms' => 'seo.llms_txt', 'title_template' => 'seo.title_template', 'default_description' => 'seo.default_description', 'ga4' => 'seo.ga4_id', 'gsc' => 'seo.google_site_verification',
            'head_scripts' => 'seo.head_scripts', 'body_scripts' => 'seo.body_scripts'];
        foreach ($map as $in => $key) {
            rescue(fn () => $settings->set($key, (string) ($d[$in] ?? ''), $r->user('admin')), null, false);
        }

        return $this->ok('SEO settings saved.');
    }
}
