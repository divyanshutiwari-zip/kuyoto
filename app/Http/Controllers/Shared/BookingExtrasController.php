<?php

namespace App\Http\Controllers\Shared;

use App\Domain\Booking\BookingExtras;
use App\Domain\Booking\BookingService;
use App\Domain\Media\MediaService;
use App\Domain\Notify\Notifier;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingDraft;
use App\Models\BookingMetric;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Booking add-ons for both apps. Each action checks who is asking and whether the feature is on. */
class BookingExtrasController extends Controller
{
    use ResolvesActor;

    private function mine(Request $r, Booking $b): object
    {
        $me = $this->actor($r);
        $this->own($me instanceof User ? $b->user_id === $me->id : $b->influencer_id === $me->id);

        return $me;
    }

    private function need(string $flag, object $me): void
    {
        abort_unless(feature($flag, $me), 404);
    }

    // ----- Draft approval -----
    public function draft(Request $r, Booking $booking, MediaService $media, Notifier $notify)
    {
        $me = $this->mine($r, $booking);
        abort_unless($this->area($r) === 'creator' && $booking->draft_required && in_array($booking->state, ['paid', 'in_progress', 'revision_requested'], true), 404);
        $d = $r->validate(['url' => 'nullable|required_without:file|url|max:255', 'file' => 'nullable|file|max:20480|mimes:jpg,jpeg,png,webp,pdf,mp4,mov', 'note' => 'nullable|string|max:2000']);
        abort_if($booking->drafts()->where('status', 'pending')->exists(), 422, __('ui.draft.pending'));
        $path = $r->file('file') ? $r->file('file')->store('drafts/'.$booking->id, config('kuyoto.private_disk')) : null;
        $booking->drafts()->create(['url' => $d['url'] ?? null, 'file_path' => $path, 'note' => isset($d['note']) ? strip_tags($d['note']) : null, 'status' => 'pending']);
        $notify->send($booking->user, 'draft.submitted', ['creator' => $me->name, 'title' => $booking->title, 'url' => route('brand.bookings.show', $booking)]);

        return $this->ok(__('ui.draft.sent'));
    }

    public function draftReview(Request $r, Booking $booking, Notifier $notify)
    {
        $me = $this->mine($r, $booking);
        abort_unless($this->area($r) === 'brand', 404);
        $d = $r->validate(['decision' => 'required|in:approved,changes', 'feedback' => 'nullable|required_if:decision,changes|string|max:2000']);
        $draft = $booking->drafts()->where('status', 'pending')->latest('id')->firstOrFail();
        $draft->update(['status' => $d['decision'], 'feedback' => isset($d['feedback']) ? strip_tags($d['feedback']) : null]);
        $notify->send($booking->influencer, 'draft.reviewed', ['brand' => $me->business_name ?: $me->name, 'status' => $d['decision'] === 'approved' ? 'approved' : 'changes needed', 'url' => route('creator.bookings.show', $booking)]);

        return $this->ok($d['decision'] === 'approved' ? __('ui.draft.approved') : __('ui.draft.changes'));
    }

    public function draftFile(Request $r, Booking $booking, BookingDraft $draft)
    {
        $this->mine($r, $booking);
        abort_unless($draft->booking_id === $booking->id && $draft->file_path, 404);

        return Storage::disk(config('kuyoto.private_disk'))->download($draft->file_path);
    }

    /** Delivered file (photo / PDF / video) — only the brand and creator of this booking can open it. */
    public function deliverableFile(Request $r, Booking $booking, \App\Models\Deliverable $deliverable)
    {
        $this->mine($r, $booking);
        abort_unless($deliverable->booking_id === $booking->id && $deliverable->file_path, 404);
        foreach ([config('kuyoto.private_disk'), config('kuyoto.media_disk', 'public'), 'public'] as $disk) {
            if ($disk && Storage::disk($disk)->exists($deliverable->file_path)) {
                return Storage::disk($disk)->response($deliverable->file_path);
            }
        }
        abort(404);
    }

