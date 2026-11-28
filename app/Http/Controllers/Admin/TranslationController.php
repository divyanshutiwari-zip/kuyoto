<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Translation;
use App\Support\Translations;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;

/** Every UI string (buttons, labels, errors) editable per language; overrides live in DB, files stay as defaults. */
class TranslationController extends Controller
{
    public function index(Request $r, Translations $t)
    {
        $locale = array_key_exists($r->query('locale'), config('kuyoto.locales')) ? $r->query('locale') : 'hi';
        $en = Arr::dot($t->file('en'));
        $file = Arr::dot($t->file($locale));
        $dbEn = Translation::where('group', 'ui')->where('locale', 'en')->pluck('value', 'key');
        $db = Translation::where('group', 'ui')->where('locale', $locale)->pluck('value', 'key');
        $q = mb_strtolower(trim((string) $r->query('q')));
        $only = $r->query('only');
        $rows = collect($en)->map(fn ($v, $k) => ['key' => $k, 'en' => $dbEn[$k] ?? $v, 'default' => $file[$k] ?? '', 'value' => $db[$k] ?? '', 'overridden' => isset($db[$k])])
            ->filter(fn ($row) => $q === '' || str_contains(mb_strtolower($row['key'].' '.$row['en'].' '.$row['value'].' '.$row['default']), $q))
            ->filter(fn ($row) => $only !== 'missing' || ($row['value'] === '' && $row['default'] === ''))
            ->values();

        $enabled = (array) setting('i18n.enabled_locales', ['en', 'hi']);
        $langs = collect(config('kuyoto.locales'))->map(fn ($name, $code) => ['code' => $code, 'name' => $name, 'enabled' => in_array($code, $enabled, true),
            'builtin' => is_file(lang_path("$code/ui.php")), 'custom' => array_key_exists($code, (array) setting('i18n.custom_languages', []))])->values();

        return Inertia::render('Admin/Translations', ['languages' => $langs, 'locale' => $locale, 'locales' => config('kuyoto.locales'), 'rows' => $rows->forPage((int) $r->query('page', 1), 100)->values(),
            'total' => $rows->count(), 'page' => (int) $r->query('page', 1), 'missing' => count($t->missing($locale)), 'filters' => $r->only('q', 'only')]);
    }

    public function update(Request $r, Translations $t)
    {
        $d = $r->validate(['locale' => 'required|in:'.implode(',', array_keys(config('kuyoto.locales'))), 'values' => 'required|array', 'values.*' => 'nullable|string|max:2000']);
        foreach ($d['values'] as $key => $value) {
            if (! preg_match('/^[a-z0-9_.\-]+$/i', (string) $key)) {
                continue;
            }
            $value === null || $value === ''
                ? Translation::where(['locale' => $d['locale'], 'group' => 'ui', 'key' => $key])->delete()
                : Translation::updateOrCreate(['locale' => $d['locale'], 'group' => 'ui', 'key' => $key], ['value' => strip_tags($value)]);
        }
        $t->flush();

        return $this->ok('Translations saved.');
    }

    /** Add a new language (e.g. "pa" Punjabi). Untranslated text shows in English until filled in. */
    public function addLanguage(Request $r)
    {
        $d = $r->validate(['code' => ['required', 'regex:/^[a-z]{2,4}$/'], 'name' => 'required|string|max:40']);
        $custom = (array) setting('i18n.custom_languages', []);
        $custom[$d['code']] = strip_tags($d['name']);
        $this->saveSetting('custom_languages', $custom, 'json', 'Extra languages (added from Translations)');

        return back()->with('success', "{$d['name']} added. Translate it below, then switch it on.");
    }

    /** Show / hide a language in the website's language menu. */
    public function toggleLanguage(Request $r)
    {
        $d = $r->validate(['code' => 'required|string|max:4', 'on' => 'required|boolean']);
        abort_unless(array_key_exists($d['code'], config('kuyoto.locales')), 404);
        $list = (array) setting('i18n.enabled_locales', ['en', 'hi']);
        $list = $d['on'] ? array_values(array_unique([...$list, $d['code']])) : array_values(array_diff($list, [$d['code']]));
        if (! in_array('en', $list, true)) {
            array_unshift($list, 'en');
        }
        $this->saveSetting('enabled_locales', $list, 'list', 'Languages shown on the site');

        return back()->with('success', 'Language menu updated.');
    }

    /** Download all strings of a language as JSON (give it to a translator, or edit in any tool). */
    public function export(Request $r, Translations $t)
    {
        $locale = (string) $r->query('locale', 'hi');
        abort_unless(array_key_exists($locale, config('kuyoto.locales')), 404);
        $en = $t->for('en');
        $mine = $locale === 'en' ? $en : array_intersect_key($t->for($locale), $en);
        $out = [];
        foreach ($en as $k => $v) {
            $out[$k] = ($locale !== 'en' && ($mine[$k] ?? $v) === $v) ? '' : ($mine[$k] ?? '');
        }

        return response()->streamDownload(fn () => print(json_encode(['_language' => $locale, '_english' => $locale === 'en' ? null : $en, 'strings' => $out], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)),
            "kuyoto-$locale.json", ['Content-Type' => 'application/json']);
    }

    /** Upload a translated JSON (same format as export, or a flat {"key": "text"} object). */
    public function import(Request $r, Translations $t)
    {
        $d = $r->validate(['locale' => 'required|string|max:4', 'file' => 'required|file|max:4096']);
        abort_unless(array_key_exists($d['locale'], config('kuyoto.locales')), 404);
        $json = json_decode((string) file_get_contents($r->file('file')->getRealPath()), true);
        if (! is_array($json)) {
            return back()->withErrors(['file' => 'Not a valid JSON file.']);
        }
        $strings = isset($json['strings']) && is_array($json['strings']) ? $json['strings'] : $json;
        $known = $t->for('en');
        $n = 0;
        foreach ($strings as $key => $value) {
            if (! is_string($value) || trim($value) === '' || ! isset($known[$key]) || ! preg_match('/^[a-z0-9_.\-]+$/i', (string) $key)) {
                continue;
            }
            Translation::updateOrCreate(['locale' => $d['locale'], 'group' => 'ui', 'key' => $key], ['value' => strip_tags(mb_substr($value, 0, 2000))]);
            $n++;
        }
        $t->flush();

        return back()->with('success', "$n strings imported.");
    }

    private function saveSetting(string $key, mixed $value, string $type, string $label): void
    {
        $row = \App\Models\Setting::firstOrNew(['group' => 'i18n', 'key' => $key]);
        $row->fill(['type' => $type, 'label' => $row->label ?: $label]);
        $row->value = \App\Domain\Settings\SettingCaster::store($value, $type);
        $row->save();
        app(\App\Domain\Settings\Settings::class)->flush();
        app(Translations::class)->flush();
    }
}
