<?php

namespace App\Domain\Trust;

use App\Models\Influencer;

/** Badge rules from settings (trust.badges): Verified, Top Rated, Fast Responder, New Rising, Pro. */
class Badges
{
    public function for(Influencer $i): array
    {
        $r = (array) setting('trust.badge_rules', []);
        $b = [];
        if ($i->is_verified) {
            $b[] = 'verified';
        }
        if ((float) $i->rating >= (float) ($r['top_rated_min_rating'] ?? 4.7) && $i->reviews_count >= (int) ($r['top_rated_min_reviews'] ?? 5)) {
            $b[] = 'top_rated';
        }
        if ($i->response_minutes !== null && $i->response_minutes <= (int) ($r['fast_responder_minutes'] ?? 60)) {
            $b[] = 'fast_responder';
        }
        if ($i->created_at && $i->created_at->gt(now()->subDays((int) ($r['new_rising_days'] ?? 45)))) {
            $b[] = 'new_rising';
        }

        return $b;
    }
}
