<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Booking\BookingService;
use App\Domain\Booking\BookingStateMachine;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Dispute;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    public function index(Request $r)
    {
        $q = Booking::with(['user:id,name,business_name', 'influencer:id,name,username', 'financials'])
            ->when($r->query('state'), fn ($w, $s) => $w->where('state', $s))
            ->when($r->query('q'), fn ($w, $s) => $w->where(fn ($x) => $x->where('public_id', 'like', '%'.addcslashes($s, '%_').'%')->orWhere('title', 'like', '%'.addcslashes($s, '%_').'%')));

        return Inertia::render('Admin/Bookings/Index', [
            'items' => $q->latest()->paginate(30)->withQueryString()->through(fn (Booking $b) => ['id' => $b->public_id, 'title' => $b->title, 'state' => $b->state, 'brand' => $b->user?->business_name ?: $b->user?->name,
                'creator' => $b->influencer?->name, 'rate' => $b->quoted_rate, 'total' => $b->financials?->brand_pays_total, 'revenue' => $b->financials?->platform_revenue, 'at' => $b->created_at?->toDateString(), 'due' => $b->due_date?->toDateString()]),
            'states' => BookingStateMachine::states(), 'filters' => $r->only('state', 'q'),
            'counts' => Booking::selectRaw('state, COUNT(*) c')->groupBy('state')->pluck('c', 'state'),
        ]);
    }

    public function show(Booking $booking)
    {
        $b = $booking->load(['user', 'influencer', 'financials', 'events' => fn ($q) => $q->orderBy('created_at'), 'deliverableItems', 'reviews', 'disputes.evidence']);

        return Inertia::render('Admin/Bookings/Show', [
            'booking' => [...$b->only('public_id', 'title', 'brief', 'deliverables', 'state', 'quoted_rate', 'counter_rate', 'usage_rights_days', 'cancel_reason', 'offline'),
                'due' => $b->due_date?->toDateString(), 'paid_at' => $b->paid_at?->toDayDateTimeString(), 'auto_approve_at' => $b->auto_approve_at?->toDayDateTimeString(),
                'brand' => ['id' => $b->user?->public_id, 'name' => $b->user?->business_name ?: $b->user?->name], 'creator' => ['id' => $b->influencer?->public_id, 'name' => $b->influencer?->name, 'username' => $b->influencer?->username]],
            'financials' => $b->financials?->toArray(),
            'events' => $b->events->map(fn ($e) => ['from' => $e->from_state, 'to' => $e->to_state, 'by' => $e->actor_type, 'note' => $e->note, 'at' => $e->created_at?->toDayDateTimeString()]),
            'deliverables' => $b->deliverableItems->map(fn ($d) => $d->only('kind', 'url', 'note', 'version', 'status', 'feedback')),
            'disputes' => $b->disputes->map(fn ($d) => [...$d->only('public_id', 'reason', 'description', 'status', 'resolution_note', 'refund_amount', 'raised_by_type'), 'evidence' => $d->evidence->map(fn ($e) => $e->only('note', 'url', 'uploader_type'))]),
            'messages' => $b->conversation()->first()?->messages()->latest()->limit(50)->get(['sender_type', 'body', 'is_flagged', 'created_at'])->reverse()->values() ?? [],
        ]);
    }

    public function act(Request $r, Booking $booking, string $action)
    {
        $admin = $r->user('admin');
        $d = $r->validate(['reason' => 'nullable|string|max:500', 'amount' => 'nullable|numeric|min:0']);
        match ($action) {
            'cancel' => $this->bookings->cancel($admin, $booking, $d['reason'] ?? 'Cancelled by admin'),
            'release' => $this->bookings->approve(null, $booking),
            'refund' => $this->bookings->refund($booking, (int) round(((float) ($d['amount'] ?? 0)) * 100) ?: (int) $booking->financials?->brand_pays_total, $d['reason'] ?? 'Admin refund', $admin),
            'note' => $booking->events()->create(['from_state' => $booking->state, 'to_state' => $booking->state, 'actor_type' => 'admin', 'actor_id' => $admin->id, 'note' => $d['reason'] ?? '']),
        };
        app(Audit::class)->log('admin.booking.'.$action, $booking, null, $d);

        return $this->ok('Done.');
    }

    public function disputes(Request $r)
    {
        $status = $r->query('status', 'open');

        return Inertia::render('Admin/Bookings/Disputes', [
            'items' => Dispute::with(['booking.user:id,name,business_name', 'booking.influencer:id,name', 'booking.financials', 'evidence'])
                ->when($status !== 'all', fn ($q) => $q->whereIn('status', $status === 'open' ? ['open', 'under_review'] : [$status]))->latest()->paginate(20)->withQueryString()
                ->through(fn ($d) => ['id' => $d->public_id, 'reason' => $d->reason, 'description' => $d->description, 'status' => $d->status, 'by' => $d->raised_by_type, 'at' => $d->created_at?->diffForHumans(),
                    'booking' => ['id' => $d->booking?->public_id, 'title' => $d->booking?->title, 'brand' => $d->booking?->user?->business_name ?: $d->booking?->user?->name, 'creator' => $d->booking?->influencer?->name, 'paid' => $d->booking?->financials?->brand_pays_total],
                    'evidence' => $d->evidence->map(fn ($e) => $e->only('note', 'url', 'uploader_type')), 'resolution' => $d->resolution_note, 'refund' => $d->refund_amount]),
            'status' => $status,
        ]);
    }

    public function resolve(Request $r, Dispute $dispute)
    {
        $d = $r->validate(['outcome' => 'required|in:release_to_creator,full_refund,partial_refund,redo', 'refund' => 'nullable|numeric|min:0', 'note' => 'required|string|max:2000']);
        $this->bookings->resolveDispute($dispute, $d['outcome'], (int) round(((float) ($d['refund'] ?? 0)) * 100), $d['note'], $r->user('admin'));

        return $this->ok('Dispute resolved.');
    }
}
