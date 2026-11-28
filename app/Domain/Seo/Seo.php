<?php

namespace App\Domain\Seo;

use App\Models\Page;

/** Per-request head meta + JSON-LD, shared to the Inertia root view (SSR-safe). */
class Seo
{
    private array $meta = [];

    private array $schemas = [];

    public function set(array $m): self
    {
        $this->meta = array_merge($this->meta, array_filter($m, fn ($v) => $v !== null && $v !== ''));

        return $this;
    }

    public function schema(array $s): self
    {
        $this->schemas[] = $s;

        return $this;
    }

    public function forPage(Page $p): self
    {
        $s = $p->seoFor();

        return $this->set(['title' => $s?->title ?: $p->t('title'), 'description' => $s?->description, 'canonical' => $s?->canonical ?: $p->url(),
            'og_image' => $s?->og_image ? media_url($s->og_image) : null, 'noindex' => (bool) $s?->noindex, 'schema_json' => $s?->schema_json]);
    }

    public function title(): string
    {
        $site = (string) setting('site.name', 'Kuyoto');
        $t = $this->meta['title'] ?? (string) setting('site.tagline', $site);

        return str_contains($t, $site) ? $t : str_replace(['{title}', '{site}'], [$t, $site], (string) setting('seo.title_template', '{title} | {site}'));
    }

    public function toArray(): array
    {
        $site = (string) setting('site.name', 'Kuyoto');
        $schemas = array_merge([
            ['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $site, 'url' => url('/'), 'logo' => asset('brand/kuyoto-logo-light-bg.svg'), 'sameAs' => array_values(array_filter((array) setting('site.social_links', [])))],
            ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $site, 'url' => url('/'), 'potentialAction' => ['@type' => 'SearchAction', 'target' => url('/creators').'?q={q}', 'query-input' => 'required name=q']],
        ], $this->schemas);
        if (! empty($this->meta['schema_json']) && is_array($j = json_decode($this->meta['schema_json'], true))) {
            $schemas[] = $j;
        }

        return ['title' => $this->title(), 'description' => $this->meta['description'] ?? (string) setting('seo.default_description', ''), 'canonical' => $this->meta['canonical'] ?? url()->current(),
            'og_image' => $this->meta['og_image'] ?? media_url((string) setting('seo.default_og_image', 'brand/android-chrome-512.png')), 'noindex' => (bool) ($this->meta['noindex'] ?? false), 'schemas' => $schemas];
    }

    public function score(Page $p, string $locale = 'en'): array
    {
        $s = $p->seoFor($locale);
        $body = '';
        $h1 = '';
        $imgs = $alts = 0;
        $faq = false;
        foreach ($p->sections as $sec) {
            $d = $sec->data($locale);
            if ($h1 === '' && ! empty($d['title'])) {
                $h1 = trim($d['title'].' '.($d['highlight'] ?? ''));
            }
            array_walk_recursive($d, function ($v, $k) use (&$body, &$imgs, &$alts) {
                if (is_string($v) && ! preg_match('#^(/|https?://|images/|[a-z0-9_\-/]+\.(webp|png|jpg|svg))#i', $v) && ! in_array($k, ['style', 'url', 'type', 'source', 'layout', 'tone', 'icon', 'size'], true)) {
                    $body .= ' '.$v;
                }
                if (in_array($k, ['image', 'thumbnail', 'avatar', 'cover'], true) && $v) {
                    $imgs++;
                }
                if (in_array($k, ['alt', 'image_alt'], true) && $v) {
                    $alts++;
                }
            });
            $faq = $faq || $sec->type === 'faq';
        }

        return (new SeoScorer)->score(['title' => $s?->title ?: $p->t('title', $locale), 'description' => $s?->description, 'h1' => $h1, 'body' => $body, 'keyword' => $s?->keyword,
            'canonical' => $s?->canonical ?: $p->url(), 'og_image' => $s?->og_image, 'images_total' => $imgs, 'images_with_alt' => min($alts, $imgs), 'noindex' => (bool) $s?->noindex, 'has_schema' => $faq || ! empty($s?->schema_json)]);
    }
}
