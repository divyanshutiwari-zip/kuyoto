<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Settings\Settings;
use App\Domain\Verification\VerificationRules;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\SettingHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Every business value: grouped, typed, searchable, history + one-click rollback. */
class SettingsController extends Controller
{
    public const GROUPS = [
        'site' => ['Site & contact', 'fa-globe'], 'appearance' => ['Branding', 'fa-palette'], 'commerce' => ['Commission & fees', 'fa-percent'], 'booking' => ['Booking rules', 'fa-calendar-check'],
        'payments' => ['Payments & payouts', 'fa-indian-rupee-sign'], 'invoice' => ['GST & invoices', 'fa-file-invoice'], 'trust' => ['Trust & moderation', 'fa-shield-halved'],
        'discovery' => ['Search & directory', 'fa-magnifying-glass'], 'calculator' => ['Earning calculator', 'fa-calculator'], 'growth' => ['Referrals & growth', 'fa-arrow-trend-up'],
        'waitlist' => ['Waitlist', 'fa-rocket'], 'ads' => ['Ads', 'fa-rectangle-ad'], 'media' => ['Uploads', 'fa-image'], 'notify' => ['Notifications', 'fa-bell'],
        'seo' => ['SEO & tracking', 'fa-chart-simple'], 'blog' => ['Blog', 'fa-newspaper'], 'ui' => ['Look & feel', 'fa-wand-magic-sparkles'], 'work' => ['Our work', 'fa-clapperboard'], 'announce' => ['App announcement', 'fa-bullhorn'], 'maintenance' => ['Site Doctor & updates', 'fa-stethoscope'], 'i18n' => ['Languages', 'fa-language'], 'ai' => ['AI', 'fa-wand-magic-sparkles'], 'security' => ['Security & limits', 'fa-lock'],
        'addons' => ['Add-on features', 'fa-puzzle-piece'], 'home' => ['Logged-in home', 'fa-house-user'], 'api' => ['Mobile app & API', 'fa-mobile-screen'],
        'auth' => ['Login & sign-up', 'fa-right-to-bracket'], 'protect' => ['Copy & inspect protection', 'fa-user-lock'], 'push' => ['Browser notifications', 'fa-bell'], 'performance' => ['Speed & load', 'fa-gauge-high'], 'geo' => ['Cities & location', 'fa-location-crosshairs'], 'pricing' => ['Pricing algorithm', 'fa-tags'], 'int' => ['Integration keys (raw)', 'fa-plug'],
        'admin' => ['Admin panel', 'fa-user-shield'], 'cms' => ['CMS', 'fa-layer-group'], 'legal' => ['Legal', 'fa-scale-balanced'],
    ];

    public function __construct(private readonly Settings $settings) {}

