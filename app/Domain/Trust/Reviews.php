<?php

namespace App\Domain\Trust;

use App\Models\Booking;
use App\Models\Influencer;
use App\Models\Review;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Two-way reviews, only after a completed + paid booking; fake-review heuristics flag suspicious ones. */
class Reviews
{
    public function leave(User|Influencer $by, Booking $b, int $rating, ?string $comment): Review
    {
        $isBrand = $by instanceof User;
        abort_unless($isBrand ? $b->user_id === $by->id : $b->influencer_id === $by->id, 404);
        if ($b->state !== 'completed') {
            throw ValidationException::withMessages(['rating' => __('ui.review.only_completed')]);
        }
        $status = 'visible';
        if ($comment && app(\App\Domain\Moderation\Moderation::class)->findings($comment)) {
            $status = 'flagged';
        }
        if ($isBrand && Review::where('reviewer_type', 'brand')->where('reviewer_id', $by->id)->where('created_at', '>', now()->subDay())->count() >= 5) {
            $status = 'flagged'; // burst of reviews from one account
        }
        $r = Review::updateOrCreate(['booking_id' => $b->id, 'reviewer_type' => $isBrand ? 'brand' : 'creator'], [
            'reviewer_id' => $by->id, 'reviewee_type' => $isBrand ? 'creator' : 'brand', 'reviewee_id' => $isBrand ? $b->influencer_id : $b->user_id,
            'rating' => max(1, min(5, $rating)), 'comment' => $comment, 'status' => $status,
        ]);
        if ($isBrand) {
            app(TrustScore::class)->recompute($b->influencer);
        }

        return $r;
    }
}
