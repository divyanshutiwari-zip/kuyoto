<?php

namespace App\Domain\Settings;

final class SettingCaster
{
    public static function cast(?string $raw, string $type): mixed
    {
        if ($raw === null) {
            return null;
        }

        return match ($type) {
            'int', 'money' => (int) $raw,
            'float', 'percent' => (float) $raw,
            'bool' => in_array(strtolower($raw), ['1', 'true', 'yes', 'on'], true),
            'json', 'list', 'matrix' => json_decode($raw, true) ?? [],
            'secret' => $raw === '' ? '' : (string) rescue(fn () => \Illuminate\Support\Facades\Crypt::decryptString($raw), '', false),
            default => $raw,
        };
    }

    public static function store(mixed $value, string $type): string
    {
        return match ($type) {
            'bool' => filter_var($value, FILTER_VALIDATE_BOOL) ? '1' : '0',
            'list' => json_encode(is_array($value) ? array_values(array_filter(array_map('trim', $value))) : array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $value)))), JSON_UNESCAPED_UNICODE),
            'secret' => (string) $value === '' ? '' : \Illuminate\Support\Facades\Crypt::encryptString((string) $value),
            'json', 'matrix' => is_string($value) ? (json_encode(json_decode($value, true) ?? [], JSON_UNESCAPED_UNICODE)) : json_encode($value, JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    }
}
