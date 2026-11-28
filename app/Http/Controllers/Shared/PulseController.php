<?php

namespace App\Http\Controllers\Shared;

use App\Domain\Growth\Interests;
use App\Domain\Notify\Pulse;
use App\Domain\Notify\WebPush;
use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use Illuminate\Http\Request;

/** Live bell/toasts (cheap polling) + browser push subscribe/unsubscribe + "my interests". */
class PulseController extends Controller
{
    use ResolvesActor;

    public function pulse(Request $r, Pulse $pulse)
    {
        $me = $this->actor($r);
        $seen = (int) $r->query('v', 0);
        $data = $pulse->since($me, $seen, $r->query('after') ? (string) $r->query('after') : null);

        return response()->json($data ?? ['v' => $seen, 'same' => true])->header('Cache-Control', 'no-store');
    }

    public function subscribe(Request $r, WebPush $push)
    {
        abort_unless($push->enabled(), 404);
        $d = $r->validate(['endpoint' => ['required', 'url', 'max:2000', 'starts_with:https://'], 'keys.p256dh' => 'required|string|max:200', 'keys.auth' => 'required|string|max:100']);
        $me = $this->actor($r);
        $hash = hash('sha256', $d['endpoint']);
        // One browser = one row; if it belonged to someone else on a shared device, it moves to the current person.
        PushSubscription::where('endpoint_hash', $hash)->delete();
        PushSubscription::create(['subscriber_type' => $me->getMorphClass(), 'subscriber_id' => $me->getKey(), 'endpoint' => $d['endpoint'], 'endpoint_hash' => $hash,
            'keys' => ['p256dh' => $d['keys']['p256dh'], 'auth' => $d['keys']['auth']], 'device' => mb_substr((string) $r->userAgent(), 0, 120)]);
        // Keep at most 5 browsers per person.
        $keep = PushSubscription::where('subscriber_type', $me->getMorphClass())->where('subscriber_id', $me->getKey())->latest('id')->limit(5)->pluck('id');
        PushSubscription::where('subscriber_type', $me->getMorphClass())->where('subscriber_id', $me->getKey())->whereNotIn('id', $keep)->delete();
        $me->dashboard_prefs = array_replace_recursive((array) $me->dashboard_prefs, ['notify' => ['push' => true]]);
        $me->save();

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $r)
    {
        $me = $this->actor($r);
        $q = PushSubscription::where('subscriber_type', $me->getMorphClass())->where('subscriber_id', $me->getKey());
        if ($r->filled('endpoint')) {
            $q->where('endpoint_hash', hash('sha256', (string) $r->input('endpoint')));
        }
        $q->delete();

        return response()->json(['ok' => true]);
    }

    public function test(Request $r, WebPush $push)
    {
        $me = $this->actor($r);
        $n = $push->send($me, __('ui.notif.test_title'), __('ui.notif.test_body'), $this->area($r) === 'creator' ? '/creator' : '/app', ['tag' => 'test']);

        return response()->json(['sent' => $n]);
    }

    public function forgetInterests(Request $r, Interests $i)
    {
        $i->forget($this->actor($r));

        return back()->with('success', __('ui.notif.interests_cleared'));
    }
}
