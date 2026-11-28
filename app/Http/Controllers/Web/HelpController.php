<?php

namespace App\Http\Controllers\Web;

use App\Domain\Seo\Seo;
use App\Http\Controllers\Controller;
use App\Models\HelpArticle;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HelpController extends Controller
{
    public function index(Request $r, Seo $seo)
    {
        $seo->set(['title' => __('ui.help.title'), 'canonical' => url('/help')]);
        $q = trim((string) $r->query('q'));
        $items = HelpArticle::where('is_published', true)->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('title', 'like', '%'.addcslashes($q, '%_').'%')->orWhere('body', 'like', '%'.addcslashes($q, '%_').'%')))
            ->orderBy('sort')->get(['slug', 'title', 'category', 'views']);

        return Inertia::render('Public/Help/Index', ['q' => $q,
            'groups' => $items->groupBy('category')->map(fn ($g, $cat) => ['category' => $cat, 'label' => __('ui.help.cat.'.$cat), 'items' => $g->map(fn ($a) => ['slug' => $a->slug, 'title' => $a->t('title')])->values()])->values(),
            'popular' => $items->sortByDesc('views')->take(6)->map(fn ($a) => ['slug' => $a->slug, 'title' => $a->t('title')])->values(),
            'whatsapp' => setting('site.support_whatsapp')]);
    }

    public function show(string $slug, Seo $seo)
    {
        $a = HelpArticle::where('is_published', true)->where('slug', $slug)->firstOrFail();
        HelpArticle::whereKey($a->id)->toBase()->increment('views');
        $seo->set(['title' => $a->t('title'), 'canonical' => url('/help/'.$a->slug)]);

        return Inertia::render('Public/Help/Show', ['article' => ['slug' => $a->slug, 'title' => $a->t('title'), 'body' => $a->t('body'), 'category' => $a->category, 'updated' => $a->updated_at?->toDateString()],
            'related' => HelpArticle::where('is_published', true)->where('category', $a->category)->whereKeyNot($a->id)->orderBy('sort')->limit(6)->get(['slug', 'title'])->map(fn ($x) => ['slug' => $x->slug, 'title' => $x->t('title')])]);
    }
}
