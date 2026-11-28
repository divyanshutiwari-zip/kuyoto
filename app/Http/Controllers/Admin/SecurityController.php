<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Booking\BookingService;
use App\Domain\Security\Shield;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/** Superadmin → Security: attacks blocked, banned IPs, and booking requests held by the fake-booking check. */
class SecurityController extends Controller
{
    public function index(Request $r, Shield $shield)
    {
        $type = $r->query('type');
        $events = DB::table('security_events')->when($type, fn ($q) => $q->where('type', $type))->orderByDesc('id')->limit(100)->get()
            ->map(fn ($e) => ['id' => $e->id, 'type' => $e->type, 'ip' => $e->ip, 'path' => $e->path, 'who' => $e->actor_type ? $e->actor_type.' #'.$e->actor_id : null, 'meta' => json_decode((string) $e->meta, true), 'at' => $e->created_at]);
        $counts = DB::table('security_events')->where('created_at', '>=', now()->subDay())->select('type', DB::raw('count(*) as n'))->groupBy('type')->pluck('n', 'type');
        $held = Booking::with(['user:id,name,business_name,email,phone,phone_verified_at,created_at', 'influencer:id,name,username'])->whereNotNull('held_for_review_at')->where('state', 'requested')
            ->latest()->limit(50)->get()->map(fn ($b) => ['id' => $b->public_id, 'title' => $b->title, 'brief' => mb_substr((string) $b->brief, 0, 300), 'score' => $b->risk_score, 'reasons' => $b->risk_reasons ?? [],
                'brand' => ['name' => $b->user?->business_name ?: $b->user?->name, 'email' => $b->user?->email, 'phone' => $b->user?->phone, 'phone_ok' => (bool) $b->user?->phone_verified_at, 'joined' => $b->user?->created_at?->diffForHumans()],
                'creator' => $b->influencer?->name, 'at' => $b->created_at?->diffForHumans()]);

        return Inertia::render('Admin/Security', ['events' => $events, 'counts' => $counts, 'banned' => $shield->bannedList(), 'held' => $held, 'type' => $type]);
    }

    public function review(Request $r, string $booking, BookingService $svc)
    {
        $d = $r->validate(['approve' => 'required|boolean', 'note' => 'nullable|string|max:300']);
        $b = Booking::where('public_id', $booking)->firstOrFail();
        $svc->review($b, (bool) $d['approve'], $d['note'] ?? null);

        return back()->with('success', $d['approve'] ? 'Released to the creator.' : 'Request turned down.');
    }

    public function ban(Request $r, Shield $shield)
    {
        $d = $r->validate(['ip' => 'required|ip', 'minutes' => 'nullable|integer|min:1|max:525600', 'unban' => 'boolean']);
        $r->boolean('unban') ? $shield->unban($d['ip']) : $shield->ban($d['ip'], (int) ($d['minutes'] ?? 1440), 'manual');

        return back()->with('success', $r->boolean('unban') ? "{$d['ip']} unbanned." : "{$d['ip']} banned.");
    }
}
