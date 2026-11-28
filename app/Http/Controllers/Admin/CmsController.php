<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Cms\CmsData;
use App\Domain\Cms\PageRenderer;
use App\Domain\Cms\SectionRegistry;
use App\Domain\Seo\Seo;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PageRevision;
use App\Models\PageSection;
use App\Models\SeoMeta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Visual page builder: pages → ordered sections, every text bilingual, revisions + restore, per-page SEO score. */
class CmsController extends Controller
{
    public function __construct(private readonly Audit $audit, private readonly CmsData $data, private readonly Seo $seo) {}

    private function bump(): void
    {
        Cache::increment('cms.version');
        $this->data->flush();
    }

    public function index(Request $r)
    {
        $pages = Page::withCount('sections')->with('seo')->orderByDesc('is_system')->orderBy('slug')->get();

        return Inertia::render('Admin/Cms/Pages', [
            'pages' => $pages->map(fn ($p) => ['id' => $p->id, 'slug' => $p->slug, 'title' => $p->t('title'), 'status' => $p->status, 'system' => $p->is_system, 'template' => $p->template,
                'sections' => $p->sections_count, 'updated' => $p->updated_at?->diffForHumans(), 'url' => $p->url(), 'score' => (int) ($p->seoFor('en')?->score ?? 0)]),
            'templates' => ['default' => 'Default', 'landing' => 'Landing (no header links)', 'legal' => 'Legal / long text', 'waitlist' => 'Waitlist (minimal chrome)', 'blank' => 'Blank'],
        ]);
    }

    public function library()
    {
        return response()->json(['library' => SectionRegistry::library()]);
    }

    public function builder(Request $r, Page $page)
    {
        $page->load('seo');

        return Inertia::render('Admin/Cms/Builder', [
            'page' => ['id' => $page->id, 'slug' => $page->slug, 'title' => $page->title, 'status' => $page->status, 'template' => $page->template, 'system' => $page->is_system,
                'show_in_sitemap' => $page->show_in_sitemap, 'url' => $page->url(), 'published_at' => $page->published_at?->toDayDateTimeString()],
            'sections' => $page->sections()->orderBy('sort')->get()->map(fn ($s) => $this->sectionPayload($s)),
            'registry' => SectionRegistry::all(), 'common' => SectionRegistry::commonSettings(), 'commonDefaults' => SectionRegistry::settingDefaults(),
            'library' => SectionRegistry::library(),
            'revisions' => PageRevision::where('page_id', $page->id)->latest('created_at')->limit(30)->get(['id', 'note', 'admin_id', 'created_at'])
                ->map(fn ($v) => ['id' => $v->id, 'note' => $v->note, 'at' => $v->created_at?->toDayDateTimeString()]),
            'seo' => collect(array_keys(config('kuyoto.locales')))->mapWithKeys(fn ($l) => [$l => ($m = $page->seoFor($l)) && $m->locale === $l
                ? $m->only('title', 'description', 'keyword', 'canonical', 'og_image', 'noindex', 'schema_json') : ['title' => '', 'description' => '', 'keyword' => '', 'canonical' => '', 'og_image' => '', 'noindex' => false, 'schema_json' => '']]),
            'scores' => collect(array_keys(config('kuyoto.locales')))->mapWithKeys(fn ($l) => [$l => $this->seo->score($page->load('sections'), $l)]),
            'locales' => config('kuyoto.locales'),
        ]);
    }

    private function sectionPayload(PageSection $s): array
    {
        $content = $s->content ?? [];
        $content['en'] = array_replace(SectionRegistry::defaults($s->type), $content['en'] ?? []);

        return ['id' => $s->id, 'type' => $s->type, 'label' => $s->label, 'content' => $content, 'settings' => array_replace(SectionRegistry::settingDefaults(), $s->settings ?? []),
            'is_visible' => $s->is_visible, 'visible_from' => $s->visible_from?->format('Y-m-d\TH:i'), 'visible_until' => $s->visible_until?->format('Y-m-d\TH:i'), 'sort' => $s->sort];
    }

    public function preview(Request $r, Page $page)
    {
        $sections = app(PageRenderer::class)->sections($page, ['audience' => $r->query('as', 'guest')], true);
        app()->setLocale(in_array($r->query('lang'), array_keys(config('kuyoto.locales')), true) ? $r->query('lang') : 'en');
        $this->seo->forPage($page)->set(['noindex' => true]);

        return Inertia::render('Public/Page', ['page' => ['slug' => $page->slug, 'template' => $page->template, 'title' => $page->t('title')], 'sections' => $sections, 'preview' => true]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['title' => 'required|string|max:160', 'slug' => ['required', 'alpha_dash', 'max:80', Rule::unique('pages', 'slug'), Rule::notIn($this->reserved())],
            'template' => 'required|in:default,landing,legal,waitlist,blank', 'from' => 'nullable|exists:pages,id']);
        $page = DB::transaction(function () use ($d) {
            $page = Page::create(['slug' => strtolower($d['slug']), 'title' => ['en' => $d['title']], 'template' => $d['template'], 'status' => 'draft']);
            if (! empty($d['from'])) {
                foreach (PageSection::where('page_id', $d['from'])->orderBy('sort')->get() as $s) {
                    $page->sections()->create($s->only('type', 'label', 'content', 'settings', 'sort', 'is_visible'));
                }
            }

            return $page;
        });
        $this->audit->log('cms.page.created', $page);

        return redirect()->route('admin.cms.builder', $page)->with('success', 'Page created. Add sections from the library.');
    }

