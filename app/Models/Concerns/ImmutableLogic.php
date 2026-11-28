<?php

namespace App\Models\Concerns;

use LogicException;

/** Financial snapshots and ledger rows are append-only. */
trait ImmutableLogic
{
    public static function bootImmutableLogic(): void
    {
        static::updating(fn () => throw new LogicException(static::class.' is immutable.'));
        static::deleting(fn () => throw new LogicException(static::class.' is immutable.'));
    }
}
