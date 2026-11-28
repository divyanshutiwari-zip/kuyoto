<?php

namespace App\Http\Controllers\Brand;

use App\Domain\Booking\BookingPresenter;
use App\Domain\Booking\BookingService;
use App\Domain\Growth\Coupons;
use App\Domain\Ledger\Wallets;
use App\Domain\Pricing\Pricing;
use App\Domain\Trust\Reviews;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\DisputeEvidence;
use App\Models\Influencer;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings, private readonly BookingPresenter $present) {}

    private function mine(Request $r, Booking $b): void
    {
        $this->own($b->user_id === $r->user('web')->id);
    }

    public function index(Request $r)
    {
        $tab = in_array($r->query('tab'), ['active', 'action', 'completed', 'closed', 'all'], true) ? $r->query('tab') : 'active';
        $q = Booking::with(['influencer:id,name,username,face_photo_path,city_id', 'financials'])->where('user_id', $r->user('web')->id);
        match ($tab) {
            'action' => $q->whereIn('state', ['countered', 'accepted', 'payment_pending', 'delivered']),
            'active' => $q->whereIn('state', \App\Domain\Booking\BookingStateMachine::OPEN_STATES),
            'completed' => $q->whereIn('state', ['completed', 'payout_released', 'resolved']),
            'closed' => $q->whereIn('state', ['cancelled', 'rejected', 'expired', 'refunded']),
            default => null,
        };

        return Inertia::render('App/Brand/Bookings', ['tab' => $tab, 'items' => $q->latest('updated_at')->paginate(20)->withQueryString()->through(fn ($b) => $this->present->card($b, 'brand')),
            'counts' => ['action' => Booking::where('user_id', $r->user('web')->id)->whereIn('state', ['countered', 'accepted', 'payment_pending', 'delivered'])->count()]]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['creator' => 'required|string|max:30', 'rate_card_id' => 'nullable|integer', 'title' => 'nullable|string|max:120', 'brief' => 'required|string|min:10|max:5000',
            'due_date' => 'nullable|date|after:today', 'deliverables' => 'nullable|array|max:10', 'deliverables.*.type' => 'string|max:30', 'deliverables.*.qty' => 'integer|min:1|max:50',
            'campaign_id' => 'nullable|string', 'offer' => 'nullable|numeric|min:0', 'is_barter' => 'boolean', 'barter_offer' => 'nullable|required_if:is_barter,true|string|min:5|max:1000',
            'barter_value' => 'nullable|numeric|min:0|max:10000000', 'draft_required' => 'boolean', 'client_id' => 'nullable|integer',
            'venue_type' => 'nullable|in:onsite,remote', 'venue_address' => 'nullable|string|max:300', 'venue_lat' => 'nullable|numeric|between:6,37.5', 'venue_lng' => 'nullable|numeric|between:68,97.5',
            'venue_accuracy' => 'nullable|numeric|min:0|max:100000', 'device_id' => 'nullable|string|max:64']);
        app(\App\Domain\Security\Turnstile::class)->verify($r);
        app(\App\Domain\Security\Devices::class)->link($r, $r->user('web'));
        if (($d['venue_type'] ?? null) === 'onsite' && setting('geo.venue_required', false) && empty($d['venue_address']) && empty($d['venue_lat'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['venue_address' => __('ui.booking.venue_needed')]);
        }
        $client = ! empty($d['client_id']) ? \App\Models\AgencyClient::where('user_id', $r->user('web')->id)->find($d['client_id']) : null;
        $creator = Influencer::where('public_id', $d['creator'])->orWhere('username', $d['creator'])->firstOrFail();
        $campaign = ! empty($d['campaign_id']) ? \App\Models\Campaign::where('public_id', $d['campaign_id'])->where('user_id', $r->user('web')->id)->first() : null;
        $b = $this->bookings->request($r->user('web'), $creator, array_filter([
            'rate_card_id' => $d['rate_card_id'] ?? null, 'title' => isset($d['title']) ? strip_tags($d['title']) : null, 'brief' => strip_tags($d['brief']), 'due_date' => $d['due_date'] ?? null,
            'deliverables' => $d['deliverables'] ?? null, 'campaign_id' => $campaign?->id,
            'rate' => empty($d['rate_card_id']) && ! empty($d['offer']) ? (int) round($d['offer'] * 100) : null,
            'is_barter' => ! empty($d['is_barter']) ?: null, 'barter_offer' => ! empty($d['is_barter']) ? strip_tags((string) $d['barter_offer']) : null,
            'barter_value' => ! empty($d['is_barter']) && isset($d['barter_value']) ? (int) round($d['barter_value'] * 100) : null,
            'draft_required' => ! empty($d['draft_required']) ?: null, 'client_id' => $client?->id,
            'venue_type' => $d['venue_type'] ?? null, 'venue_address' => isset($d['venue_address']) ? strip_tags($d['venue_address']) : null,
            'venue_lat' => isset($d['venue_lat']) ? round((float) $d['venue_lat'], 6) : null, 'venue_lng' => isset($d['venue_lng']) ? round((float) $d['venue_lng'], 6) : null,
            'venue_accuracy_m' => isset($d['venue_accuracy']) ? (int) $d['venue_accuracy'] : null,
        ], fn ($v) => $v !== null));

        app(\App\Domain\Growth\Interests::class)->record($r->user('web'), 'book', \App\Domain\Growth\Interests::ofCreator($creator));
        app(\App\Domain\Analytics\Analytics::class)->track('booking.request', $r->user('web'), ['booking' => $b->id, 'src' => \App\Http\Middleware\Attribution::current()]);

        return redirect()->route('brand.bookings.show', $b)->with('success', __('ui.booking.requested'));
    }

    public function show(Request $r, Booking $booking)
    {
        $this->mine($r, $booking);

        return Inertia::render('App/Brand/BookingShow', $this->present->detail($booking, 'brand') + [
            'wallet' => app(Wallets::class)->for($r->user('web'))->balance,
            'gateway' => ['driver' => (string) setting('payments.gateway', 'fake'), 'key' => config('services.razorpay.key')],
            'firstOffer' => $this->firstOffer($r, $booking),
        ]);
    }

    /** Automatic first-booking discount shown in checkout (the same rule BookingService::checkout applies). */
    private function firstOffer(Request $r, Booking $booking): ?array
    {
        if (! in_array($booking->state, ['accepted', 'payment_pending'], true) || $booking->is_barter) {
            return null;
        }
        $off = app(\App\Domain\Pricing\FairPrice::class)->firstBookingDiscount($r->user('web'), (int) $booking->quoted_rate);
        if ($off <= 0) {
            return null;
        }
        $bd = app(Pricing::class)->breakdown($booking->quoted_rate, $booking->influencer, 0, $off);

        return ['discount' => $off, 'total' => $bd->brandPaysTotal, 'label' => __('ui.pricing.first_booking_label')];
    }

    public function acceptCounter(Request $r, Booking $booking)
    {
        $this->mine($r, $booking);
        $this->bookings->accept($r->user('web'), $booking);

        return $this->ok(__('ui.booking.counter_accepted'));
    }

    public function coupon(Request $r, Booking $booking, Coupons $coupons, Pricing $pricing)
    {
        $this->mine($r, $booking);
        $code = (string) $r->validate(['code' => 'required|string|max:30'])['code'];
        try {
            [$c, $discount] = $coupons->quote($code, $r->user('web'), 'booking', $booking->quoted_rate);
        } catch (ValidationException $e) {
            return response()->json(['ok' => false, 'message' => collect($e->errors())->flatten()->first()], 422);
        }
        $first = app(\App\Domain\Pricing\FairPrice::class)->firstBookingDiscount($r->user('web'), (int) $booking->quoted_rate);
        if ($first >= $discount) {
            return response()->json(['ok' => false, 'message' => __('ui.pricing.offer_better')], 422);
        }
        $bd = $pricing->breakdown($booking->quoted_rate, $booking->influencer, 0, $discount);

        return response()->json(['ok' => true, 'discount' => $discount, 'total' => $bd->brandPaysTotal, 'label' => $c->description ?: $c->code]);
    }

    public function checkout(Request $r, Booking $booking)
    {
        $this->mine($r, $booking);
        $d = $r->validate(['coupon' => 'nullable|string|max:30', 'wallet' => 'boolean', 'agree' => 'accepted']);
        $res = $this->bookings->checkout($r->user('web'), $booking, $d['coupon'] ?? null, (bool) ($d['wallet'] ?? false));
        if (! empty($res['paid'])) {
            return response()->json(['paid' => true, 'redirect' => route('brand.bookings.show', $booking)]);
        }

        return response()->json($res + ['fake_url' => isset($res['payment']) && ($res['checkout']['driver'] ?? '') === 'fake' ? route('payments.fake', $res['payment']) : null]);
    }

    public function approve(Request $r, Booking $booking)
    {
        $this->mine($r, $booking);
        $this->bookings->approve($r->user('web'), $booking);

        return $this->ok(__('ui.booking.approved'));
    }

    public function revision(Request $r, Booking $booking)
    {
        $this->mine($r, $booking);
        $max = (int) ($booking->rateCard?->revisions ?? setting('commerce.default_revisions', 1));
        $used = $booking->events()->where('to_state', 'revision_requested')->count();
        if ($used >= $max && ! $r->boolean('force')) {
            return $this->fail(__('ui.booking.no_revisions_left'));
        }
        $this->bookings->requestRevision($r->user('web'), $booking, strip_tags((string) $r->validate(['feedback' => 'required|string|min:5|max:2000'])['feedback']));

        return $this->ok(__('ui.booking.revision_sent'));
    }

    public function cancel(Request $r, Booking $booking)
    {
        $this->mine($r, $booking);
        $this->bookings->cancel($r->user('web'), $booking, strip_tags((string) $r->validate(['reason' => 'required|string|max:500'])['reason']));

        return $this->ok(__('ui.booking.cancelled'));
    }

    public function dispute(Request $r, Booking $booking)
    {
        $this->mine($r, $booking);
        $d = $r->validate(['reason' => 'required|in:not_delivered,poor_quality,wrong_content,late,fraud,other', 'description' => 'required|string|min:20|max:5000', 'links' => 'nullable|array|max:5', 'links.*' => 'url']);
        $dispute = $this->bookings->dispute($r->user('web'), $booking, $d['reason'], strip_tags($d['description']));
        foreach ($d['links'] ?? [] as $url) {
            DisputeEvidence::create(['dispute_id' => $dispute->id, 'uploader_type' => 'brand', 'uploader_id' => $r->user('web')->id, 'url' => $url]);
        }

        return $this->ok(__('ui.booking.disputed'));
    }

    public function review(Request $r, Booking $booking, Reviews $reviews)
    {
        $this->mine($r, $booking);
        $d = $r->validate(['rating' => 'required|integer|between:1,5', 'comment' => 'nullable|string|max:1500']);
        $reviews->leave($r->user('web'), $booking, $d['rating'], isset($d['comment']) ? strip_tags($d['comment']) : null);

        return $this->ok(__('ui.review.thanks'));
    }
}