    /** Slugs that would collide with app routes. */
    private function reserved(): array
    {
        return ['app', 'creator', 'creators', 'login', 'register', 'logout', 'blog', 'help', 'kit', 'api', 'webhooks', 'payments', 'otp', 'auth', 'lang', 'preferences', 'waitlist-you', 'ads', 'chat',
            'forms', 'newsletter', 'affiliates', 'locations', 'city', 'category', 'forgot-password', 'reset-password', 'storage', 'build', 'images', 'brand', 'up', trim((string) config('kuyoto.admin_path'), '/')];
    }

    public function updatePage(Request $r, Page $page)
    {
        $d = $r->validate(['title' => 'required|array', 'title.en' => 'required|string|max:160', 'title.*' => 'nullable|string|max:160',
            'slug' => ['required', 'alpha_dash', 'max:80', Rule::unique('pages', 'slug')->ignore($page->id), Rule::notIn($this->reserved())],
            'template' => 'required|in:default,landing,legal,waitlist,blank', 'show_in_sitemap' => 'boolean', 'status' => 'required|in:draft,published,archived']);
        if ($page->is_system) {
            $d['slug'] = $page->slug;
            if ($d['status'] === 'archived') {
                $d['status'] = $page->status;
            }
        }
        $page->update([...$d, 'title' => array_filter($d['title']), 'updated_by' => $r->user('admin')->id, 'published_at' => $d['status'] === 'published' ? ($page->published_at ?? now()) : $page->published_at]);
        $this->bump();

        return $this->ok('Page settings saved.');
    }

    public function duplicatePage(Request $r, Page $page)
    {
        $copy = DB::transaction(function () use ($page) {
            $slug = $page->slug.'-copy';
            $i = 2;
            while (Page::withTrashed()->where('slug', $slug)->exists()) {
                $slug = $page->slug.'-copy-'.$i++;
            }
            $copy = Page::create(['slug' => $slug, 'title' => array_map(fn ($t) => $t.' (copy)', (array) $page->title), 'template' => $page->template, 'status' => 'draft']);
            foreach ($page->sections()->orderBy('sort')->get() as $s) {
                $copy->sections()->create($s->only('type', 'label', 'content', 'settings', 'sort', 'is_visible'));
            }

            return $copy;
        });

        return redirect()->route('admin.cms.builder', $copy)->with('success', 'Duplicated as draft.');
    }

    public function destroyPage(Request $r, Page $page)
    {
        abort_if($page->is_system, 422, 'System pages can be unpublished but not deleted.');
        $this->revision($page, 'Before delete', $r);
        $page->delete();
        $this->bump();

        return redirect()->route('admin.cms.pages')->with('success', 'Page moved to trash.');
    }

    public function addSection(Request $r, Page $page)
    {
        $d = $r->validate(['type' => ['required', Rule::in(array_keys(SectionRegistry::all()))], 'after' => 'nullable|integer']);
        $s = DB::transaction(function () use ($page, $d) {
            $after = ! empty($d['after']) ? PageSection::where('page_id', $page->id)->find($d['after']) : null;
            $sort = $after ? $after->sort + 1 : ((int) $page->sections()->max('sort') + 1);
            PageSection::where('page_id', $page->id)->where('sort', '>=', $sort)->increment('sort');

            return $page->sections()->create(['type' => $d['type'], 'content' => ['en' => SectionRegistry::defaults($d['type'])], 'settings' => SectionRegistry::settingDefaults(), 'sort' => $sort, 'is_visible' => true]);
        });
        $this->bump();

        return back()->with('success', 'Section added.')->with('data', ['focus' => $s->id]);
    }

    public function updateSection(Request $r, PageSection $section)
    {
        $d = $r->validate(['content' => 'required|array', 'settings' => 'nullable|array', 'label' => 'nullable|string|max:80', 'is_visible' => 'boolean',
            'visible_from' => 'nullable|date', 'visible_until' => 'nullable|date|after:visible_from']);
        $content = ['en' => SectionRegistry::sanitize($section->type, (array) ($d['content']['en'] ?? []))];
        foreach (array_keys(config('kuyoto.locales')) as $loc) {
            if ($loc !== 'en' && isset($d['content'][$loc]) && is_array($d['content'][$loc])) {
                $content[$loc] = SectionRegistry::sanitize($section->type, $d['content'][$loc], true);
            }
        }
        $settings = [];
        foreach (SectionRegistry::commonSettings() as $k => $f) {
            $v = $d['settings'][$k] ?? SectionRegistry::settingDefaults()[$k] ?? '';
            $settings[$k] = $f['type'] === 'select' ? (array_key_exists((string) $v, $f['options']) ? (string) $v : (string) array_key_first($f['options'])) : preg_replace('/[^a-z0-9\-_]/i', '', (string) $v);
        }
        $section->update(['content' => $content, 'settings' => $settings, 'label' => $d['label'] ?? null, 'is_visible' => $d['is_visible'] ?? $section->is_visible,
            'visible_from' => $d['visible_from'] ?? null, 'visible_until' => $d['visible_until'] ?? null]);
        $section->page()->update(['updated_by' => $r->user('admin')->id, 'updated_at' => now()]);
        $this->bump();

        return back()->with('success', 'Saved.');
    }

