<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NotificationController extends Controller
{
    use ResolvesActor;

    public function index(Request $r)
    {
        $me = $this->actor($r);
        $items = $me->notifications()->latest()->paginate(30);

        return Inertia::render('App/Notifications', ['items' => $items->through(fn ($n) => ['id' => $n->id, 'event' => $n->data['event'] ?? '', 'title' => $n->data['title'] ?? '', 'body' => $n->data['body'] ?? '',
            'url' => $n->data['url'] ?? null, 'read' => (bool) $n->read_at, 'at' => $n->created_at?->diffForHumans()]), 'area' => $this->area($r)]);
    }

    public function read(Request $r)
    {
        $me = $this->actor($r);
        $ids = (array) $r->input('ids', []);
        ($ids ? $me->unreadNotifications()->whereIn('id', $ids) : $me->unreadNotifications())->update(['read_at' => now()]);
        app(\App\Domain\Notify\Pulse::class)->bump($me);

        return back();
    }
}