    public function index(Request $r, ?string $group = null)
    {
        $groups = Setting::query()->whereNotIn('group', ['features', 'verification'])->select('group')->distinct()->pluck('group');
        $group = $group && $groups->contains($group) ? $group : ($groups->first() ?? 'site');
        $rows = Setting::where('group', $group)->orderBy('sort')->orderBy('id')->get();

        return Inertia::render('Admin/Settings/Index', [
            'group' => $group,
            'groups' => $groups->map(fn ($g) => ['key' => $g, 'label' => self::GROUPS[$g][0] ?? ucfirst($g), 'icon' => self::GROUPS[$g][1] ?? 'fa-sliders'])->sortBy(fn ($g) => array_search($g['key'], array_keys(self::GROUPS), true) ?? 99)->values(),
            'settings' => $rows->map(fn (Setting $s) => ['id' => $s->id, 'key' => $s->key, 'label' => $s->label, 'help' => $s->help, 'type' => $s->type, 'options' => $s->optionList(),
                'value' => match ($s->type) { 'money' => round(((int) $s->typedValue()) / 100, 2), 'json', 'matrix' => json_encode($s->typedValue(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 'image' => ['path' => $s->value, 'url' => media_url($s->value)], 'secret' => '', default => $s->typedValue() }, 'has_value' => $s->type === 'secret' ? $s->value !== null && $s->value !== '' : null]),
            'canEdit' => $r->user('admin')->allows('settings.edit'),
        ]);
    }

    public function update(Request $r, string $group)
    {
        $rows = Setting::where('group', $group)->get()->keyBy('key');
        abort_if($rows->isEmpty(), 404);
        $values = (array) $r->input('values', []);
        $errors = [];
        $changed = 0;
        foreach ($values as $key => $v) {
            $s = $rows[$key] ?? null;
            if (! $s) {
                continue;
            }
            if ($s->type === 'secret' && ($v === null || $v === '')) {
                continue; // blank = keep the saved secret
            }
            try {
                $v = $this->coerce($s, $v);
            } catch (\InvalidArgumentException $e) {
                $errors["values.$key"] = $e->getMessage();

                continue;
            }
            $changed += (int) $this->settings->set($group.'.'.$key, $v, $r->user('admin'));
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        Cache::increment('cms.version');

        return $this->ok($changed ? "$changed setting(s) saved." : 'Nothing changed.');
    }

    private function coerce(Setting $s, mixed $v): mixed
    {
        $opts = $s->optionList();

        return match ($s->type) {
            'int' => is_numeric($v) ? (int) $v : throw new \InvalidArgumentException('Number required.'),
            'money' => is_numeric($v) && $v >= 0 ? (int) round(((float) $v) * 100) : throw new \InvalidArgumentException('Amount in ₹ required.'),
            'percent' => is_numeric($v) && $v >= 0 && $v <= 100 ? (float) $v : throw new \InvalidArgumentException('0–100 required.'),
            'float' => is_numeric($v) ? (float) $v : throw new \InvalidArgumentException('Number required.'),
            'bool' => filter_var($v, FILTER_VALIDATE_BOOL),
            'select' => array_key_exists((string) $v, $opts) || in_array($v, $opts, true) ? (string) $v : throw new \InvalidArgumentException('Pick an option.'),
            'json', 'matrix' => is_array($v) ? $v : ((json_decode((string) $v, true) !== null || trim((string) $v) === 'null') ? (string) $v : throw new \InvalidArgumentException('Invalid JSON.')),
            'list' => $v,
            'email' => $v === null || $v === '' || filter_var($v, FILTER_VALIDATE_EMAIL) ? (string) $v : throw new \InvalidArgumentException('Valid email required.'),
            'url' => $v === null || $v === '' || filter_var($v, FILTER_VALIDATE_URL) ? (string) $v : throw new \InvalidArgumentException('Valid URL required.'),
            'color' => preg_match('/^#[0-9a-f]{6}$/i', (string) $v) ? (string) $v : throw new \InvalidArgumentException('Hex colour like #5BE584.'),
            'image' => is_array($v) ? (string) ($v['path'] ?? '') : (string) $v,
            'html', 'code' => mb_strlen((string) $v) <= 50000 ? (string) $v : throw new \InvalidArgumentException('Too long.'),
            default => mb_strlen((string) $v) <= 5000 ? trim((string) $v) : throw new \InvalidArgumentException('Too long.'),
        };
    }

    public function history(Request $r)
    {
        return Inertia::render('Admin/Settings/History', ['items' => SettingHistory::with('setting:id,group,key,label')->latest('created_at')->paginate(40)
            ->through(fn ($h) => ['id' => $h->id, 'key' => $h->setting ? $h->setting->group.'.'.$h->setting->key : '?', 'label' => $h->setting?->label, 'old' => $h->old_value, 'new' => $h->new_value,
                'admin' => $h->admin_id ? \App\Models\Admin::find($h->admin_id)?->name : null, 'at' => $h->created_at?->toDayDateTimeString()])]);
    }

    public function rollback(Request $r, SettingHistory $history)
    {
        $this->settings->rollback($history, $r->user('admin'));

        return $this->ok('Rolled back.');
    }

    // ---------- Feature flags ----------

    public function flags(Request $r)
    {
        return Inertia::render('Admin/Settings/Flags', [
            'flags' => Setting::where('group', 'features')->orderBy('sort')->get()->map(fn ($s) => ['key' => $s->key, 'label' => $s->label, 'help' => $s->help, 'value' => $s->typedValue()]),
            'plans' => Plan::orderBy('sort')->get()->map(fn ($p) => ['value' => $p->slug, 'label' => $p->t('name').' ('.$p->audience.')']),
            'cities' => Location::whereIn('type', ['city', 'town'])->where('is_approved', true)->orderByDesc('creators_count')->limit(300)->get(['id', 'name'])->map(fn ($c) => ['value' => $c->id, 'label' => $c->name]),
            'canEdit' => $r->user('admin')->allows('settings.edit'),
        ]);
    }

    public function updateFlags(Request $r)
    {
        $d = $r->validate(['flags' => 'required|array', 'flags.*.enabled' => 'boolean', 'flags.*.plans' => 'nullable|array', 'flags.*.cities' => 'nullable|array', 'flags.*.users' => 'nullable|array',
            'flags.*.starts_at' => 'nullable|date', 'flags.*.ends_at' => 'nullable|date']);
        $known = Setting::where('group', 'features')->pluck('key')->all();
        foreach ($d['flags'] as $key => $f) {
            if (! in_array($key, $known, true)) {
                continue;
            }
            $scoped = array_filter(['plans' => array_values($f['plans'] ?? []), 'cities' => array_map('intval', $f['cities'] ?? []), 'users' => array_values($f['users'] ?? []),
                'starts_at' => $f['starts_at'] ?? null, 'ends_at' => $f['ends_at'] ?? null]);
            $value = $scoped ? ['enabled' => (bool) ($f['enabled'] ?? false)] + $scoped : (bool) ($f['enabled'] ?? false);
            $this->settings->set('features.'.$key, $value, $r->user('admin'));
        }

        return $this->ok('Feature flags saved.');
    }

    // ---------- Verification matrix (D2) ----------

    public function matrix(Request $r)
    {
        return Inertia::render('Admin/Settings/VerificationMatrix', ['features' => VerificationRules::FEATURES, 'types' => VerificationRules::TYPES,
            'matrix' => (array) setting('verification.matrix', []), 'canEdit' => $r->user('admin')->allows('settings.edit')]);
    }

    public function updateMatrix(Request $r)
    {
        $d = $r->validate(['matrix' => 'present|array']);
        $out = [];
        foreach (VerificationRules::FEATURES as $aud => $features) {
            foreach (array_keys($features) as $f) {
                $out[$aud][$f] = array_values(array_intersect((array) ($d['matrix'][$aud][$f] ?? []), array_keys(VerificationRules::TYPES)));
            }
        }
        $this->settings->set('verification.matrix', $out, $r->user('admin'));

        return $this->ok('Verification rules saved. They apply instantly.');
    }
}
