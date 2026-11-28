<?php

namespace App\Support;

/** v1.8: the UI uses icons, never keyboard emojis. Strips emoji pictographs (keeps ₹, Devanagari, punctuation). */
final class Emoji
{
    private const RE = '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B50}\x{2B55}\x{2934}\x{2935}\x{3030}\x{303D}\x{3297}\x{3299}\x{FE0F}\x{200D}\x{20E3}]/u';

    public static function strip(string $s): string
    {
        $out = preg_replace(self::RE, '', $s);

        return $out === null ? $s : trim((string) preg_replace('/ {2,}/', ' ', (string) preg_replace('/\s+([!.,?])/u', '$1', $out)));
    }

    public static function has(string $s): bool
    {
        return (bool) preg_match(self::RE, $s);
    }

    /** Recursively clean arrays (CMS section content, JSON settings). */
    public static function deep(mixed $v): mixed
    {
        return is_string($v) ? (self::has($v) ? trim(self::strip($v)) : $v) : (is_array($v) ? array_map([self::class, 'deep'], $v) : $v);
    }
}
