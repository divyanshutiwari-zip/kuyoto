<?php

namespace App\Http\Controllers\Creator;

use App\Domain\Booking\BookingPresenter;
use App\Domain\Booking\BookingService;
use App\Domain\Booking\BookingStateMachine;
use App\Domain\Media\MediaService;
use App\Domain\Trust\Reviews;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\DisputeEvidence;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Creator bookings as a kanban (New → In progress → Delivered → Paid) with one-tap actions. */
class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings, private readonly BookingPresenter $present) {}

    public function index(Request $r)
    {
        $c = $r->user('influencer');
        $rows = Booking::with(['user:id,name,business_name,logo_path', 'financials', 'influencer:id'])->where('influencer_id', $c->id)
            ->where(fn ($q) => $q->whereIn('state', BookingStateMachine::OPEN_STATES)->orWhere('updated_at', '>=', now()->subDays(60)))->latest('updated_at')->limit(200)->get();

        return Inertia::render('App/Creator/Bookings', [
            'columns' => collect(['new', 'in_progress', 'delivered', 'paid', 'closed'])->mapWithKeys(fn ($col) => [$col => $rows->filter(fn ($b) => BookingStateMachine::column($b->state) === $col)->values()->map(fn ($b) => $this->present->card($b, 'creator'))]),
            'view' => $r->query('view', 'board'),
        ]);
    }

    public function show(Request $r, Booking $booking)
    {
        $this->own($booking->influencer_id === $r->user('influencer')->id);

        return Inertia::render('App/Creator/BookingShow', $this->present->detail($booking, 'creator') + ['commissionDue' => (int) $r->user('influencer')->commission_due]);
    }

    public function act(Request $r, Booking $booking, string $action, MediaService $media, Reviews $reviews)
    {
        $c = $r->user('influencer');
        $this->own($booking->influencer_id === $c->id);
        $msg = match ($action) {
            'accept' => tap(__('ui.booking.accepted'), fn () => $this->bookings->accept($c, $booking)),
            'counter' => tap(__('ui.booking.countered'), function () use ($r, $c, $booking) {
                $d = $r->validate(['rate' => 'required|numeric|min:'.((int) setting('commerce.min_rate', 50000) / 100), 'note' => 'nullable|string|max:500']);
                $this->bookings->counter($c, $booking, (int) round($d['rate'] * 100), isset($d['note']) ? strip_tags($d['note']) : null);
            }),
            'reject' => tap(__('ui.booking.rejected'), fn () => $this->bookings->reject($c, $booking, strip_tags((string) $r->input('reason', '')) ?: null)),
            'start' => tap(__('ui.booking.started'), fn () => $this->bookings->start($c, $booking)),
            'deliver' => tap(__('ui.booking.delivered'), function () use ($r, $c, $booking, $media) {
                $d = $r->validate(['url' => 'nullable|required_without:file|url|max:255', 'file' => 'nullable|file|max:20480|mimes:jpg,jpeg,png,webp,pdf,mp4,mov', 'note' => 'nullable|string|max:2000']);
                $path = $r->file('file') ? ($r->file('file')->getMimeType() === 'application/pdf' || str_starts_with((string) $r->file('file')->getMimeType(), 'image/')
                    ? $media->document($r->file('file'), 'deliverables/'.$booking->id) : $r->file('file')->store('deliverables/'.$booking->id, config('kuyoto.private_disk'))) : null;
                $this->bookings->deliver($c, $booking, ['kind' => $path ? 'file' : 'link', 'url' => $d['url'] ?? null, 'file_path' => $path, 'note' => isset($d['note']) ? strip_tags($d['note']) : null]);
            }),
            'cancel' => tap(__('ui.booking.cancelled'), fn () => $this->bookings->cancel($c, $booking, strip_tags((string) $r->validate(['reason' => 'required|string|max:500'])['reason']))),
            'dispute' => tap(__('ui.booking.disputed'), function () use ($r, $c, $booking) {
                $d = $r->validate(['reason' => 'required|in:not_paid,scope_change,abusive,fraud,other', 'description' => 'required|string|min:20|max:5000', 'links' => 'nullable|array|max:5', 'links.*' => 'url']);
                $dispute = $this->bookings->dispute($c, $booking, $d['reason'], strip_tags($d['description']));
                foreach ($d['links'] ?? [] as $u) {
                    DisputeEvidence::create(['dispute_id' => $dispute->id, 'uploader_type' => 'creator', 'uploader_id' => $c->id, 'url' => $u]);
                }
            }),
            'review' => tap(__('ui.review.thanks'), function () use ($r, $c, $booking, $reviews) {
                $d = $r->validate(['rating' => 'required|integer|between:1,5', 'comment' => 'nullable|string|max:1500']);
                $reviews->leave($c, $booking, $d['rating'], isset($d['comment']) ? strip_tags($d['comment']) : null);
            }),
        };

        return $this->ok($msg);
    }
}
