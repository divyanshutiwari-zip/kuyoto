<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait OfferLogic
{
    public function scopeRunning(Builder $q): Builder
    {
        return $q->where('is_active', true)->where('starts_at', '<=', now())->where('ends_at', '>=', now());
    }
}
