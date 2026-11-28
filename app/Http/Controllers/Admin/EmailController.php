<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Throwable;

/** Superadmin → Emails: what the site sent, a test-send to check SMTP, and links to edit templates. */
class EmailController extends Controller
{
    public function index(Request $r)
    {
        $q = EmailLog::query()->when($r->query('q'), fn ($w, $s) => $w->where(fn ($x) => $x->where('to', 'like', "%$s%")->orWhere('subject', 'like', "%$s%")));
        $canSeeAddr = $r->user('admin')->allows('emails.send') || $r->user('admin')->is_super;

        return Inertia::render('Admin/Emails', [
            'logs' => $q->latest('id')->paginate(30)->withQueryString()->through(fn ($e) => ['id' => $e->id, 'to' => $canSeeAddr ? $e->to : preg_replace('/(^.).*(@.*$)/', '$1•••$2', $e->to), 'subject' => $e->subject, 'mailer' => $e->mailer, 'status' => $e->status, 'at' => $e->created_at?->toDayDateTimeString()]),
            'stats' => ['today' => EmailLog::where('created_at', '>=', today())->count(), 'week' => EmailLog::where('created_at', '>=', now()->subDays(7))->count(), 'total' => EmailLog::count()],
            'mailer' => ['driver' => config('mail.default'), 'from' => config('mail.from.address'), 'real' => ! in_array(config('mail.default'), ['log', 'array'], true)],
            'q' => $r->query('q'),
        ]);
    }

    public function test(Request $r)
    {
        $d = $r->validate(['to' => 'required|email|max:190']);
        try {
            Mail::raw("This is a test email from Kuyoto (".config('app.url').").\nIf you can read this, email sending works.", fn ($m) => $m->to($d['to'])->subject('Kuyoto test email'));
        } catch (Throwable $e) {
            return back()->with('error', 'Could not send: '.mb_substr($e->getMessage(), 0, 200).' — check SMTP in Integrations & API keys.');
        }

        return back()->with('success', in_array(config('mail.default'), ['log', 'array'], true) ? 'Logged (mailer is “'.config('mail.default').'” — set up SMTP to really send).' : 'Test email sent to '.$d['to'].'.');
    }
}
