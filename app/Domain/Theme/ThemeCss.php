<?php

namespace App\Domain\Theme;

/**
 * DB theme tokens → CSS variables. Colors are emitted as RGB channels ("91 229 132")
 * so Tailwind can apply opacity: rgb(var(--brand) / .5).
 */
final class ThemeCss
{
    public static function render(array $light, array $dark, array $shared = []): string
    {
        // `html:root…` is one notch more specific than app.css's `:root…`, so the DB theme always wins
        // even though this <style> is printed before the Vite stylesheet.
        return 'html:root{'.self::vars($shared).'}html:root[data-theme="light"]{'.self::vars($light).'}html:root[data-theme="dark"]{'.self::vars($dark).'}';
    }

    public static function vars(array $tokens): string
    {
        $out = '';
        foreach ($tokens as $k => $v) {
            $k = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) $k));
            $v = trim(preg_replace('/[;{}<>]/', '', (string) $v));
            if ($k === '' || $v === '') {
                continue;
            }
            $out .= '--'.$k.':'.(self::channels($v) ?? $v).';';
        }

        return $out;
    }

    public static function channels(string $color): ?string
    {
        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color, $m)) {
            $h = strlen($m[1]) === 3 ? preg_replace('/(.)/', '$1$1', $m[1]) : $m[1];

            return hexdec(substr($h, 0, 2)).' '.hexdec(substr($h, 2, 2)).' '.hexdec(substr($h, 4, 2));
        }
        if (preg_match('/^rgba?\(\s*(\d+)[,\s]+(\d+)[,\s]+(\d+)/i', $color, $m)) {
            return "{$m[1]} {$m[2]} {$m[3]}";
        }

        return null;
    }
}
