<?php

namespace App\Models\Concerns;

trait SubscriptionLogic
{
    public function isCurrent(): bool
    {
        return in_array($this->status, ['trial', 'active'], true) && (! $this->ends_at || $this->ends_at->isFuture());
    }
}
