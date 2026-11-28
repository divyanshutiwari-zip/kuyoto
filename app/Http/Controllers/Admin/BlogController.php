<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Ai\AiService;
use App\Domain\Cms\HtmlSanitizer;
use App\Domain\Seo\SeoScorer;
use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\SeoMeta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Blog: bilingual rich editor, schedule, categories/tags, authors (E-E-A-T), per-post SEO score, AI draft. */
class BlogController extends Controller
{
    public function index(Request $r)
    {
        $posts = BlogPost::with(['author:id,name', 'blogCategory:id,name'])
            ->when($r->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($r->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('slug', 'like', '%'.addcslashes($s, '%_').'%')->orWhere('title', 'like', '%'.addcslashes($s, '%_').'%')))
            ->latest('updated_at')->paginate(25)->withQueryString()
            ->through(fn ($p) => ['id' => $p->id, 'title' => $p->t('title'), 'slug' => $p->slug, 'status' => $p->status, 'author' => $p->author?->name, 'category' => $p->blogCategory?->t('name'),
                'published_at' => $p->published_at?->toDayDateTimeString(), 'views' => $p->views, 'sponsored' => $p->is_sponsored, 'url' => $p->url()]);

        return Inertia::render('Admin/Blog/Index', ['posts' => $posts, 'filters' => $r->only('status', 'q'),
            'counts' => BlogPost::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
            'visibility' => ['enabled' => (bool) setting('blog.enabled', true), 'menus' => (bool) setting('blog.show_in_menus', true), 'index' => (bool) setting('blog.indexable', true), 'sitemap' => (bool) setting('blog.in_sitemap', true)]]);
    }

    public function create()
    {
        return $this->editor(new BlogPost(['status' => 'draft', 'allow_comments' => true, 'title' => ['en' => ''], 'excerpt' => ['en' => ''], 'body' => ['en' => '']]));
    }

    public function edit(BlogPost $post)
    {
        return $this->editor($post->load('tags', 'seo'));
    }

    private function editor(BlogPost $p)
    {
        $seo = collect(array_keys(config('kuyoto.locales')))->mapWithKeys(fn ($l) => [$l => ($m = $p->exists ? $p->seo->firstWhere('locale', $l) : null)
            ? $m->only('title', 'description', 'keyword', 'canonical', 'og_image', 'noindex') : ['title' => '', 'description' => '', 'keyword' => '', 'canonical' => '', 'og_image' => '', 'noindex' => false]]);

        return Inertia::render('Admin/Blog/Edit', [
            'post' => ['id' => $p->id, 'slug' => $p->slug, 'title' => $p->title ?? ['en' => ''], 'excerpt' => $p->excerpt ?? ['en' => ''], 'body' => $p->body ?? ['en' => ''],
                'cover_path' => $p->cover_path, 'cover_url' => media_url($p->cover_path), 'author_id' => $p->author_id, 'blog_category_id' => $p->blog_category_id, 'status' => $p->status,
                'published_at' => $p->published_at?->format('Y-m-d\TH:i'), 'is_sponsored' => (bool) $p->is_sponsored, 'sponsor_name' => $p->sponsor_name, 'allow_comments' => (bool) $p->allow_comments,
                'tags' => $p->exists ? $p->tags->pluck('name') : [], 'url' => $p->exists ? $p->url() : null],
            'seo' => $seo,
            'score' => $p->exists ? (new SeoScorer)->score(['title' => $seo['en']['title'] ?: $p->t('title', 'en'), 'description' => $seo['en']['description'], 'h1' => $p->t('title', 'en'),
                'body' => strip_tags((string) ($p->body['en'] ?? '')), 'keyword' => $seo['en']['keyword'], 'canonical' => $p->url(), 'og_image' => $p->cover_path,
                'images_total' => substr_count((string) ($p->body['en'] ?? ''), '<img') + ($p->cover_path ? 1 : 0), 'images_with_alt' => preg_match_all('/<img[^>]+alt="[^"]+"/', (string) ($p->body['en'] ?? '')) + ($p->cover_path ? 1 : 0),
                'noindex' => (bool) $seo['en']['noindex'], 'has_schema' => true]) : null,
            'authors' => Author::orderBy('name')->get(['id', 'name']), 'categories' => BlogCategory::orderBy('sort')->get()->map(fn ($c) => ['id' => $c->id, 'name' => $c->t('name')]),
            'allTags' => BlogTag::orderBy('name')->pluck('name'), 'locales' => config('kuyoto.locales'), 'aiEnabled' => app(AiService::class)->enabled(),
        ]);
    }

