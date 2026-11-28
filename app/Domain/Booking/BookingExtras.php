<?php

namespace App\Domain\Booking;

use App\Models\Booking;

/** Add-on data shown on a booking page (barter, draft approval, results, store check-in, agreement, repeat). */
class BookingExtras
{
    public function hasVisit(Booking $b): bool
    {
        return collect($b->deliverables ?? [])->contains(fn ($d) => in_array($d['type'] ?? '', ['visit', 'event'], true));
    }

    public function present(Booking $b, string $viewer): array
    {
        $base = $viewer === 'brand' ? '/app/bookings/'.$b->public_id : '/creator/bookings/'.$b->public_id;
        $actor = $viewer === 'brand' ? $b->user : $b->influencer;
        $x = ['base' => $base, 'advance' => (int) $b->advance_released,
            'barter' => $b->is_barter ? ['offer' => $b->barter_offer, 'value' => (int) $b->barter_value, 'fee' => (int) setting('addons.barter_fee', 0), 'can_confirm' => $viewer === 'brand' && $b->state === 'accepted'] : null,
            'draft' => null, 'metrics' => null, 'checkin' => null, 'agreement' => null,
            'can_repeat' => $viewer === 'brand' && $b->state === 'completed' && ! $b->is_barter && feature('repeat_booking', $actor)];
        if ($b->draft_required) {
            $drafts = $b->drafts()->latest('id')->limit(10)->get();
            $approved = $drafts->contains('status', 'approved');
            $pending = $drafts->contains('status', 'pending');
            $x['draft'] = ['approved' => $approved,
                'items' => $drafts->map(fn ($d) => ['id' => $d->id, 'url' => $d->url, 'file' => $d->file_path ? $base.'/x/draft/'.$d->id.'/file' : null, 'note' => $d->note, 'status' => $d->status, 'feedback' => $d->feedback, 'at' => $d->created_at?->toDayDateTimeString()]),
                'can_submit' => $viewer === 'creator' && ! $approved && ! $pending && in_array($b->state, ['paid', 'in_progress', 'revision_requested'], true),
                'can_review' => $viewer === 'brand' && $pending];
        }
        if (feature('reports', $actor) && $b->isPaid()) {
            $m = $b->metrics;
            $x['metrics'] = ['data' => $m ? $m->only(['views', 'reach', 'likes', 'comments', 'shares', 'saves', 'clicks']) + ['at' => $m->reported_at?->toFormattedDateString()] : null,
                'can_submit' => $viewer === 'creator' && in_array($b->state, ['delivered', 'approved', 'payout_released', 'completed'], true)];
        }
        if (feature('visit_checkin', $actor) && $this->hasVisit($b) && $b->isPaid()) {
            $x['checkin'] = ['done' => (bool) $b->checkin_at, 'at' => $b->checkin_at?->toDayDateTimeString(), 'distance' => $b->checkin_distance_m,
                'ok' => $b->checkin_distance_m !== null && $b->checkin_distance_m <= (int) setting('addons.checkin_max_distance_m', 300),
                'map' => $b->checkin_lat ? 'https://www.google.com/maps?q='.$b->checkin_lat.','.$b->checkin_lng : null,
                'can' => $viewer === 'creator' && ! $b->checkin_at && in_array($b->state, ['paid', 'in_progress'], true),
                'needs_shop' => $viewer === 'brand' && ! $b->user?->shop_lat];
        }
        if (feature('agreements', $actor) && $b->isPaid()) {
            $x['agreement'] = $base.'/x/agreement';
        }

        return $x;
    }

    /** Great-circle distance in metres. */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return (int) round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }
}
