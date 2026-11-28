<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait AdLogic
{
    public function scopeServing(Builder $q): Builder
    {
        return $q->where('status', 'approved')->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today());
    }
}
