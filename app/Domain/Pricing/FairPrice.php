<?php

namespace App\Domain\Pricing;

use App\Models\Booking;
use App\Models\Influencer;
use Illuminate\Support\Facades\Cache;

/**
 * Kuyoto Fair Price — what a creator *should* charge, so brands trust prices and creators get booked.
 *
 *   fair (₹) = K × (followers / 1000)^0.62 × engagement × city tier × category × deliverable     (all tunable in Superadmin → Settings → Pricing)
 *   … blended 50/50 with the real median of paid bookings in the same niche + city + follower band once there are ≥ 5 of them.
 *
 * Used for:
 *  - "Suggested price" range when a creator sets rates (they stay free to charge anything above the minimum)
 *  - "Great value" badge on cards when a creator is priced well below fair → more clicks & bookings
 *  - first-booking offer shown to new brands (see firstBookingOffer())
 * All amounts are paise.
 */
class FairPrice
{
    public const DELIVERABLE = ['reel' => 1.0, 'story' => 0.4, 'post' => 0.7, 'carousel' => 0.8, 'youtube_video' => 2.5, 'youtube_short' => 0.8,
        'visit' => 1.3, 'event' => 2.0, 'ugc' => 0.9];

    /** @return array{low:int, mid:int, high:int, basis:string} */
    public function range(Influencer $c, string $deliverable = 'reel'): array
    {
        $key = 'fair.'.$c->id.'.'.$deliverable.'.'.$c->followers_count.'.'.$c->city_id;

        return Cache::remember($key, 3600, function () use ($c, $deliverable) {
            $followers = max(500, (int) $c->followers_count);
            $k = (float) setting('pricing.fair_k', 220) * 100; // ₹ → paise
            $eng = (float) $c->avg_engagement > 0 ? min(2.0, max(0.6, (float) $c->avg_engagement / max(0.5, (float) setting('pricing.baseline_engagement', 3)))) : 1.0;
            $tier = match ((int) ($c->city?->tier ?? 2)) { 1 => (float) setting('pricing.tier1_x', 1.3), 3 => (float) setting('pricing.tier3_x', 0.8), default => 1.0 };
            $catX = 1.0;
            $catMap = (array) setting('pricing.category_x', []);
            foreach (($c->relationLoaded('categories') ? $c->categories : $c->categories()->get()) as $cat) {
                if (isset($catMap[$cat->slug])) {
                    $catX = max($catX, (float) $catMap[$cat->slug]);
                }
            }
            $dX = (float) (((array) setting('pricing.deliverable_x', []))[$deliverable] ?? self::DELIVERABLE[$deliverable] ?? 1.0);
            $model = $k * (($followers / 1000) ** 0.62) * $eng * $tier * $catX * $dX;
            $basis = 'model';
            if ($market = $this->marketMedian($c, $deliverable)) {
                $model = ($model + $market) / 2;
                $basis = 'market';
            }
            $mid = (int) max((int) setting('commerce.min_rate', 50000), round($model / 5000) * 5000); // round to ₹50

            return ['low' => (int) round($mid * 0.75 / 5000) * 5000, 'mid' => $mid, 'high' => (int) round($mid * 1.35 / 5000) * 5000, 'basis' => $basis];
        });
    }

    /** Median quoted rate of paid bookings for similar creators (same city + follower band + deliverable), last 180 days. */
    private function marketMedian(Influencer $c, string $deliverable): ?int
    {
        [$min, $max] = [(int) ($c->followers_count * 0.6), (int) ($c->followers_count * 1.6) + 1000];
        $rates = Cache::remember("fair.mkt.{$c->city_id}.{$deliverable}.".intdiv($c->followers_count, 5000), 21600, fn () => Booking::query()
            ->join('influencers as i', 'i.id', '=', 'bookings.influencer_id')
            ->whereNotNull('bookings.paid_at')->where('bookings.created_at', '>=', now()->subDays(180))
            ->where('i.city_id', $c->city_id)->whereBetween('i.followers_count', [$min, $max])
            ->whereHas('rateCard', fn ($q) => $q->where('deliverable', $deliverable))
            ->orderBy('bookings.quoted_rate')->limit(200)->pluck('bookings.quoted_rate')->all());
        if (count($rates) < 5) {
            return null;
        }

        return (int) $rates[intdiv(count($rates), 2)];
    }

    /** Card badge: 'great' (well under fair) | 'fair' | null. Compares the creator's own rate (before platform fees). */
    public function badge(Influencer $c, ?int $displayPrice = null): ?string
    {
        if (! setting('pricing.value_badges', true) || ! $c->starting_rate || $c->followers_count < 500) {
            return null;
        }
        $r = $this->range($c);
        if ($c->starting_rate <= $r['low']) {
            return 'great';
        }

        return $c->starting_rate <= $r['high'] ? 'fair' : null;
    }

    /**
     * Automatic first-booking offer for brands (no code): % off, capped, funded from Kuyoto's fee — the creator still earns in full.
     * @return array{percent:int, cap:int}|null
     */
    public function firstBookingOffer(?\App\Models\User $brand): ?array
    {
        $pct = (int) setting('pricing.first_booking_percent', 10);
        if ($pct <= 0) {
            return null;
        }
        if ($brand && Booking::where('user_id', $brand->owner_id ?: $brand->id)->whereNotNull('paid_at')->exists()) {
            return null;
        }

        return ['percent' => $pct, 'cap' => (int) setting('pricing.first_booking_cap', 50000)];
    }

    public function firstBookingDiscount(\App\Models\User $brand, int $rate): int
    {
        $o = $this->firstBookingOffer($brand);

        return $o ? (int) min($o['cap'], round($rate * $o['percent'] / 100)) : 0;
    }
}
