<?php

namespace App\Domain\Seo;

/** On-page SEO score 0–100 with Hinglish fix tips. */
final class SeoScorer
{
    public function score(array $p): array
    {
        $title = trim((string) ($p['title'] ?? ''));
        $desc = trim((string) ($p['description'] ?? ''));
        $h1 = trim((string) ($p['h1'] ?? ''));
        $body = trim(strip_tags((string) ($p['body'] ?? '')));
        $kw = mb_strtolower(trim((string) ($p['keyword'] ?? '')));
        $words = $body === '' ? 0 : count(preg_split('/\s+/u', $body));
        $imgs = (int) ($p['images_total'] ?? 0);
        $alts = (int) ($p['images_with_alt'] ?? 0);
        $checks = [
            ['key' => 'title_length', 'ok' => mb_strlen($title) >= 30 && mb_strlen($title) <= 60, 'weight' => 15, 'tip' => 'Meta title 30–60 characters ka rakho.'],
            ['key' => 'description_length', 'ok' => mb_strlen($desc) >= 70 && mb_strlen($desc) <= 160, 'weight' => 15, 'tip' => 'Meta description 70–160 characters ka rakho.'],
            ['key' => 'h1', 'ok' => $h1 !== '', 'weight' => 10, 'tip' => 'Page par ek clear H1 heading ho.'],
            ['key' => 'content', 'ok' => $words >= 250, 'weight' => 15, 'tip' => 'Kam se kam 250 words ka useful content.'],
            ['key' => 'keyword_title', 'ok' => $kw !== '' && str_contains(mb_strtolower($title), $kw), 'weight' => 10, 'tip' => 'Focus keyword title me daalo.'],
            ['key' => 'keyword_h1', 'ok' => $kw !== '' && str_contains(mb_strtolower($h1), $kw), 'weight' => 5, 'tip' => 'Focus keyword H1 me daalo.'],
            ['key' => 'alts', 'ok' => $imgs === 0 || $alts >= $imgs, 'weight' => 10, 'tip' => 'Har image ka alt text bharo.'],
            ['key' => 'og', 'ok' => ! empty($p['og_image']), 'weight' => 5, 'tip' => 'Social share (OG) image set karo.'],
            ['key' => 'canonical', 'ok' => ! empty($p['canonical']), 'weight' => 5, 'tip' => 'Canonical URL set ho.'],
            ['key' => 'schema', 'ok' => ! empty($p['has_schema']), 'weight' => 5, 'tip' => 'JSON-LD schema (FAQ / Breadcrumb) add karo.'],
            ['key' => 'indexable', 'ok' => empty($p['noindex']), 'weight' => 5, 'tip' => 'Page noindex hai — rank karwana ho to index on karo.'],
        ];
        $total = array_sum(array_column($checks, 'weight'));
        $got = array_sum(array_map(fn ($c) => $c['ok'] ? $c['weight'] : 0, $checks));

        return ['score' => (int) round($got / $total * 100), 'checks' => $checks];
    }
}
