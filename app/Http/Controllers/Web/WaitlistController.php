<?php

namespace App\Http\Controllers\Web;

use App\Domain\Api\ApiKeys;
use App\Domain\Cms\CmsData;
use App\Domain\Security\Turnstile;
use App\Http\Controllers\Controller;
use App\Models\WaitlistEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** Waitlist with viral referral loop: every friend who joins moves you up N places (Settings → Waitlist). */
class WaitlistController extends Controller
{
    public function store(Request $r)
    {
        $d = $r->validate(['role' => 'required|in:creator,brand', 'name' => 'required|string|min:2|max:80', 'email' => 'required|email:rfc|max:190', 'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'city' => 'nullable|string|max:80', 'instagram' => ['nullable', 'regex:/^@?[A-Za-z0-9_.]{1,30}$/'], 'consent' => 'accepted', 'ref' => 'nullable|alpha_num|max:12', 'company' => 'nullable|max:0']);
        app(Turnstile::class)->verify($r);
        $email = strtolower($d['email']);
        if ($existing = WaitlistEntry::where('email', $email)->first()) {
            return redirect()->route('waitlist.show', $existing)->with('success', __('ui.waitlist.already'));
        }
        $entry = DB::transaction(function () use ($d, $email, $r) {
            $referrer = ! empty($d['ref']) ? WaitlistEntry::where('referral_code', strtoupper($d['ref']))->lockForUpdate()->first() : null;
            $e = WaitlistEntry::create(['role' => $d['role'], 'name' => strip_tags($d['name']), 'email' => $email, 'phone' => $d['phone'] ?? null, 'city' => isset($d['city']) ? Str::title(strip_tags($d['city'])) : null,
                'instagram' => isset($d['instagram']) ? ltrim($d['instagram'], '@') : null, 'referral_code' => $this->code(), 'referred_by' => $referrer?->id, 'consent' => true, 'ip' => $r->ip()]);
            $e->recomputeScore();
            // Self-referral & same-IP farming guard.
            if ($referrer && $referrer->ip !== $r->ip()) {
                $referrer->increment('referrals_count');
                $referrer->recomputeScore();
            }

            return $e;
        });
        app(CmsData::class)->flush();
        rescue(fn () => app(ApiKeys::class)->dispatch('waitlist.joined', ['role' => $entry->role, 'city' => $entry->city]), null, false);

        return redirect()->route('waitlist.show', $entry)->with('success', __('ui.waitlist.joined'));
    }

    private function code(): string
    {
        do {
            $c = strtoupper(Str::random(8));
        } while (WaitlistEntry::where('referral_code', $c)->exists());

        return $c;
    }

    public function show(WaitlistEntry $entry, CmsData $cms)
    {
        $perks = [];
        $page = \App\Models\Page::where('slug', setting('waitlist.page_slug', 'waitlist'))->first();
        $sec = $page?->sections()->where('type', 'waitlist_form')->first();
        if ($sec) {
            $perks = $sec->data()['perks'] ?? [];
        }

        return Inertia::render('Public/WaitlistStatus', [
            'entry' => ['name' => $entry->name, 'role' => $entry->role, 'position' => $entry->position(), 'total' => WaitlistEntry::where('role', $entry->role)->count(),
                'referrals' => $entry->referrals_count, 'code' => $entry->referral_code, 'invited' => (bool) $entry->invited_at,
                'link' => url('/?ref='.$entry->referral_code), 'jump' => (int) setting('waitlist.places_per_referral', 5)],
            'perks' => $perks, 'leaderboard' => $cms->leaderboard(),
            'share' => ['text' => strtr((string) setting('waitlist.share_text', 'Main Kuyoto ki waitlist me hoon — local creators book karne ka naya tareeka. Tum bhi join karo:'), [])],
        ]);
    }
}
