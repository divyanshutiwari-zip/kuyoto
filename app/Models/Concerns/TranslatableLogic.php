<?php

namespace App\Models\Concerns;

/** JSON {"en": "...", "hi": "..."} columns with fallback to English. */
trait TranslatableLogic
{
    public function t(string $attribute, ?string $locale = null): string
    {
        $value = $this->{$attribute};
        if (! is_array($value)) {
            return (string) $value;
        }
        $locale ??= app()->getLocale();
        $v = $value[$locale] ?? '';

        return $v !== '' && $v !== null ? (string) $v : (string) ($value['en'] ?? (reset($value) ?: ''));
    }
}
