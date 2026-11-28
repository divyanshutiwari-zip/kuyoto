<?php

namespace App\Domain\Cms;

use App\Models\ShowcaseItem;
use Illuminate\Support\Facades\Cache;

/** Reads Kuyoto's own proof (reels, reviews, case studies, client brands, photos) for pages, sections and login. Cached with the CMS version. */
class Showcase
{
    public function __construct(private readonly CmsData $cms) {}

    public function items(string $place, array $types, int $limit = 12, bool $featuredOnly = false): array
    {
        $key = $this->cms->key('sc.'.$place.'.'.implode('-', $types).'.'.$limit.'.'.(int) $featuredOnly);

        return Cache::remember($key, 300, fn () => ShowcaseItem::live()->when($place !== '', fn ($q) => $q->for($place))->whereIn('type', $types)->when($featuredOnly, fn ($q) => $q->where('is_featured', true))
            ->with('influencer:id,name,username,face_photo_path')->orderByDesc('is_featured')->orderBy('sort')->latest('id')->limit($limit)->get()->map->card()->all());
    }

    /** Everything the login / register side panel needs (only what the owner placed on "login"). */
    public function forLogin(): array
    {
        return ['brands' => $this->items('login', ['brand'], 12), 'proof' => $this->items('login', ['review', 'reel', 'case_study'], 3)];
    }

    public function counts(): array
    {
        return Cache::remember($this->cms->key('sc.counts'), 300, fn () => ShowcaseItem::live()->selectRaw('type, COUNT(*) c')->groupBy('type')->pluck('c', 'type')->all());
    }
}
