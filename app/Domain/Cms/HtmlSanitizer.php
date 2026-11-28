<?php

namespace App\Domain\Cms;

/** Allow-list sanitizer for CMS/blog rich text. */
final class HtmlSanitizer
{
    private const TAGS = '<p><br><strong><b><em><i><u><s><a><ul><ol><li><h2><h3><h4><blockquote><span><hr><table><thead><tbody><tr><th><td><img><code><pre><figure><figcaption>';

    public static function clean(string $html): string
    {
        $html = preg_replace('#<(script|style|iframe|object|embed|form|input|button)[^>]*>.*?</\1>#is', '', $html);
        $html = strip_tags($html, self::TAGS);
        $html = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
        $html = preg_replace('/\s+style\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $html);
        $html = preg_replace('/(href|src)\s*=\s*(["\'])\s*(javascript|data|vbscript):[^"\']*\2/i', '$1=$2#$2', $html);
        $html = preg_replace('/<a\s+(?![^>]*\brel=)([^>]*href=["\']https?:\/\/[^"\']+["\'][^>]*)>/i', '<a rel="noopener" $1>', $html);

        return trim((string) $html);
    }
}