    private function validated(Request $r, ?BlogPost $p): array
    {
        return $r->validate([
            'slug' => ['required', 'alpha_dash', 'max:120', Rule::unique('blog_posts', 'slug')->ignore($p?->id)],
            'title' => 'required|array', 'title.en' => 'required|string|max:160', 'title.*' => 'nullable|string|max:160',
            'excerpt' => 'nullable|array', 'excerpt.*' => 'nullable|string|max:400', 'body' => 'required|array', 'body.en' => 'required|string', 'body.*' => 'nullable|string|max:300000',
            'cover_path' => 'nullable|string|max:255', 'author_id' => 'nullable|exists:authors,id', 'blog_category_id' => 'nullable|exists:blog_categories,id',
            'status' => 'required|in:draft,scheduled,published,archived', 'published_at' => 'nullable|date|required_if:status,scheduled',
            'is_sponsored' => 'boolean', 'sponsor_name' => 'nullable|required_if:is_sponsored,true|string|max:120', 'allow_comments' => 'boolean',
            'tags' => 'nullable|array|max:15', 'tags.*' => 'string|max:40',
            'seo' => 'nullable|array', 'seo.*.title' => 'nullable|string|max:70', 'seo.*.description' => 'nullable|string|max:320', 'seo.*.keyword' => 'nullable|string|max:80',
            'seo.*.canonical' => 'nullable|url|max:255', 'seo.*.og_image' => 'nullable|string|max:255', 'seo.*.noindex' => 'boolean',
        ]);
    }

    private function save(BlogPost $p, array $d): BlogPost
    {
        return DB::transaction(function () use ($p, $d) {
            $body = array_map(fn ($h) => HtmlSanitizer::clean((string) $h), array_filter($d['body']));
            $words = str_word_count(strip_tags($body['en'] ?? ''));
            $p->fill(['slug' => strtolower($d['slug']), 'title' => array_filter($d['title']), 'excerpt' => array_filter($d['excerpt'] ?? []), 'body' => $body,
                'cover_path' => $d['cover_path'] ?? null, 'author_id' => $d['author_id'] ?? null, 'blog_category_id' => $d['blog_category_id'] ?? null, 'status' => $d['status'],
                'published_at' => $d['status'] === 'published' ? ($d['published_at'] ?? $p->published_at ?? now()) : ($d['published_at'] ?? null),
                'reading_minutes' => max(1, (int) ceil($words / 200)), 'is_sponsored' => (bool) ($d['is_sponsored'] ?? false), 'sponsor_name' => $d['sponsor_name'] ?? null,
                'allow_comments' => (bool) ($d['allow_comments'] ?? true)])->save();
            $ids = collect($d['tags'] ?? [])->map(fn ($n) => BlogTag::firstOrCreate(['slug' => Str::slug($n)], ['name' => trim($n)])->id);
            $p->tags()->sync($ids);
            foreach ($d['seo'] ?? [] as $loc => $m) {
                if (array_key_exists($loc, config('kuyoto.locales'))) {
                    SeoMeta::updateOrCreate(['seoable_type' => 'blog_post', 'seoable_id' => $p->id, 'locale' => $loc], array_map(fn ($v) => $v === '' ? null : $v, $m));
                }
            }
            Cache::increment('cms.version');

            return $p;
        });
    }

    public function store(Request $r)
    {
        $p = $this->save(new BlogPost, $this->validated($r, null));

        return redirect()->route('admin.blog.edit', $p)->with('success', 'Post saved.');
    }

    public function update(Request $r, BlogPost $post)
    {
        $this->save($post, $this->validated($r, $post));

        return $this->ok('Post saved.');
    }

    public function destroy(BlogPost $post)
    {
        $post->delete();
        Cache::increment('cms.version');

        return redirect()->route('admin.blog')->with('success', 'Post moved to trash.');
    }

    public function aiDraft(Request $r, AiService $ai)
    {
        $d = $r->validate(['topic' => 'required|string|min:5|max:200']);
        abort_unless($ai->enabled(), 422, 'AI is off. Turn it on in Settings → AI.');

        return response()->json($ai->seoDraft($r->user('admin'), $d['topic']));
    }
}
