<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Notify\Notifier;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SupportController extends Controller
{
    public function index(Request $r)
    {
        $status = $r->query('status', 'open');
        $q = SupportTicket::with(['requester', 'assignedTo:id,name'])->when($status === 'open', fn ($w) => $w->whereIn('status', ['open', 'awaiting_admin']))
            ->when(! in_array($status, ['open', 'all'], true), fn ($w) => $w->where('status', $status))
            ->when($r->query('mine'), fn ($w) => $w->where('assigned_to', $r->user('admin')->id))
            ->when($r->query('priority'), fn ($w, $p) => $w->where('priority', $p));

        return Inertia::render('Admin/Support/Index', [
            'items' => $q->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")->latest('last_reply_at')->paginate(30)->withQueryString()
                ->through(fn ($t) => ['id' => $t->public_id, 'subject' => $t->subject, 'category' => $t->category, 'priority' => $t->priority, 'status' => $t->status,
                    'requester' => ['type' => $t->requester_type, 'name' => $t->requester?->business_name ?: $t->requester?->name], 'assigned' => $t->assignedTo?->name, 'at' => ($t->last_reply_at ?? $t->created_at)?->diffForHumans()]),
            'status' => $status, 'filters' => $r->only('mine', 'priority'),
        ]);
    }

    public function show(SupportTicket $ticket)
    {
        $ticket->load(['replies.author', 'requester']);

        return Inertia::render('Admin/Support/Show', [
            'ticket' => [...$ticket->only('public_id', 'subject', 'category', 'priority', 'status', 'assigned_to'), 'requester' => ['type' => $ticket->requester_type, 'name' => $ticket->requester?->business_name ?: $ticket->requester?->name,
                'email' => $ticket->requester?->email, 'id' => $ticket->requester?->public_id], 'at' => $ticket->created_at?->toDayDateTimeString()],
            'replies' => $ticket->replies->sortBy('created_at')->values()->map(fn ($x) => ['body' => $x->body, 'internal' => $x->is_internal, 'author' => $x->author_type === 'admin' ? ('Team · '.$x->author?->name) : ($x->author?->name ?? 'User'),
                'mine' => $x->author_type === 'admin', 'at' => $x->created_at?->toDayDateTimeString(), 'attachment' => (bool) $x->attachment_path]),
            'staff' => Admin::where('status', 'active')->get(['id', 'name']),
            'macros' => (array) setting('support.macros', []),
        ]);
    }

    public function reply(Request $r, SupportTicket $ticket)
    {
        $d = $r->validate(['body' => 'nullable|required_without_all:status,assigned_to,priority|string|max:10000', 'internal' => 'boolean', 'status' => 'nullable|in:open,awaiting_user,awaiting_admin,resolved,closed',
            'assigned_to' => 'nullable|exists:admins,id', 'priority' => 'nullable|in:low,normal,high,urgent']);
        if (! empty($d['body'])) {
            $ticket->replies()->create(['author_type' => 'admin', 'author_id' => $r->user('admin')->id, 'body' => strip_tags($d['body']), 'is_internal' => (bool) ($d['internal'] ?? false)]);
            if (empty($d['internal']) && $ticket->requester) {
                app(Notifier::class)->send($ticket->requester, 'support.replied', ['subject' => $ticket->subject, 'url' => $ticket->requester_type === 'influencer' ? route('creator.support.show', $ticket) : route('brand.support.show', $ticket)]);
            }
        }
        $ticket->update(array_filter(['status' => $d['status'] ?? (! empty($d['body']) && empty($d['internal']) ? 'awaiting_user' : null), 'assigned_to' => $d['assigned_to'] ?? null,
            'priority' => $d['priority'] ?? null, 'last_reply_at' => ! empty($d['body']) ? now() : null]));

        return $this->ok('Updated.');
    }
}
