<?php

namespace App\Http\Controllers\Web;

use App\Domain\Ads\AdService;
use App\Domain\Cms\CmsData;
use App\Domain\Seo\Seo;
use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\Comment;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BlogController extends Controller
{
    public function __construct(private readonly Seo $seo) {}

    private function list(Request $r, $q, array $head)
    {
        $posts = $q->with(['author:id,name,slug', 'blogCategory:id,slug,name'])->latest('published_at')->paginate(12)->withQueryString();
        $this->seo->set(['title' => $head['title'], 'description' => $head['description'] ?? setting('seo.blog_description'), 'canonical' => $head['canonical'] ?? url()->current(), 'noindex' => $posts->currentPage() > 1 && false]);

        return Inertia::render('Public/Blog/Index', [
            'posts' => $posts->through(fn ($p) => CmsData::postCard($p)), 'head' => $head,
            'categories' => BlogCategory::orderBy('sort')->get()->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->t('name')]),
            'featured' => $r->query('page', 1) == 1 && empty($head['filtered']) ? BlogPost::published()->with(['author:id,name', 'blogCategory:id,slug,name'])->latest('views')->limit(3)->get()->map(fn ($p) => CmsData::postCard($p)) : [],
            'q' => $r->query('q'),
        ]);
    }

    public function index(Request $r)
    {
        $q = BlogPost::published()->when($r->query('q'), fn ($w, $s) => $w->where(fn ($x) => $x->where('title', 'like', '%'.addcslashes($s, '%_').'%')->orWhere('excerpt', 'like', '%'.addcslashes($s, '%_').'%')));

        return $this->list($r, $q, ['title' => (string) setting('seo.blog_title', 'Kuyoto Blog — creator marketing for Bharat'), 'subtitle' => (string) setting('seo.blog_description', ''), 'canonical' => url('/blog'), 'filtered' => (bool) $r->query('q')]);
    }

    public function category(Request $r, string $slug)
    {
        $c = BlogCategory::where('slug', $slug)->firstOrFail();

        return $this->list($r, BlogPost::published()->where('blog_category_id', $c->id), ['title' => $c->t('name'), 'kind' => 'category', 'filtered' => true]);
    }

    public function tag(Request $r, string $slug)
    {
        $t = BlogTag::where('slug', $slug)->firstOrFail();

        return $this->list($r, BlogPost::published()->whereHas('tags', fn ($q) => $q->whereKey($t->id)), ['title' => '#'.$t->name, 'kind' => 'tag', 'filtered' => true]);
    }

    public function author(Request $r, string $slug)
    {
        $a = Author::where('slug', $slug)->firstOrFail();

        return $this->list($r, BlogPost::published()->where('author_id', $a->id), ['title' => $a->name, 'subtitle' => $a->bio, 'avatar' => media_url($a->avatar_path), 'kind' => 'author', 'filtered' => true]);
    }

    public function show(Request $r, string $slug)
    {
        $p = BlogPost::published()->where('slug', $slug)->with(['author', 'blogCategory', 'tags', 'seo', 'comments' => fn ($q) => $q->where('status', 'approved')->latest()->limit(50)])->firstOrFail();
        BlogPost::whereKey($p->id)->toBase()->increment('views');
        $m = $p->seo->firstWhere('locale', app()->getLocale()) ?? $p->seo->firstWhere('locale', 'en');
        $this->seo->set(['title' => $m?->title ?: $p->t('title'), 'description' => $m?->description ?: strip_tags((string) $p->t('excerpt')), 'canonical' => $m?->canonical ?: $p->url(),
            'og_image' => media_url($m?->og_image ?: $p->cover_path), 'noindex' => (bool) $m?->noindex]);
        $this->seo->schema(['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $p->t('title'), 'image' => media_url($p->cover_path), 'datePublished' => $p->published_at?->toAtomString(),
            'dateModified' => $p->updated_at?->toAtomString(), 'author' => ['@type' => 'Person', 'name' => $p->author?->name ?? setting('site.name')], 'publisher' => ['@type' => 'Organization', 'name' => setting('site.name', 'Kuyoto')],
            'mainEntityOfPage' => $p->url()]);
        $html = (string) $p->t('body');
        $toc = [];
        $html = preg_replace_callback('/<h([23])([^>]*)>(.*?)<\/h\1>/is', function ($m) use (&$toc) {
            $text = trim(strip_tags($m[3]));
            $id = \Illuminate\Support\Str::slug($text) ?: 's'.count($toc);
            $toc[] = ['id' => $id, 'text' => $text, 'level' => (int) $m[1]];

            return '<h'.$m[1].' id="'.$id.'"'.$m[2].'>'.$m[3].'</h'.$m[1].'>';
        }, $html);

        return Inertia::render('Public/Blog/Show', [
            'post' => [...CmsData::postCard($p), 'body' => $html, 'toc' => $toc, 'tags' => $p->tags->map(fn ($t) => ['slug' => $t->slug, 'name' => $t->name]), 'sponsor' => $p->sponsor_name,
                'author' => $p->author ? ['name' => $p->author->name, 'slug' => $p->author->slug, 'bio' => $p->author->bio, 'avatar' => media_url($p->author->avatar_path)] : null,
                'updated' => $p->updated_at?->toDateString(), 'allow_comments' => (bool) $p->allow_comments, 'url' => $p->url()],
            'comments' => $p->comments->map(fn ($c) => ['name' => $c->name, 'body' => $c->body, 'at' => $c->created_at?->diffForHumans()]),
            'related' => BlogPost::published()->whereKeyNot($p->id)->when($p->blog_category_id, fn ($q) => $q->where('blog_category_id', $p->blog_category_id))->latest('published_at')->limit(3)->with(['author:id,name', 'blogCategory:id,slug,name'])->get()->map(fn ($x) => CmsData::postCard($x)),
            'ad' => feature('ads_enabled') ? app(AdService::class)->serve('blog_inline') : null,
        ]);
    }

    public function comment(Request $r, string $slug)
    {
        $p = BlogPost::published()->where('slug', $slug)->where('allow_comments', true)->firstOrFail();
        $d = $r->validate(['name' => 'required|string|max:60', 'email' => 'required|email|max:190', 'body' => 'required|string|min:3|max:2000', 'website' => 'nullable|max:0']); // website = honeypot
        Comment::create(['blog_post_id' => $p->id, 'name' => strip_tags($d['name']), 'email' => $d['email'], 'body' => strip_tags($d['body']), 'status' => setting('cms.comments_auto_approve') ? 'approved' : 'pending', 'ip' => $r->ip()]);

        return back()->with('success', __('ui.blog.comment_received'));
    }
}
