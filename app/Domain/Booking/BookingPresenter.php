<?php

namespace App\Domain\Booking;

use App\Domain\Pricing\Pricing;
use App\Models\Booking;
use App\Models\Review;

/** One booking → props for the brand or creator view (each side sees only its own money lines). */
class BookingPresenter
{
    public function __construct(private readonly BookingStateMachine $sm) {}

    public function card(Booking $b, string $viewer): array
    {
        return ['id' => $b->public_id, 'title' => $b->title, 'state' => $b->state, 'column' => BookingStateMachine::column($b->state),
            'amount' => $viewer === 'brand' ? ($b->financials?->brand_pays_total ?? app(Pricing::class)->display($b->influencer, $b->quoted_rate)) : ($b->financials?->influencer_net_payout ?? $b->quoted_rate),
            'due' => $b->due_date?->toDateString(), 'at' => $b->created_at?->diffForHumans(), 'expires' => $b->expires_at?->toIso8601String(),
            'other' => $viewer === 'brand' ? ['name' => $b->influencer?->name, 'avatar' => $b->influencer?->facePhotoUrl(), 'username' => $b->influencer?->username]
                : ['name' => $b->user?->business_name ?: $b->user?->name, 'avatar' => $b->user?->logoUrl()]];
    }

    public function detail(Booking $b, string $viewer): array
    {
        $b->loadMissing(['user', 'influencer.city', 'financials', 'events', 'deliverableItems', 'rateCard', 'campaign:id,public_id,title']);
        $f = $b->financials;
        $pricing = app(Pricing::class);
        $preview = $f ? null : $pricing->breakdown($b->counter_rate && $b->state === 'countered' ? (int) $b->counter_rate : (int) $b->quoted_rate, $b->influencer)->snapshot();
        $money = $f ? $f->toArray() : $preview;
        $reviewed = Review::where('booking_id', $b->id)->where('reviewer_type', $viewer === 'brand' ? 'brand' : 'creator')->exists();

        return [
            'booking' => [
                ...$this->card($b, $viewer),
                'brief' => $b->brief, 'deliverables' => $b->deliverables ?? [], 'quoted_rate' => $b->quoted_rate, 'counter_rate' => $b->counter_rate, 'usage_days' => $b->usage_rights_days,
                'policy' => $b->cancellation_policy_snapshot, 'terms' => $b->terms_snapshot, 'paid' => $b->isPaid(), 'offline' => (bool) $b->offline, 'is_barter' => (bool) $b->is_barter, 'draft_required' => (bool) $b->draft_required,
                'auto_approve_at' => $b->auto_approve_at?->toIso8601String(), 'paid_at' => $b->paid_at?->toDayDateTimeString(), 'cancel_reason' => $b->cancel_reason,
                'campaign' => $b->campaign ? ['id' => $b->campaign->public_id, 'title' => $b->campaign->title] : null,
                'conversation' => feature('chat') ? $b->conversation()->value('public_id') : null,
                'creator' => ['name' => $b->influencer?->name, 'username' => $b->influencer?->username, 'avatar' => $b->influencer?->facePhotoUrl(), 'city' => $b->influencer?->city?->label()],
                'brand' => ['name' => $b->user?->business_name ?: $b->user?->name, 'logo' => $b->user?->logoUrl(), 'type' => $b->user?->brand_type],
                'reviewed' => $reviewed, 'rate_card_id' => $b->rate_card_id,
                'venue' => $this->venue($b, $viewer),
            ],
            'money' => $viewer === 'brand'
                ? ['total' => $money['brand_pays_total'] ?? 0, 'rate' => ($money['influencer_rate'] ?? 0) + ($money['brand_markup'] ?? 0) + ($money['extras_amount'] ?? 0),
                    'fee' => ($money['platform_fee'] ?? 0), 'gst' => $money['gst_on_fees'] ?? 0, 'discount' => $money['coupon_discount'] ?? 0, 'show_fee_line' => (bool) setting('checkout.show_fee_line', true), 'final' => (bool) $f]
                : ['rate' => $money['influencer_rate'] ?? $b->quoted_rate, 'commission' => $money['influencer_commission'] ?? 0, 'commission_percent' => $money['commission_percent'] ?? null, 'net' => $money['influencer_net_payout'] ?? 0, 'show_commission_line' => (bool) setting('payout.show_commission_line', true), 'final' => (bool) $f],
            'timeline' => $b->events->sortBy('created_at')->values()->map(fn ($e) => ['to' => $e->to_state, 'by' => $e->actor_type, 'note' => $e->note, 'at' => $e->created_at?->toDayDateTimeString()]),
            'deliverables' => $b->deliverableItems->sortByDesc('version')->values()->map(fn ($d) => ['id' => $d->id, 'kind' => $d->kind, 'url' => $d->url, 'note' => $d->note, 'version' => $d->version, 'status' => $d->status, 'feedback' => $d->feedback,
                'file' => $d->file_path ? ($viewer === 'creator' ? '/creator' : '/app').'/bookings/'.$b->public_id.'/deliverables/'.$d->id.'/file' : null,
                'at' => $d->created_at?->toDayDateTimeString()]),
            'actions' => $this->actions($b, $viewer, $reviewed),
            'extras' => app(BookingExtras::class)->present($b, $viewer),
            'unlocked' => $viewer === 'brand' && $b->isPaid() ? $b->influencer?->socialAccounts()->get(['platform', 'handle', 'url'])->toArray() : null,
            'steps' => ['requested', 'accepted', 'paid', 'in_progress', 'delivered', 'approved', 'completed'],
        ];
    }

