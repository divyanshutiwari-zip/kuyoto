<?php

namespace App\Domain\Cms;

use App\Models\Page;
use App\Models\PageSection;

/** Turns a CMS page into the props the React section renderers need. Shared by public pages and admin preview. */
class PageRenderer
{
    public function __construct(private readonly CmsData $data) {}

    public function sections(Page $page, array $ctx = [], bool $includeHidden = false): array
    {
        $audience = $ctx['audience'] ?? 'guest';
        $q = $page->sections()->orderBy('sort');
        if (! $includeHidden) {
            $q->live();
        }

        // After login nobody needs the "join" pitch, and a brand does not need creator-only tools (and the reverse).
        $skip = $includeHidden || $audience === 'guest' || ! setting('home.hide_other_audience', true) ? []
            : array_merge(['audience_split', 'cta_banner', 'waitlist_form'], $audience === 'brand' ? ['earning_calculator', 'management_tool'] : []);

        return $q->get()->filter(function (PageSection $s) use ($audience, $includeHidden, $skip) {
            if (in_array($s->type, $skip, true)) {
                return false;
            }
            $a = $s->setting('audience', 'all');

            return $includeHidden || $a === 'all' || $a === $audience;
        })->map(fn (PageSection $s) => [
            'id' => $s->id, 'type' => $s->type,
            'data' => self::urls(SectionRegistry::get($s->type)['fields'] ?? [], rescue(fn () => $this->data->resolve($s, $ctx), fn () => $s->data(), true)),
            'settings' => array_replace(SectionRegistry::settingDefaults(), $s->settings ?? []),
            'hidden' => ! $s->is_visible,
        ])->values()->all();
    }

    /** Stored image paths → public URLs (works for local disk and S3/R2). */
    public static function urls(array $schema, array $data): array
    {
        foreach ($schema as $k => $f) {
            if (! array_key_exists($k, $data)) {
                continue;
            }
            if ($f['type'] === 'image' && is_string($data[$k]) && $data[$k] !== '') {
                $data[$k] = preg_match('#^(https?:)?//|^/#', $data[$k]) ? $data[$k] : media_url($data[$k]);
            } elseif ($f['type'] === 'repeater' && is_array($data[$k])) {
                $data[$k] = array_map(fn ($row) => is_array($row) ? self::urls($f['fields'], $row) : $row, $data[$k]);
            }
        }

        return $data;
    }

    public function faqSchema(array $sections): ?array
    {
        $qa = [];
        foreach ($sections as $s) {
            if ($s['type'] === 'faq') {
                foreach ($s['data']['items'] ?? [] as $i) {
                    if (! empty($i['q']) && ! empty($i['a'])) {
                        $qa[] = ['@type' => 'Question', 'name' => $i['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags((string) $i['a'])]];
                    }
                }
            }
        }

        return $qa ? ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $qa] : null;
    }
}
