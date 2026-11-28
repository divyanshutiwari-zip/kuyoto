<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Notify\Notifier;
use App\Http\Controllers\Controller;
use App\Models\Appeal;
use App\Models\Message;
use App\Models\Report;
use App\Models\Strike;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Contact-bypass strikes, appeals (owner decides), user reports, flagged chat messages. */
class TrustController extends Controller
{
    public function index(Request $r)
    {
        $tab = in_array($r->query('tab'), ['appeals', 'strikes', 'reports'], true) ? $r->query('tab') : 'appeals';

        return Inertia::render('Admin/Trust/Index', [
            'tab' => $tab,
            'appeals' => Appeal::with(['influencer:id,public_id,name,username,status', 'strike'])->where('status', $r->query('status', 'open'))->latest()->limit(100)->get()
                ->map(fn ($a) => ['id' => $a->id, 'message' => $a->message, 'status' => $a->status, 'at' => $a->created_at?->diffForHumans(), 'admin_note' => $a->admin_note,
                    'creator' => $a->influencer?->only('public_id', 'name', 'username', 'status'), 'strike' => $a->strike ? ['reason' => $a->strike->reason, 'action' => $a->strike->action, 'source' => $a->strike->source, 'findings' => $a->strike->findings] : null]),
            'strikes' => Strike::with('influencer:id,public_id,name,username')->latest()->limit(100)->get()
                ->map(fn ($s) => ['id' => $s->id, 'reason' => $s->reason, 'action' => $s->action, 'source' => $s->source, 'active' => $s->is_active, 'at' => $s->created_at?->diffForHumans(), 'creator' => $s->influencer?->only('public_id', 'name', 'username')]),
            'reports' => Report::with('reportable')->where('status', 'open')->latest()->limit(100)->get()
                ->map(fn ($p) => ['id' => $p->id, 'reason' => $p->reason, 'details' => $p->details, 'type' => $p->reportable_type, 'target' => $p->reportable?->name ?? $p->reportable?->title ?? ('#'.$p->reportable_id), 'by' => $p->reporter_type, 'at' => $p->created_at?->diffForHumans()]),
            'counts' => ['appeals' => Appeal::where('status', 'open')->count(), 'reports' => Report::where('status', 'open')->count(), 'strikes' => Strike::where('is_active', true)->count()],
        ]);
    }

    public function messages(Request $r)
    {
        return Inertia::render('Admin/Trust/Messages', ['items' => Message::with('conversation:id,public_id,user_id,influencer_id')->where('is_flagged', true)->latest()->paginate(40)
            ->through(fn ($m) => ['id' => $m->id, 'body' => $m->body, 'reason' => $m->flag_reason, 'sender' => $m->sender_type, 'conversation' => $m->conversation?->public_id, 'at' => $m->created_at?->toDayDateTimeString()])]);
    }

    public function appeal(Request $r, Appeal $appeal)
    {
        $d = $r->validate(['decision' => 'required|in:accepted,rejected', 'note' => 'nullable|string|max:1000']);
        $appeal->update(['status' => $d['decision'], 'admin_note' => $d['note'] ?? null, 'decided_by' => $r->user('admin')->id, 'decided_at' => now()]);
        if ($d['decision'] === 'accepted' && $appeal->strike) {
            $this->liftStrike($appeal->strike);
        }
        app(Notifier::class)->send($appeal->influencer, 'appeal.'.$d['decision'], ['note' => $d['note'] ?? '']);
        app(Audit::class)->log('trust.appeal.'.$d['decision'], $appeal);

        return $this->ok('Appeal '.$d['decision'].'.');
    }

    public function lift(Strike $strike)
    {
        $this->liftStrike($strike);
        app(Audit::class)->log('trust.strike.lifted', $strike);

        return $this->ok('Strike lifted.');
    }

    private function liftStrike(Strike $s): void
    {
        $s->update(['is_active' => false]);
        $c = $s->influencer;
        $remaining = $c->strikes()->where('is_active', true)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->count();
        if ($s->action === 'suspend' && $c->status === 'suspended' && $remaining < (int) setting('trust.strike_suspend_at', 3)) {
            $c->update(['status' => 'active', 'status_reason' => null]);
        }
        if ($s->action === 'hide' && $remaining < (int) setting('trust.strike_hide_at', 2)) {
            $c->update(['hidden_until' => null]);
        }
    }

    public function report(Request $r, Report $report)
    {
        $d = $r->validate(['decision' => 'required|in:resolved,dismissed', 'note' => 'nullable|string|max:255']);
        $report->update(['status' => $d['decision'], 'note' => $d['note'] ?? null, 'handled_by' => $r->user('admin')->id, 'handled_at' => now()]);

        return $this->ok('Report '.$d['decision'].'.');
    }
}