    /** Shoot location. Creator sees the exact spot only after payment (safety for both); before that just the area. */
    private function venue(Booking $b, string $viewer): ?array
    {
        if (! $b->venue_type) {
            return null;
        }
        $exact = $viewer === 'brand' || $b->isPaid() || $b->is_barter && in_array($b->state, ['accepted', 'in_progress', 'delivered', 'approved', 'completed'], true);
        $km = null;
        if ($viewer !== 'brand' && $b->venue_lat && $b->influencer) {
            $km = app(\App\Domain\Geo\Geo::class)->kmTo((float) $b->venue_lat, (float) $b->venue_lng, $b->influencer->city_id);
        }

        return ['type' => $b->venue_type, 'exact' => $exact, 'address' => $exact ? $b->venue_address : null, 'km' => $km,
            'map' => $exact && $b->venue_lat ? 'https://www.google.com/maps/search/?api=1&query='.$b->venue_lat.','.$b->venue_lng : ($exact && $b->venue_address ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($b->venue_address) : null),
            'gps' => (bool) $b->venue_lat, 'accuracy' => $b->venue_accuracy_m, 'at' => $b->venue_captured_at?->toDayDateTimeString()];
    }

    private function actions(Booking $b, string $viewer, bool $reviewed): array
    {
        $s = $b->state;
        $a = [];
        if ($viewer === 'brand') {
            $s === 'countered' && $a[] = 'accept_counter';
            in_array($s, ['accepted', 'payment_pending'], true) && $a[] = 'pay';
            $s === 'delivered' && array_push($a, 'approve', 'revision');
            in_array($s, ['requested', 'countered', 'accepted', 'payment_pending', 'paid', 'in_progress'], true) && $a[] = 'cancel';
        } else {
            $s === 'requested' && array_push($a, 'accept', 'counter', 'reject');
            $s === 'paid' && $a[] = 'start';
            in_array($s, ['in_progress', 'revision_requested'], true) && $a[] = 'deliver';
            in_array($s, ['requested', 'accepted', 'payment_pending', 'paid', 'in_progress'], true) && $a[] = 'cancel';
        }
        if ($b->is_barter) {
            $a = array_values(array_diff($a, ['pay']));
        }
        if ($viewer !== 'brand' && $b->draft_required && ! $b->drafts()->where('status', 'approved')->exists()) {
            $a = array_values(array_diff($a, ['deliver']));
        }
        $this->sm->can($s, 'disputed') && $a[] = 'dispute';
        $s === 'completed' && ! $reviewed && $a[] = 'review';

        return $a;
    }
}
