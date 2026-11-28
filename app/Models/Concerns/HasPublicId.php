<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/** ULID public id used in every URL/API so sequential ids never leak. */
trait HasPublicId
{
    public static function bootHasPublicId(): void
    {
        static::creating(function ($m) {
            $m->public_id = $m->public_id ?: (string) Str::ulid();
        });
    }
}
