<?php

namespace App\Models\Concerns;

trait WaitlistLogic
{
    /** Lower score = earlier. score = id − referrals × boost (boost from settings). */
    public function position(): int
    {
        return static::where('role', $this->role)->where('score', '<', $this->score)->count() + 1;
    }

    public function recomputeScore(): void
    {
        $this->forceFill(['score' => $this->id - $this->referrals_count * (int) setting('waitlist.places_per_referral', 5)])->saveQuietly();
    }
}
