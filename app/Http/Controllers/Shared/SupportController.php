<?php

namespace App\Http\Controllers\Shared;

use App\Domain\Media\MediaService;
use App\Http\Controllers\Controller;
use App\Models\HelpArticle;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SupportController extends Controller
{
    use ResolvesActor;

    public const CATEGORIES = ['booking', 'payment', 'payout', 'account', 'verification', 'moderation', 'ads', 'bug', 'other'];

    public function index(Request $r)
    {
        $me = $this->actor($r);

        return Inertia::render('App/Support/Index', [
            'tickets' => SupportTicket::where('requester_type', $me->getMorphClass())->where('requester_id', $me->id)->latest()->get()
                ->map(fn ($t) => ['id' => $t->public_id, 'subject' => $t->subject, 'category' => $t->category, 'status' => $t->status, 'at' => ($t->last_reply_at ?? $t->created_at)?->diffForHumans()]),
            'categories' => self::CATEGORIES, 'articles' => HelpArticle::where('is_published', true)->whereIn('category', [$this->area($r) === 'creator' ? 'creators' : 'brands', 'payments'])->orderBy('sort')->limit(8)->get(['slug', 'title'])
                ->map(fn ($a) => ['slug' => $a->slug, 'title' => $a->t('title')]),
            'whatsapp' => setting('site.support_whatsapp'), 'area' => $this->area($r), 'bot' => feature('support_bot'),
        ]);
    }

    /** Quick answers from help articles — tried before a ticket is opened. */
    public function ask(Request $r, \App\Domain\Support\HelpBot $bot)
    {
        $q = $r->validate(['q' => 'required|string|min:3|max:300'])['q'];

        return response()->json(['ok' => true, 'answers' => $bot->answer($q, $this->area($r), app()->getLocale())]);
    }

    public function store(Request $r, MediaService $media)
    {
        $me = $this->actor($r);
        $d = $r->validate(['subject' => 'required|string|max:140', 'category' => 'required|in:'.implode(',', self::CATEGORIES), 'body' => 'required|string|max:5000', 'file' => 'nullable|file|max:5120|mimes:jpg,jpeg,png,webp,pdf']);
        $t = SupportTicket::create(['requester_type' => $me->getMorphClass(), 'requester_id' => $me->id, 'subject' => strip_tags($d['subject']), 'category' => $d['category'], 'status' => 'awaiting_admin',
            'priority' => in_array($d['category'], ['payment', 'payout'], true) ? 'high' : 'normal', 'last_reply_at' => now()]);
        $t->replies()->create(['author_type' => $me->getMorphClass(), 'author_id' => $me->id, 'body' => strip_tags($d['body']), 'attachment_path' => $r->file('file') ? $media->document($r->file('file'), 'support') : null]);

        return redirect($this->r($r, 'support.show', $t))->with('success', __('ui.support.created'));
    }

    public function show(Request $r, SupportTicket $ticket)
    {
        $me = $this->actor($r);
        $this->own($ticket->requester_type === $me->getMorphClass() && $ticket->requester_id === $me->id);
        $ticket->load('replies');

        return Inertia::render('App/Support/Show', ['ticket' => ['id' => $ticket->public_id, 'subject' => $ticket->subject, 'status' => $ticket->status, 'category' => $ticket->category],
            'replies' => $ticket->replies->where('is_internal', false)->sortBy('created_at')->values()->map(fn ($x) => ['body' => $x->body, 'team' => $x->author_type === 'admin', 'at' => $x->created_at?->toDayDateTimeString()]),
            'area' => $this->area($r)]);
    }

    public function reply(Request $r, SupportTicket $ticket)
    {
        $me = $this->actor($r);
        $this->own($ticket->requester_type === $me->getMorphClass() && $ticket->requester_id === $me->id);
        $d = $r->validate(['body' => 'required|string|max:5000', 'close' => 'boolean']);
        $ticket->replies()->create(['author_type' => $me->getMorphClass(), 'author_id' => $me->id, 'body' => strip_tags($d['body'])]);
        $ticket->update(['status' => ! empty($d['close']) ? 'resolved' : 'awaiting_admin', 'last_reply_at' => now()]);

        return $this->ok(__('ui.support.replied'));
    }
}
