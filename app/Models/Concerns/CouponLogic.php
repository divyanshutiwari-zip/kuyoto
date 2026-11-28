<?php

namespace App\Models\Concerns;

trait CouponLogic
{
    public function isLive(): bool
    {
        return $this->is_active && (! $this->starts_at || $this->starts_at->isPast()) && (! $this->ends_at || $this->ends_at->isFuture())
            && ($this->usage_limit === null || $this->used_count < $this->usage_limit);
    }
}
