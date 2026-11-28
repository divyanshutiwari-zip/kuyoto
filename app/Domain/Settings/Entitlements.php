<?php

namespace App\Domain\Settings;

use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Support\Facades\Cache;

/**
 * Plans & limits: Limit::get('brand.bookings_per_month') resolved from the actor's current plan
 * (or the default free plan for their audience). "-1" = unlimited. Booleans: "1"/"0".
 */
class Entitlements
{
    public function plan(?object $actor): ?Plan
    {
        if (! $actor) {
            return null;
        }
        $audience = $actor instanceof \App\Models\Influencer ? 'creator' : 'brand';
        $sub = Subscription::where('subscriber_type', $actor->getMorphClass())->where('subscriber_id', $actor->getKey())
            ->whereIn('status', ['trial', 'active'])->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->latest('starts_at')->first();
        if ($sub) {
            return Cache::remember('plan.'.$sub->plan_id, 300, fn () => Plan::with('entitlements')->find($sub->plan_id));
        }

        return Cache::remember('plan.default.'.$audience, 300, fn () => Plan::with('entitlements')->where('audience', $audience)->where('is_default', true)->first());
    }

    public function planSlug(?object $actor): ?string
    {
        return $this->plan($actor)?->slug;
    }

    public function value(?object $actor, string $key, mixed $default = 0): mixed
    {
        $e = $this->plan($actor)?->entitlements->firstWhere('key', $key);

        return $e ? $e->value : $default;
    }

    public function limit(?object $actor, string $key, int $default = 0): int
    {
        return (int) $this->value($actor, $key, $default);
    }

    public function allows(?object $actor, string $key): bool
    {
        return in_array((string) $this->value($actor, $key, '0'), ['1', 'true', '-1'], true);
    }

    /** True while within limit; -1 = unlimited. */
    public function within(?object $actor, string $key, int $used): bool
    {
        $max = $this->limit($actor, $key, 0);

        return $max === -1 || $used < $max;
    }

    public function inTrial(?object $actor): bool
    {
        return $actor && Subscription::where('subscriber_type', $actor->getMorphClass())->where('subscriber_id', $actor->getKey())
            ->where('status', 'trial')->where('trial_ends_at', '>', now())->exists();
    }
}
