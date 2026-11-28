<?php

namespace App\Models\Concerns;

use App\Domain\Cms\SectionRegistry;
use Illuminate\Database\Eloquent\Builder;

trait PageSectionLogic
{
    public function scopeLive(Builder $q): Builder
    {
        return $q->where('is_visible', true)
            ->where(fn ($w) => $w->whereNull('visible_from')->orWhere('visible_from', '<=', now()))
            ->where(fn ($w) => $w->whereNull('visible_until')->orWhere('visible_until', '>=', now()));
    }

    /** Values for a locale; untranslated text falls back to English (deep, row-wise). */
    public function data(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $base = array_replace(SectionRegistry::defaults($this->type), $this->content['en'] ?? []);
        if ($locale === 'hing') {
            // Hinglish: built-in Hinglish copy for untouched English defaults, then the owner's own Hinglish text on top.
            return SectionRegistry::mergeLocale(\App\Domain\Cms\Hinglish::apply($base), $this->content['hing'] ?? []);
        }

        return $locale === 'en' ? $base : SectionRegistry::mergeLocale($base, $this->content[$locale] ?? []);
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return array_replace(SectionRegistry::settingDefaults(), $this->settings ?? [])[$key] ?? $default;
    }
}
