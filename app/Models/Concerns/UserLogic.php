<?php

namespace App\Models\Concerns;

use App\Models\BookingUnlock;
use App\Models\Subscription;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait UserLogic
{
    public function role(): string
    {
        return 'brand';
    }

    public function wallet(): MorphOne
    {
        return $this->morphOne(Wallet::class, 'owner');
    }

    public function subscriptions(): MorphMany
    {
        return $this->morphMany(Subscription::class, 'subscriber');
    }

    public function verificationsList(): MorphMany
    {
        return $this->morphMany(\App\Models\Verification::class, 'verifiable');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function hasUnlocked(int $influencerId): bool
    {
        return BookingUnlock::where('user_id', $this->id)->where('influencer_id', $influencerId)->exists();
    }

    public function profileCompletion(): int
    {
        $f = ['business_name', 'city_id', 'category_id', 'phone_verified_at', 'email_verified_at', 'logo_path', 'website'];

        return (int) round(count(array_filter($f, fn ($k) => ! empty($this->{$k}))) / count($f) * 100);
    }

    public function logoUrl(): ?string
    {
        return media_url($this->logo_path);
    }
}
