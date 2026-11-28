<?php

namespace App\Support;

use App\Models\Translation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/** UI strings for React: lang/{locale}/ui.php + DB overrides (Superadmin → Translations), English fallback. */
class Translations
{
    public function for(string $locale): array
    {
        return Cache::remember("ui.t.$locale.v".Cache::get('translations.version', 1), 3600, function () use ($locale) {
            $en = Arr::dot($this->file('en'));
            $loc = $locale === 'en' ? [] : Arr::dot($this->file($locale));
            $db = Schema::hasTable('translations') ? Translation::where('group', 'ui')->whereIn('locale', array_unique(['en', $locale]))->get() : collect();
            foreach ($db->where('locale', 'en') as $r) {
                $en[$r->key] = $r->value;
            }
            foreach ($db->where('locale', $locale) as $r) {
                $loc[$r->key] = $r->value;
            }

            return array_merge($en, array_filter($loc, fn ($v) => $v !== '' && $v !== null));
        });
    }

    public function file(string $locale): array
    {
        $p = lang_path("$locale/ui.php");

        return is_file($p) ? (array) require $p : [];
    }

    public function missing(string $locale): array
    {
        $en = $this->for('en');
        $loc = Arr::dot($this->file($locale));
        $db = Translation::where('group', 'ui')->where('locale', $locale)->pluck('value', 'key')->all();

        return array_values(array_diff(array_keys($en), array_keys(array_filter($loc + $db))));
    }

    public function flush(): void
    {
        Cache::forever('translations.version', (int) Cache::get('translations.version', 1) + 1);
    }
}