    public function duplicateSection(PageSection $section)
    {
        DB::transaction(function () use ($section) {
            PageSection::where('page_id', $section->page_id)->where('sort', '>', $section->sort)->increment('sort');
            PageSection::create([...$section->only('page_id', 'type', 'content', 'settings', 'is_visible'), 'label' => trim(($section->label ?: '').' copy'), 'sort' => $section->sort + 1]);
        });
        $this->bump();

        return $this->ok('Section duplicated.');
    }

    public function toggleSection(PageSection $section)
    {
        $section->update(['is_visible' => ! $section->is_visible]);
        $this->bump();

        return $this->ok($section->is_visible ? 'Section shown.' : 'Section hidden.');
    }

    public function destroySection(Request $r, PageSection $section)
    {
        $this->revision($section->page, 'Before removing '.$section->type, $r);
        $section->delete();
        $this->bump();

        return $this->ok('Section removed (restorable from revisions).');
    }

    public function reorder(Request $r, Page $page)
    {
        $ids = $r->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids'];
        DB::transaction(function () use ($ids, $page) {
            foreach (array_values($ids) as $i => $id) {
                PageSection::where('page_id', $page->id)->whereKey($id)->update(['sort' => $i]);
            }
        });
        $this->bump();

        return $this->ok('Order saved.');
    }

    public function publish(Request $r, Page $page)
    {
        $note = (string) $r->input('note', 'Published');
        $page->update(['status' => 'published', 'published_at' => $page->published_at ?? now(), 'updated_by' => $r->user('admin')->id]);
        $this->revision($page, mb_substr($note, 0, 180), $r);
        $page->load('sections', 'seo');
        foreach (array_keys(config('kuyoto.locales')) as $l) {
            SeoMeta::updateOrCreate(['seoable_type' => 'page', 'seoable_id' => $page->id, 'locale' => $l], ['score' => $this->seo->score($page, $l)['score'] ?? 0]);
        }
        $this->bump();
        $this->audit->log('cms.page.published', $page);

        return $this->ok('Published — live now.');
    }

    private function revision(Page $page, string $note, Request $r): void
    {
        PageRevision::create(['page_id' => $page->id, 'snapshot' => $page->snapshot(), 'admin_id' => $r->user('admin')?->id, 'note' => $note]);
        $keep = (int) setting('cms.revisions_keep', 50);
        $old = PageRevision::where('page_id', $page->id)->latest('created_at')->skip($keep)->take(1000)->pluck('id');
        if ($old->isNotEmpty()) {
            PageRevision::whereIn('id', $old)->delete();
        }
    }

    public function restore(Request $r, PageRevision $revision)
    {
        $page = Page::findOrFail($revision->page_id);
        DB::transaction(function () use ($page, $revision, $r) {
            $this->revision($page, 'Before restore', $r);
            $snap = $revision->snapshot;
            $page->sections()->delete();
            foreach ($snap['sections'] ?? [] as $s) {
                $page->sections()->create(array_intersect_key($s, array_flip(['type', 'label', 'content', 'settings', 'sort', 'is_visible', 'visible_from', 'visible_until'])));
            }
            $page->update(['title' => $snap['title'] ?? $page->title]);
        });
        $this->bump();
        $this->audit->log('cms.page.restored', $page, null, ['revision' => $revision->id]);

        return $this->ok('Revision restored.');
    }

    public function seo(Request $r, Page $page)
    {
        $locales = array_keys(config('kuyoto.locales'));
        $d = $r->validate(['seo' => 'required|array', 'seo.*.title' => 'nullable|string|max:70', 'seo.*.description' => 'nullable|string|max:320', 'seo.*.keyword' => 'nullable|string|max:80',
            'seo.*.canonical' => 'nullable|url|max:255', 'seo.*.og_image' => 'nullable|string|max:255', 'seo.*.noindex' => 'boolean', 'seo.*.schema_json' => 'nullable|json|max:20000']);
        foreach ($d['seo'] as $loc => $m) {
            if (in_array($loc, $locales, true)) {
                SeoMeta::updateOrCreate(['seoable_type' => 'page', 'seoable_id' => $page->id, 'locale' => $loc], array_map(fn ($v) => $v === '' ? null : $v, $m));
            }
        }
        $page->load('sections', 'seo');
        foreach ($locales as $l) {
            SeoMeta::where(['seoable_type' => 'page', 'seoable_id' => $page->id, 'locale' => $l])->update(['score' => $this->seo->score($page, $l)['score'] ?? 0]);
        }
        $this->bump();

        return $this->ok('SEO saved.');
    }
}
