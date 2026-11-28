<?php

namespace App\Models\Concerns;

use App\Models\SeoMeta;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait PageLogic
{
    use TranslatableLogic;

    public function seo(): MorphMany
    {
        return $this->morphMany(SeoMeta::class, 'seoable');
    }

    public function seoFor(?string $locale = null): ?SeoMeta
    {
        $locale ??= app()->getLocale();
        $all = $this->relationLoaded('seo') ? $this->seo : $this->seo()->get();

        return $all->firstWhere('locale', $locale) ?? $all->firstWhere('locale', 'en');
    }

    public function url(): string
    {
        return $this->slug === 'home' ? url('/') : url('/'.$this->slug);
    }

    /** Snapshot for revision history / restore. */
    public function snapshot(): array
    {
        return ['title' => $this->title, 'status' => $this->status, 'sections' => $this->sections()->get(['type', 'label', 'content', 'settings', 'sort', 'is_visible', 'visible_from', 'visible_until'])->toArray()];
    }
}
