<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** "Me" tab of the phone app: profile header, quick numbers and every account screen as list rows. */
class MeController extends Controller
{
    public function show(Request $r)
    {
        $creator = $r->user('influencer');
        $brand = $creator ? null : $r->user('web');
        $u = $creator ?? $brand;
        abort_unless($u, 403);
        $q = Booking::query()->where($creator ? 'influencer_id' : 'user_id', $u->id);
        $done = (clone $q)->whereIn('state', ['approved', 'completed', 'payout_released', 'resolved'])->count();
        $active = (clone $q)->whereIn('state', ['requested', 'countered', 'accepted', 'payment_pending', 'paid', 'in_progress', 'delivered', 'revision_requested'])->count();

        return Inertia::render('App/Me', [
            'summary' => [
                'city' => $u->city?->name,
                'email' => $u->email,
                'email_ok' => (bool) $u->email_verified_at,
                'phone_ok' => (bool) $u->phone_verified_at,
                'verified' => $creator ? (bool) $creator->is_verified : (bool) ($u->phone_verified_at && $u->email_verified_at),
                'active' => $active,
                'done' => $done,
                'rating' => $creator ? round((float) $creator->rating, 1) : null,
                'member_since' => $u->created_at?->format('M Y'),
            ],
        ]);
    }
}