    // ----- Results -----
    public function metrics(Request $r, Booking $booking, MediaService $media)
    {
        $me = $this->mine($r, $booking);
        $this->need('reports', $me);
        abort_unless($this->area($r) === 'creator' && in_array($booking->state, ['delivered', 'approved', 'payout_released', 'completed'], true), 404);
        $rules = collect(['views', 'reach', 'likes', 'comments', 'shares', 'saves', 'clicks'])->mapWithKeys(fn ($k) => [$k => 'nullable|integer|min:0|max:2000000000'])->all();
        $d = $r->validate($rules + ['screenshot' => 'nullable|image|max:8192']);
        $shot = $r->file('screenshot') ? $media->document($r->file('screenshot'), 'metrics/'.$booking->id) : null;
        BookingMetric::updateOrCreate(['booking_id' => $booking->id], collect($d)->except('screenshot')->all() + array_filter(['screenshot_path' => $shot]) + ['reported_at' => now()]);

        return $this->ok(__('ui.report.saved'));
    }

    // ----- Store visit check-in -----
    public function checkin(Request $r, Booking $booking, BookingExtras $x)
    {
        $me = $this->mine($r, $booking);
        $this->need('visit_checkin', $me);
        abort_unless($this->area($r) === 'creator' && $x->hasVisit($booking) && ! $booking->checkin_at && in_array($booking->state, ['paid', 'in_progress'], true), 404);
        $d = $r->validate(['lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180']);
        $brand = $booking->user;
        $shop = $brand->shop_lat ? [(float) $brand->shop_lat, (float) $brand->shop_lng] : null;
        $booking->forceFill(['checkin_lat' => $d['lat'], 'checkin_lng' => $d['lng'], 'checkin_at' => now(),
            'checkin_distance_m' => $shop ? BookingExtras::distance((float) $d['lat'], (float) $d['lng'], $shop[0], $shop[1]) : null])->save();

        return $this->ok(__('ui.checkin.done'));
    }

    public function shopLocation(Request $r)
    {
        $d = $r->validate(['lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180']);
        $r->user('web')->forceFill(['shop_lat' => $d['lat'], 'shop_lng' => $d['lng']])->save();

        return $this->ok(__('ui.checkin.shop_saved'));
    }

    // ----- Agreement -----
    public function agreement(Request $r, Booking $booking)
    {
        $me = $this->mine($r, $booking);
        $this->need('agreements', $me);
        abort_unless($booking->isPaid(), 404);
        $booking->load(['user', 'influencer.city', 'financials', 'events']);
        $ev = fn (string $state) => $booking->events->firstWhere('to_state', $state)?->created_at;

        return Pdf::loadView('pdf.agreement', ['b' => $booking, 'f' => $booking->financials, 'viewer' => $this->area($r), 'accepted' => $ev('accepted'), 'paid' => $ev('paid'),
            'site' => setting('site.legal_name', setting('site.name', 'Kuyoto'))])->download('agreement-'.$booking->public_id.'.pdf');
    }

    // ----- Barter + repeat (brand) -----
    public function confirmBarter(Request $r, Booking $booking, BookingService $bookings)
    {
        $me = $this->mine($r, $booking);
        abort_unless($this->area($r) === 'brand', 404);
        $bookings->confirmBarter($me, $booking);

        return $this->ok(__('ui.barter.confirmed'));
    }

    public function repeat(Request $r, Booking $booking, BookingService $bookings)
    {
        $me = $this->mine($r, $booking);
        abort_unless($this->area($r) === 'brand' && $booking->state === 'completed' && ! $booking->is_barter, 404);
        $this->need('repeat_booking', $me);
        $d = $r->validate(['brief' => 'nullable|string|min:10|max:5000', 'due_date' => 'nullable|date|after:today']);
        $card = $booking->rateCard && $booking->rateCard->is_active ? $booking->rateCard : null;
        $new = $bookings->request($me, $booking->influencer, array_filter(['rate_card_id' => $card?->id, 'rate' => $card ? null : (int) $booking->quoted_rate, 'title' => $booking->title,
            'brief' => isset($d['brief']) ? strip_tags($d['brief']) : $booking->brief, 'deliverables' => $booking->deliverables, 'due_date' => $d['due_date'] ?? null, 'repeat_of_id' => $booking->id,
            'draft_required' => $booking->draft_required, 'client_id' => $booking->client_id], fn ($v) => $v !== null));

        return redirect()->route('brand.bookings.show', $new)->with('success', __('ui.booking.requested'));
    }
}
