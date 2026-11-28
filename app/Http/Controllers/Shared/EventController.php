<?php

namespace App\Http\Controllers\Shared;

use App\Domain\Ledger\Wallets;
use App\Domain\Payments\PaymentService;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventTicket;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Events & meetups (flag `events`). Public listing + tickets inside both apps. Events are managed in Superadmin → Events. */
class EventController extends Controller
{
    use ResolvesActor;

    public static function card(Event $e): array
    {
        return ['slug' => $e->slug, 'title' => $e->title, 'city' => $e->city?->label(), 'venue' => $e->venue, 'starts' => $e->starts_at->format('D, d M Y · g:i A'), 'date' => $e->starts_at->toDateString(),
            'price' => (int) $e->price, 'cover' => media_url($e->cover_path), 'left' => $e->seatsLeft(), 'audience' => $e->audience, 'past' => $e->starts_at->isPast()];
    }

    public function publicIndex()
    {
        app(\App\Domain\Seo\Seo::class)->set(['title' => __('ui.events.title'), 'description' => __('ui.events.desc')]);

        return Inertia::render('Public/Events', ['events' => Event::with('city')->where('is_published', true)->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->limit(60)->get()->map(fn ($e) => self::card($e)), 'event' => null]);
    }

    public function publicShow(Request $r, Event $event)
    {
        abort_unless($event->is_published, 404);
        app(\App\Domain\Seo\Seo::class)->set(['title' => $event->title, 'description' => mb_substr(strip_tags((string) $event->description), 0, 150), 'image' => media_url($event->cover_path)]);
        $area = $r->user('influencer') ? 'creator' : ($r->user('web') ? 'brand' : null);

        return Inertia::render('Public/Events', ['events' => [], 'event' => self::card($event->load('city')) + ['description' => $event->description, 'buy' => $area ? ($area === 'creator' ? '/creator' : '/app').'/events?event='.$event->slug : null]]);
    }

    public function index(Request $r)
    {
        $me = $this->actor($r);
        $aud = $this->area($r);
        $open = $r->query('event') ? Event::with('city')->where('is_published', true)->where('slug', $r->query('event'))->first() : null;

        return Inertia::render('App/Events', ['area' => $aud,
            'events' => Event::with('city')->where('is_published', true)->whereIn('audience', [$aud, 'all'])->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->limit(60)->get()->map(fn ($e) => self::card($e) + ['description' => $e->description]),
            'tickets' => EventTicket::with('event.city')->where('buyer_type', $me->getMorphClass())->where('buyer_id', $me->id)->whereIn('status', ['paid', 'checked_in'])->latest()->limit(30)->get()
                ->map(fn ($t) => ['code' => $t->public_id, 'qty' => $t->qty, 'status' => $t->status, 'event' => $t->event ? self::card($t->event) : null])->filter(fn ($t) => $t['event'])->values(),
            'open' => $open ? self::card($open) + ['description' => $open->description] : null,
            'wallet' => $aud === 'brand' ? (int) app(Wallets::class)->for($me)->balance : null]);
    }

    public function buy(Request $r, Event $event, PaymentService $payments)
    {
        $me = $this->actor($r);
        abort_unless($event->is_published && $event->starts_at->isFuture() && in_array($event->audience, [$this->area($r), 'all'], true), 404);
        $qty = (int) $r->validate(['qty' => 'required|integer|min:1|max:10', 'wallet' => 'boolean'])['qty'];
        $left = $event->seatsLeft();
        abort_if($left !== null && $left < $qty, 422, __('ui.events.sold_out'));
        $ticket = EventTicket::create(['event_id' => $event->id, 'buyer_type' => $me->getMorphClass(), 'buyer_id' => $me->id, 'qty' => $qty, 'amount' => (int) $event->price * $qty, 'status' => 'pending']);
        if ($ticket->amount === 0) {
            self::confirm($ticket);

            return response()->json(['ok' => true, 'paid' => true, 'message' => __('ui.events.booked')]);
        }
        if ($r->boolean('wallet') && $this->area($r) === 'brand') {
            try {
                $payments->payFromWallet($ticket, $me, $ticket->amount);
            } catch (\Throwable) {
                abort(422, __('ui.wallet.insufficient'));
            }

            return response()->json(['ok' => true, 'paid' => true, 'message' => __('ui.events.booked')]);
        }
        $res = $payments->start($ticket, $me, $ticket->amount);

        return response()->json($res + ['fake_url' => ($res['checkout']['driver'] ?? '') === 'fake' ? route('payments.fake', $res['payment']) : null]);
    }

    public static function confirm(EventTicket $t): void
    {
        if ($t->status !== 'pending') {
            return;
        }
        $t->update(['status' => 'paid']);
        if ($t->buyer) {
            app(\App\Domain\Notify\Notifier::class)->send($t->buyer, 'event.ticket', ['title' => $t->event?->title, 'url' => url(($t->buyer instanceof \App\Models\Influencer ? '/creator' : '/app').'/events')]);
        }
    }
}
