<?php

namespace App\Models\Concerns;

use App\Models\AudienceInsight;
use App\Models\MediaKit;
use App\Models\Subscription;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait InfluencerLogic
{
    public function role(): string
    {
        return 'creator';
    }

    /**
     * Publicly discoverable creators. Accounts are active on signup (owner decision D1);
     * extra gates (e.g. phone verified, face photo) come from the verification rules matrix.
     */
    public function scopePublic(Builder $q): Builder
    {
        $q->where('status', 'active')
            ->where(fn ($w) => $w->whereNull('hidden_until')->orWhere('hidden_until', '<', now()))
            ->whereNotNull('face_photo_path');
        foreach (app(\App\Domain\Verification\VerificationRules::class)->requiredFor('directory.listed', 'creator') as $type) {
            match ($type) {
                'email' => $q->whereNotNull('email_verified_at'),
                'phone' => $q->whereNotNull('phone_verified_at'),
                'social' => $q->where('is_verified', true),
                default => $q->whereHas('verificationsList', fn ($v) => $v->where('type', $type)->where('status', 'approved')),
            };
        }

        return $q;
    }

    public function audience(): HasOne
    {
        return $this->hasOne(AudienceInsight::class);
    }

    public function mediaKit(): HasOne
    {
        return $this->hasOne(MediaKit::class);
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

    public function isHidden(): bool
    {
        return $this->hidden_until !== null && $this->hidden_until->isFuture();
    }

    public function facePhotoUrl(): string
    {
        return media_url($this->face_photo_path) ?? asset('images/avatar-placeholder.svg');
    }

    public function followersRange(): string
    {
        $n = (int) $this->followers_count;
        foreach (follower_ranges() as $r) {
            if ($n >= $r[0] && ($r[1] === 0 || $n < $r[1])) {
                return (string) $r[2];
            }
        }

        return compact_number($n);
    }

    public function computeProfileStrength(): int
    {
        $this->loadMissing(['categories', 'socialAccounts', 'portfolios', 'rateCards']);
        $checks = [
            ! empty($this->face_photo_path), mb_strlen((string) $this->bio) >= 80, ! empty($this->city_id),
            $this->categories->isNotEmpty(), $this->socialAccounts->isNotEmpty(), $this->portfolios->count() >= 3,
            $this->rateCards->isNotEmpty(), ! empty($this->languages), $this->email_verified_at !== null,
            $this->phone_verified_at !== null, ! empty($this->gender), ! empty($this->age_band),
        ];

        return (int) round(count(array_filter($checks)) / count($checks) * 100);
    }

    /** Public payload — never includes contact details or social handles. */
    public function toCard(?int $displayPrice = null): array
    {
        return [
            'id' => $this->public_id,
            'name' => $this->name,
            'username' => $this->username,
            'photo' => $this->facePhotoUrl(),
            'city' => $this->relationLoaded('city') ? $this->city?->label() : null,
            'categories' => $this->relationLoaded('categories') ? $this->categories->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->label()])->values() : [],
            'followers' => trim(explode('(', $this->followersRange())[0]),
            'rating' => round((float) $this->rating, 1),
            'reviews' => (int) $this->reviews_count,
            'verified' => (bool) $this->is_verified,
            'featured' => (bool) $this->is_featured && (! $this->featured_until || $this->featured_until->isFuture()),
            'price' => $displayPrice,
            'badges' => app(\App\Domain\Trust\Badges::class)->for($this),
        ];
    }
}
