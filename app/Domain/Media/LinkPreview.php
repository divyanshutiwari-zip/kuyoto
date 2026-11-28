<?php

namespace App\Domain\Media;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Fetches thumbnail for reel/post links (YouTube via image CDN, others via oEmbed/OpenGraph). */
class LinkPreview
{
    public const ALLOWED = '#^https://(www\.|m\.)?(instagram\.com|youtube\.com|youtu\.be|sharechat\.com|mojapp\.in|linkedin\.com|facebook\.com|x\.com|twitter\.com)/#i';

    public function platform(string $url): ?string
    {
        return match (true) {
            (bool) preg_match('#instagram\.com#i', $url) => 'instagram',
            (bool) preg_match('#youtu(\.be|be\.com)#i', $url) => 'youtube',
            (bool) preg_match('#sharechat\.com#i', $url) => 'sharechat',
            (bool) preg_match('#mojapp\.in#i', $url) => 'moj',
            (bool) preg_match('#linkedin\.com#i', $url) => 'linkedin',
            (bool) preg_match('#facebook\.com#i', $url) => 'facebook',
            (bool) preg_match('#(x|twitter)\.com#i', $url) => 'x',
            default => null,
        };
    }

    public function thumbnail(string $url): ?string
    {
        if (preg_match('#(?:youtu\.be/|v=|shorts/|embed/)([A-Za-z0-9_-]{11})#', $url, $m)) {
            return "https://i.ytimg.com/vi/{$m[1]}/hqdefault.jpg";
        }

        return Cache::remember('og:'.md5($url), 86400, function () use ($url) {
            try {
                $html = Http::timeout(6)->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; KuyotoBot/1.0)'])->get($url)->body();
                if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)/i', $html, $m)) {
                    return html_entity_decode($m[1]);
                }
            } catch (Throwable) {
            }

            return null;
        });
    }

    public function embedUrl(string $url): ?string
    {
        if (preg_match('#(?:youtu\.be/|v=|shorts/|embed/)([A-Za-z0-9_-]{11})#', $url, $m)) {
            return "https://www.youtube-nocookie.com/embed/{$m[1]}";
        }
        if (preg_match('#instagram\.com/(reel|p|tv)/([A-Za-z0-9_-]+)#', $url, $m)) {
            return "https://www.instagram.com/{$m[1]}/{$m[2]}/embed";
        }

        return null;
    }
}
