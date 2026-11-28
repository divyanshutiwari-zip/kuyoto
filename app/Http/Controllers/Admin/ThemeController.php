<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Theme\ThemeManager;
use App\Http\Controllers\Controller;
use App\Models\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** 10 themes (light + dark tokens each), live preview, seasonal schedule, one-click activate. */
class ThemeController extends Controller
{
    public const COLOR_TOKENS = ['bg', 'bg-elevated', 'surface', 'surface-2', 'border', 'border-strong', 'text', 'text-muted', 'text-inverse', 'brand', 'brand-hover', 'brand-text', 'on-brand', 'accent', 'pop', 'success', 'warning', 'danger', 'info'];

    public const SHARED_TOKENS = ['font-display', 'font-body', 'font-hindi', 'font-mono', 'radius-xs', 'radius-sm', 'radius-md', 'radius-lg', 'radius-xl', 'shadow-sm', 'shadow-md', 'shadow-lg', 'glow'];

    public function __construct(private readonly ThemeManager $themes, private readonly Audit $audit) {}

    public function index()
    {
        return Inertia::render('Admin/Themes/Index', ['themes' => Theme::orderBy('scope')->orderByDesc('is_active')->orderBy('name')->get()
            ->map(fn ($t) => [...$t->only('id', 'name', 'slug', 'scope', 'is_active', 'default_mode', 'tokens_light', 'tokens_dark'), 'starts_at' => $t->starts_at?->toDateString(), 'ends_at' => $t->ends_at?->toDateString()]),
            'live' => ['website' => $this->themes->active('website')?->id, 'panel' => $this->themes->active('panel')?->id]]);
    }

    public function edit(Theme $theme)
    {
        return Inertia::render('Admin/Themes/Edit', ['theme' => [...$theme->only('id', 'name', 'slug', 'scope', 'is_active', 'default_mode', 'tokens_light', 'tokens_dark', 'tokens_shared'),
            'starts_at' => $theme->starts_at?->format('Y-m-d\TH:i'), 'ends_at' => $theme->ends_at?->format('Y-m-d\TH:i')], 'colorTokens' => self::COLOR_TOKENS, 'sharedTokens' => self::SHARED_TOKENS]);
    }

    public function update(Request $r, Theme $theme)
    {
        $hex = 'nullable|regex:/^#[0-9a-fA-F]{6}$/';
        $rules = ['name' => 'required|string|max:60', 'default_mode' => 'required|in:dark,light,system', 'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date|after:starts_at', 'tokens_shared' => 'nullable|array', 'tokens_shared.*' => 'nullable|string|max:200'];
        foreach (self::COLOR_TOKENS as $t) {
            $rules["tokens_light.$t"] = $hex;
            $rules["tokens_dark.$t"] = $hex;
        }
        $d = $r->validate($rules);
        $before = $theme->only('tokens_light', 'tokens_dark', 'tokens_shared');
        $clean = fn ($arr, $keys) => array_filter(array_intersect_key((array) $arr, array_flip($keys)), fn ($v) => $v !== null && $v !== '');
        $theme->update(['name' => $d['name'], 'default_mode' => $d['default_mode'], 'starts_at' => $d['starts_at'] ?? null, 'ends_at' => $d['ends_at'] ?? null,
            'tokens_light' => $clean($d['tokens_light'] ?? [], self::COLOR_TOKENS), 'tokens_dark' => $clean($d['tokens_dark'] ?? [], self::COLOR_TOKENS),
            'tokens_shared' => array_map(fn ($v) => preg_replace('/[;{}<>]/', '', (string) $v), $clean($d['tokens_shared'] ?? [], self::SHARED_TOKENS))]);
        $this->themes->flush();
        $this->audit->log('theme.updated', $theme, $before, $theme->only('tokens_light', 'tokens_dark', 'tokens_shared'));

        return $this->ok('Theme saved.');
    }

    public function activate(Theme $theme)
    {
        Theme::where('scope', $theme->scope)->update(['is_active' => false]);
        $theme->update(['is_active' => true]);
        $this->themes->flush();
        $this->audit->log('theme.activated', $theme);

        return $this->ok($theme->name.' is now live.');
    }

    public function duplicate(Theme $theme)
    {
        $copy = $theme->replicate(['is_active']);
        $copy->name = $theme->name.' copy';
        $copy->slug = $theme->slug.'-'.Str::lower(Str::random(4));
        $copy->is_active = false;
        $copy->starts_at = null;
        $copy->ends_at = null;
        $copy->save();

        return redirect()->route('admin.themes.edit', $copy)->with('success', 'Duplicated.');
    }
}
