<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Cms\CmsData;
use App\Http\Controllers\Controller;
use App\Models\Influencer;
use App\Models\ShowcaseItem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Superadmin → Our work: Kuyoto's own reels, reviews, case studies, client brands and photos. */
class ShowcaseController extends Controller
{
    public function index(Request $r)
    {
        $type = in_array($r->query('type'), array_keys(ShowcaseItem::TYPES), true) ? $r->query('type') : null;

        return Inertia::render('Admin/Showcase/Index', [
            'items' => ShowcaseItem::with('influencer:id,name,username,face_photo_path')->when($type, fn ($q) => $q->where('type', $type))->orderBy('type')->orderBy('sort')->latest('id')->paginate(48)->withQueryString()
                ->through(fn ($i) => $i->card() + ['status' => $i->status, 'places' => $i->places ?? array_keys(ShowcaseItem::PLACES), 'sort' => $i->sort, 'views' => $i->views]),
            'type' => $type, 'types' => ShowcaseItem::TYPES, 'counts' => ShowcaseItem::selectRaw('type, COUNT(*) c')->groupBy('type')->pluck('c', 'type'),
        ]);
    }

    public function create(Request $r)
    {
        return $this->form(new ShowcaseItem(['type' => in_array($r->query('type'), array_keys(ShowcaseItem::TYPES), true) ? $r->query('type') : 'reel', 'status' => 'published', 'places' => array_keys(ShowcaseItem::PLACES), 'rating' => 5]));
    }

    public function edit(ShowcaseItem $item)
    {
        return $this->form($item->load('influencer:id,username,name'));
    }

    private function form(ShowcaseItem $i)
    {
        return Inertia::render('Admin/Showcase/Edit', [
            'item' => $i->exists ? ['id' => $i->public_id] + $i->only('type', 'title', 'slug', 'brand_name', 'brand_logo', 'brand_url', 'creator_name', 'city', 'category', 'cover', 'gallery', 'reel_url', 'quote', 'person_name', 'person_role', 'person_photo', 'rating', 'metrics', 'body', 'places', 'is_featured', 'status', 'sort')
                + ['creator_username' => $i->influencer?->username, 'done_on' => $i->done_on?->toDateString(), 'urls' => ['brand_logo' => media_url($i->brand_logo), 'cover' => media_url($i->cover), 'person_photo' => media_url($i->person_photo), 'gallery' => array_map('media_url', (array) $i->gallery)]]
                : $i->only('type', 'status', 'places', 'rating') + ['is_featured' => false, 'metrics' => [], 'gallery' => []],
            'types' => ShowcaseItem::TYPES, 'places' => ShowcaseItem::PLACES,
        ]);
    }

    private function data(Request $r): array
    {
        $d = $r->validate([
            'type' => ['required', Rule::in(array_keys(ShowcaseItem::TYPES))], 'status' => 'required|in:published,draft', 'is_featured' => 'boolean', 'sort' => 'nullable|integer|min:0|max:100000',
            'title' => 'nullable|string|max:160', 'brand_name' => 'nullable|string|max:120', 'brand_logo' => 'nullable|string|max:255', 'brand_url' => 'nullable|url|max:255',
            'creator_name' => 'nullable|string|max:120', 'creator_username' => 'nullable|string|max:40', 'city' => 'nullable|string|max:80', 'category' => 'nullable|string|max:80',
            'cover' => 'nullable|string|max:255', 'gallery' => 'nullable|array|max:12', 'gallery.*' => 'string|max:255', 'reel_url' => 'nullable|url|max:255',
            'quote' => 'nullable|string|max:1500', 'person_name' => 'nullable|string|max:120', 'person_role' => 'nullable|string|max:120', 'person_photo' => 'nullable|string|max:255',
            'rating' => 'nullable|integer|min:1|max:5', 'metrics' => 'nullable|array|max:6', 'metrics.*.label' => 'nullable|string|max:40', 'metrics.*.value' => 'nullable|string|max:20',
            'body' => 'nullable|string|max:60000', 'places' => 'nullable|array', 'places.*' => Rule::in(array_keys(ShowcaseItem::PLACES)), 'done_on' => 'nullable|date',
        ]);
        // What each type needs, in plain words.
        $need = ['reel' => ['reel_url' => 'Add the reel / video link.'], 'review' => ['quote' => 'Write what the client said.', 'person_name' => 'Who said it?'],
            'case_study' => ['title' => 'Give the case study a title.', 'brand_name' => 'Which brand was it for?'], 'brand' => ['brand_name' => 'Brand name is needed.'], 'photo' => ['cover' => 'Choose the photo.']][$d['type']];
        $errors = [];
        foreach ($need as $k => $msg) {
            if (blank($d[$k] ?? null)) {
                $errors[$k] = $msg;
            }
        }
        if ($errors) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }
        $d['influencer_id'] = ! empty($d['creator_username']) ? Influencer::where('username', ltrim($d['creator_username'], '@'))->value('id') : null;
        unset($d['creator_username']);
        $d['metrics'] = array_values(array_filter($d['metrics'] ?? [], fn ($m) => ! empty($m['value'])));
        $d['quote'] = isset($d['quote']) ? \App\Support\Emoji::strip($d['quote']) : null;
        $d['body'] = isset($d['body']) ? \App\Domain\Cms\HtmlSanitizer::clean($d['body']) : null;
        $d['places'] = $d['places'] ?? [];
        $d['sort'] = (int) ($d['sort'] ?? 0);

        return $d;
    }

    public function store(Request $r, Audit $audit)
    {
        $i = ShowcaseItem::create($this->data($r));
        $audit->log('showcase.created', $i);
        app(CmsData::class)->flush();

        return redirect()->route('admin.showcase')->with('success', 'Added to Our work.');
    }

    public function update(Request $r, ShowcaseItem $item, Audit $audit)
    {
        $item->update($this->data($r));
        $audit->log('showcase.updated', $item);
        app(CmsData::class)->flush();

        return redirect()->route('admin.showcase', ['type' => $item->type])->with('success', 'Saved.');
    }

    public function quick(Request $r, ShowcaseItem $item)
    {
        $d = $r->validate(['is_featured' => 'sometimes|boolean', 'status' => 'sometimes|in:published,draft', 'move' => 'sometimes|in:up,down']);
        if (isset($d['move'])) {
            $item->sort = max(0, $item->sort + ($d['move'] === 'up' ? -15 : 15));
            unset($d['move']);
        }
        $item->fill($d)->save();
        app(CmsData::class)->flush();

        return back();
    }

    public function destroy(ShowcaseItem $item, Audit $audit)
    {
        $audit->log('showcase.deleted', $item);
        $item->delete();
        app(CmsData::class)->flush();

        return back()->with('success', 'Removed.');
    }
}
