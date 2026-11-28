<?php

namespace App\Domain\Growth;

use App\Models\Booking;
use App\Models\Influencer;

/** Creator levels (Rising → Pro → Star → Legend). Tiers and rewards are edited in Settings → Growth. */
class Levels
{
    public function tiers(): array
    {
        $t = (array) setting('addons.level_tiers', []);
        usort($t, fn ($a, $b) => ($a['min_bookings'] ?? 0) <=> ($b['min_bookings'] ?? 0));

        return array_values(array_filter($t, fn ($x) => is_array($x) && ! empty($x['key'])));
    }

    public function tier(?string $key): ?array
    {
        return collect($this->tiers())->firstWhere('key', $key);
    }

    /** Recalculate and store the creator's level. Returns the tier. */
    public function recompute(Influencer $i): ?array
    {
        $done = Booking::where('influencer_id', $i->id)->where('state', 'completed')->count();
        $rating = (float) $i->rating;
        $best = null;
        foreach ($this->tiers() as $t) {
            if ($done >= (int) ($t['min_bookings'] ?? 0) && ($rating >= (float) ($t['min_rating'] ?? 0) || (int) $i->reviews_count === 0 && (int) ($t['min_bookings'] ?? 0) === 0)) {
                $best = $t;
            }
        }
        if (($best['key'] ?? null) !== $i->level) {
            $i->forceFill(['level' => $best['key'] ?? null])->saveQuietly();
        }

        return $best;
    }

    public function progress(Influencer $i): array
    {
        $tiers = $this->tiers();
        $done = Booking::where('influencer_id', $i->id)->where('state', 'completed')->count();
        $idx = max(0, (int) collect($tiers)->search(fn ($t) => $t['key'] === $i->level));
        $next = $tiers[$idx + 1] ?? null;

        return ['current' => $tiers[$idx] ?? null, 'next' => $next, 'completed' => $done, 'rating' => (float) $i->rating,
            'need_bookings' => $next ? max(0, (int) $next['min_bookings'] - $done) : 0, 'tiers' => $tiers];
    }

    public function commissionDiscount(?Influencer $i): float
    {
        if (! $i || ! $i->level || ! feature('creator_levels')) {
            return 0.0;
        }

        return (float) ($this->tier($i->level)['commission_discount'] ?? 0);
    }
}
