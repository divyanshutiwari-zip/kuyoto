<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Cms\SectionRegistry;
use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/** Header, footer columns, mobile tab bar, app sidebars — all menus are data. */
class MenuController extends Controller
{
    public const LOCATIONS = ['header' => 'Header', 'header_cta' => 'Header buttons', 'footer_1' => 'Footer column 1', 'footer_2' => 'Footer column 2', 'footer_3' => 'Footer column 3',
        'footer_legal' => 'Footer legal row', 'mobile_tabs' => 'Mobile bottom tabs (public)', 'brand_sidebar' => 'Brand app extra links', 'creator_sidebar' => 'Creator app extra links'];

    public function index()
    {
        $menus = Menu::with(['items' => fn ($q) => $q->orderBy('sort')])->get()->keyBy('location');

        return Inertia::render('Admin/Cms/Menus', [
            'locations' => self::LOCATIONS,
            'menus' => collect(self::LOCATIONS)->map(fn ($label, $loc) => ['location' => $loc, 'label' => $label, 'id' => $menus[$loc]->id ?? null, 'name' => $menus[$loc]->name ?? $label,
                'title' => $menus[$loc]->title ?? ['en' => ''], 'items' => ($menus[$loc]->items ?? collect())->map(fn ($i) => $i->only('id', 'parent_id', 'label', 'url', 'icon', 'badge', 'new_tab', 'is_visible', 'sort'))->values()])->values(),
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['location' => 'required|in:'.implode(',', array_keys(self::LOCATIONS))]);
        $m = Menu::firstOrCreate(['location' => $d['location']], ['name' => self::LOCATIONS[$d['location']], 'title' => ['en' => self::LOCATIONS[$d['location']]]]);

        return $this->ok('Menu ready.', ['id' => $m->id]);
    }

    public function update(Request $r, Menu $menu)
    {
        $d = $r->validate(['title' => 'nullable|array', 'title.*' => 'nullable|string|max:80', 'items' => 'present|array|max:60',
            'items.*.id' => 'nullable|integer', 'items.*.parent_index' => 'nullable|integer', 'items.*.label' => 'required|array', 'items.*.label.en' => 'required|string|max:60', 'items.*.label.*' => 'nullable|string|max:60',
            'items.*.url' => 'required|string|max:255', 'items.*.icon' => 'nullable|string|max:40', 'items.*.badge' => 'nullable|string|max:20', 'items.*.new_tab' => 'boolean', 'items.*.is_visible' => 'boolean']);
        DB::transaction(function () use ($menu, $d) {
            $menu->update(['title' => array_filter($d['title'] ?? [])]);
            $menu->items()->delete();
            $ids = [];
            foreach (array_values($d['items']) as $i => $it) {
                $url = SectionRegistry::url($it['url']);
                $row = MenuItem::create(['menu_id' => $menu->id, 'parent_id' => isset($it['parent_index']) ? ($ids[$it['parent_index']] ?? null) : null, 'label' => array_filter($it['label']),
                    'url' => $url !== '' ? $url : '/', 'icon' => $it['icon'] ?? null, 'badge' => $it['badge'] ?? null, 'new_tab' => (bool) ($it['new_tab'] ?? false), 'is_visible' => (bool) ($it['is_visible'] ?? true), 'sort' => $i]);
                $ids[$i] = $row->id;
            }
        });
        Cache::increment('cms.version');

        return $this->ok('Menu saved.');
    }
}
