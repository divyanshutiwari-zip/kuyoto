<?php

namespace App\Models\Concerns;

use App\Domain\Booking\BookingStateMachine;
use App\Models\BookingFinancial;
use App\Models\BookingUnlock;
use App\Models\Conversation;
use App\Models\Dispute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

trait BookingLogic
{
    public function financials(): HasOne
    {
        return $this->hasOne(BookingFinancial::class);
    }

    public function unlock(): HasOne
    {
        return $this->hasOne(BookingUnlock::class);
    }

    public function conversation(): HasOne
    {
        return $this->hasOne(Conversation::class);
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class);
    }

    public function isPaid(): bool
    {
        return in_array($this->state, BookingStateMachine::PAID_STATES, true);
    }

    public function can(string $to): bool
    {
        return (new BookingStateMachine)->can($this->state, $to);
    }

    public function drafts(): HasMany
    {
        return $this->hasMany(\App\Models\BookingDraft::class);
    }

    public function metrics(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(\App\Models\BookingMetric::class);
    }
}
