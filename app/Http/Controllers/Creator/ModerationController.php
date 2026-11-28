<?php

namespace App\Http\Controllers\Creator;

use App\Http\Controllers\Controller;
use App\Models\Appeal;
use App\Models\Strike;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

/** Moderation centre: why you got a strike, what happens next, and an appeal the owner reviews. */
class ModerationController extends Controller
{
    public function index(Request $r)
    {
        $c = $r->user('influencer');

        return Inertia::render('App/Creator/Moderation', [
            'status' => ['account' => $c->status, 'reason' => $c->status_reason, 'hidden_until' => $c->hidden_until?->isFuture() ? $c->hidden_until->toDayDateTimeString() : null],
            'strikes' => Strike::where('influencer_id', $c->id)->latest()->get()->map(fn ($s) => ['id' => $s->id, 'reason' => $s->reason, 'source' => $s->source, 'action' => $s->action, 'active' => $s->is_active && (! $s->expires_at || $s->expires_at->isFuture()),
                'expires' => $s->expires_at?->toDateString(), 'at' => $s->created_at?->toDayDateTimeString(), 'appeal' => Appeal::where('strike_id', $s->id)->latest()->first()?->only('status', 'admin_note')]),
            'ladder' => ['warn' => (int) setting('trust.strike_warn_at', 1), 'hide' => (int) setting('trust.strike_hide_at', 2), 'suspend' => (int) setting('trust.strike_suspend_at', 3), 'hide_days' => (int) setting('trust.hide_days', 7), 'expiry' => (int) setting('trust.strike_expiry_days', 90)],
            'policy' => setting('trust.policy_'.app()->getLocale()) ?: setting('trust.policy_en'),
            'canEmail' => (bool) setting('trust.appeal_email'),
        ]);
    }

    public function appeal(Request $r, Strike $strike)
    {
        $c = $r->user('influencer');
        $this->own($strike->influencer_id === $c->id);
        abort_if(Appeal::where('strike_id', $strike->id)->whereIn('status', ['open'])->exists(), 422, __('ui.moderation.appeal_open'));
        $d = $r->validate(['message' => 'required|string|min:20|max:2000', 'email_admin' => 'boolean']);
        Appeal::create(['strike_id' => $strike->id, 'influencer_id' => $c->id, 'message' => strip_tags($d['message']), 'email_admin' => (bool) ($d['email_admin'] ?? false), 'status' => 'open']);
        if (! empty($d['email_admin']) && ($to = setting('trust.appeal_email'))) {
            rescue(fn () => Mail::raw("Appeal from @{$c->username}\n\nStrike: {$strike->reason}\n\n".strip_tags($d['message']), fn ($m) => $m->to($to)->subject('Kuyoto appeal: @'.$c->username)), null, true);
        }

        return $this->ok(__('ui.moderation.appeal_sent'));
    }
}
