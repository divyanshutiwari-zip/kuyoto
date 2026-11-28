<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\HelpArticle;
use App\Models\Influencer;
use App\Models\Location;
use App\Models\Page;
use Illuminate\Support\Facades\Cache;

/** robots.txt, llms.txt (AI crawlers / AEO), sitemap.xml, PWA manifest — all editable from Superadmin → SEO. */
class SeoFilesController extends Controller
{
    public function robots()
    {
        $body = trim((string) setting('seo.robots_txt', "User-agent: *\nAllow: /\nDisallow: /app\nDisallow: /creator\nDisallow: /payments\nDisallow: /chat"));
        if (! app()->isProduction() && ! setting('seo.index_non_production')) {
            $body = "User-agent: *\nDisallow: /";
        }

        return response($body."\n\nSitemap: ".url('/sitemap.xml')."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function llms()
    {
        $site = (string) setting('site.name', 'Kuyoto');
        $default = "# $site\n\n> ".setting('site.tagline', 'India\'s location-aware influencer marketplace')."\n\n".
            "$site helps local businesses and brands in India find, compare and book creators by city and category, with safe escrow payments.\n\n".
            "## Key pages\n- [Find creators](".url('/creators').")\n- [For brands](".url('/for-brands').")\n- [For creators](".url('/for-creators').")\n- [Blog](".url('/blog').")\n- [Help centre](".url('/help').")\n";

        return response((string) (setting('seo.llms_txt') ?: $default), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap()
    {
        $xml = Cache::remember('sitemap.xml.v'.Cache::get('cms.version', 1), 3600, function () {
            $urls = [];
            $add = function (string $loc, $lastmod = null, string $freq = 'weekly', string $prio = '0.6') use (&$urls) {
                $urls[] = '<url><loc>'.e($loc).'</loc>'.($lastmod ? '<lastmod>'.\Illuminate\Support\Carbon::parse($lastmod)->toAtomString().'</lastmod>' : '').'<changefreq>'.$freq.'</changefreq><priority>'.$prio.'</priority></url>';
            };
            foreach (Page::where('status', 'published')->where('show_in_sitemap', true)->get(['slug', 'updated_at']) as $p) {
                $add($p->url(), $p->updated_at, 'weekly', $p->slug === 'home' ? '1.0' : '0.8');
            }
            $add(url('/creators'), null, 'daily', '0.9');
            foreach (Location::whereIn('type', ['city', 'town'])->where('is_approved', true)->where('creators_count', '>', 0)->limit(2000)->get(['slug']) as $c) {
                $add(url('/city/'.$c->slug), null, 'daily', '0.7');
            }
            foreach (Category::where('is_active', true)->get(['slug']) as $c) {
                $add(url('/category/'.$c->slug), null, 'daily', '0.7');
            }
            foreach (Influencer::public()->limit(20000)->get(['username', 'updated_at']) as $i) {
                $add(url('/@'.$i->username), $i->updated_at, 'weekly', '0.6');
            }
            foreach ((setting('blog.enabled', true) && setting('blog.in_sitemap', true) && setting('blog.indexable', true) ? BlogPost::published()->get(['slug', 'updated_at']) : []) as $b) {
                $add($b->url(), $b->updated_at, 'monthly', '0.6');
            }
            if (setting('work.enabled', true)) {
                $add(url('/work'), null, 'weekly', '0.7');
                foreach (\App\Models\ShowcaseItem::live()->where('type', 'case_study')->whereNotNull('slug')->get(['slug', 'updated_at']) as $w) {
                    $add(url('/work/'.$w->slug), $w->updated_at, 'monthly', '0.6');
                }
            }
            foreach (HelpArticle::where('is_published', true)->get(['slug', 'updated_at']) as $h) {
                $add(url('/help/'.$h->slug), $h->updated_at, 'monthly', '0.4');
            }

            return '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.implode('', $urls).'</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function manifest()
    {
        return response()->json([
            'name' => setting('site.name', 'Kuyoto'), 'short_name' => setting('site.name', 'Kuyoto'), 'description' => setting('site.tagline'),
            'start_url' => '/?source=pwa', 'display' => 'standalone', 'background_color' => '#0A0A0A', 'theme_color' => '#0A0A0A', 'lang' => app()->getLocale(),
            'icons' => [['src' => asset('brand/android-chrome-192.png'), 'sizes' => '192x192', 'type' => 'image/png'], ['src' => asset('brand/android-chrome-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable']],
            'shortcuts' => [['name' => 'Find creators', 'url' => '/creators'], ['name' => 'My bookings', 'url' => '/app/bookings']],
        ], 200, ['Content-Type' => 'application/manifest+json']);
    }
}
