<?php

namespace App\Domain\Trust;

use App\Models\Booking;
use App\Models\Influencer;
use App\Models\Review;

/** Trust = completion rate + rating + response time + repeat clients (weights in settings). */
class TrustScore
{
    public function recompute(Influencer $i): int
    {
        $w = array_replace(['completion' => 40, 'rating' => 30, 'response' => 15, 'repeat' => 15], (array) setting('trust.score_weights', []));
        $all = Booking::where('influencer_id', $i->id)->whereIn('state', ['completed', 'cancelled', 'refunded', 'expired', 'rejected'])->count();
        $done = Booking::where('influencer_id', $i->id)->where('state', 'completed')->count();
        $completion = $all ? $done / $all : 0;
        $agg = Review::where('reviewee_type', 'creator')->where('reviewee_id', $i->id)->where('status', 'visible')->selectRaw('AVG(rating) a, COUNT(*) c')->first();
        $rating = (float) ($agg->a ?? 0);
        $repeat = Booking::where('influencer_id', $i->id)->where('state', 'completed')->selectRaw('user_id, COUNT(*) c')->groupBy('user_id')->havingRaw('COUNT(*) > 1')->get()->count();
        $clients = max(1, Booking::where('influencer_id', $i->id)->where('state', 'completed')->distinct('user_id')->count('user_id'));
        $resp = $i->response_minutes === null ? 0.5 : max(0, 1 - min(1440, $i->response_minutes) / 1440);
        $score = (int) round($w['completion'] * $completion + $w['rating'] * ($rating / 5) + $w['response'] * $resp + $w['repeat'] * ($repeat / $clients));
        $i->forceFill(['trust_score' => $score, 'completion_rate' => round($completion * 100, 2), 'rating' => round($rating, 2), 'reviews_count' => (int) ($agg->c ?? 0)])->saveQuietly();

        return $score;
    }
}
