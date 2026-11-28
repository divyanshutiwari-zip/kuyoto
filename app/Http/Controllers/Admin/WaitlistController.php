<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Models\NotificationTemplate;
use App\Models\WaitlistEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

/** Pre-launch waitlist: live list, referral leaderboard, batch invites, CSV export. */
class WaitlistController extends Controller
{
    public function index(Request $r)
    {
        $q = WaitlistEntry::query()->when($r->query('role'), fn ($w, $v) => $w->where('role', $v))
            ->when($r->query('city'), fn ($w, $v) => $w->where('city', 'like', '%'.addcslashes($v, '%_').'%'))
            ->when($r->query('invited') === '1', fn ($w) => $w->whereNotNull('invited_at'))->when($r->query('invited') === '0', fn ($w) => $w->whereNull('invited_at'))
            ->when($r->query('q'), fn ($w, $s) => $w->where(fn ($x) => $x->where('name', 'like', '%'.addcslashes($s, '%_').'%')->orWhere('email', 'like', '%'.addcslashes($s, '%_').'%')->orWhere('instagram', 'like', '%'.addcslashes($s, '%_').'%')));

        return Inertia::render('Admin/Waitlist', [
            'items' => $q->orderBy('score')->paginate(50)->withQueryString()->through(fn ($e) => ['id' => $e->id, 'name' => $e->name, 'email' => $e->email, 'phone' => $e->phone, 'role' => $e->role, 'city' => $e->city,
                'instagram' => $e->instagram, 'referrals' => $e->referrals_count, 'score' => $e->score, 'batch' => $e->batch, 'invited' => $e->invited_at?->toDateString(), 'at' => $e->created_at?->toDateString()]),
            'stats' => ['total' => WaitlistEntry::count(), 'creators' => WaitlistEntry::where('role', 'creator')->count(), 'brands' => WaitlistEntry::where('role', 'brand')->count(),
                'invited' => WaitlistEntry::whereNotNull('invited_at')->count(), 'today' => WaitlistEntry::where('created_at', '>=', now()->startOfDay())->count(),
                'referred' => WaitlistEntry::whereNotNull('referred_by')->count()],
            'cities' => WaitlistEntry::whereNotNull('city')->selectRaw('city, COUNT(*) c')->groupBy('city')->orderByDesc('c')->limit(15)->pluck('c', 'city'),
            'daily' => WaitlistEntry::where('created_at', '>=', now()->subDays(29)->startOfDay())->selectRaw('DATE(created_at) d, COUNT(*) c')->groupBy('d')->pluck('c', 'd'),
            'top' => WaitlistEntry::orderByDesc('referrals_count')->limit(10)->get(['name', 'city', 'referrals_count', 'role']),
            'nextBatch' => (int) WaitlistEntry::max('batch') + 1, 'filters' => $r->only('role', 'city', 'invited', 'q'),
        ]);
    }

    public function invite(Request $r)
    {
        $d = $r->validate(['count' => 'required|integer|min:1|max:2000', 'role' => 'nullable|in:creator,brand', 'city' => 'nullable|string|max:80']);
        $batch = (int) WaitlistEntry::max('batch') + 1;
        $rows = WaitlistEntry::whereNull('invited_at')->when($d['role'] ?? null, fn ($q, $v) => $q->where('role', $v))->when($d['city'] ?? null, fn ($q, $v) => $q->where('city', $v))
            ->orderBy('score')->limit($d['count'])->get();
        foreach ($rows as $e) {
            $e->update(['batch' => $batch, 'invited_at' => now()]);
            $link = url($e->role === 'creator' ? '/creator/register' : '/register').'?invite='.$e->referral_code;
            $tpl = NotificationTemplate::where('key', 'waitlist.invited')->where('channel', 'email')->where('locale', 'en')->where('is_active', true)->first();
            $vars = ['{name}' => $e->name, '{link}' => $link, '{site}' => (string) setting('site.name', 'Kuyoto')];
            $subject = strtr($tpl?->subject ?: 'You\'re in — your {site} invite', $vars);
            $body = strtr($tpl?->body ?: "Hi {name},\n\nYour spot is ready. Create your account here:\n{link}\n\n— Team {site}", $vars);
            rescue(fn () => Mail::raw($body, fn ($m) => $m->to($e->email)->subject($subject)), null, true);
        }
        app(Audit::class)->log('waitlist.invited', null, null, ['batch' => $batch, 'count' => $rows->count()]);

        return $this->ok($rows->count()." invite(s) sent as batch #$batch.");
    }

    public function export(Request $r)
    {
        app(Audit::class)->log('waitlist.export');

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Email', 'Phone', 'Role', 'City', 'Instagram', 'Referrals', 'Position score', 'Batch', 'Invited', 'Joined', 'Consent']);
            WaitlistEntry::orderBy('score')->chunk(1000, function ($rows) use ($out) {
                foreach ($rows as $e) {
                    fputcsv($out, array_map(fn ($v) => preg_replace('/^([=+\-@])/', "'$1", (string) $v), [$e->name, $e->email, $e->phone, $e->role, $e->city, $e->instagram, $e->referrals_count, $e->score, $e->batch, $e->invited_at, $e->created_at, $e->consent ? 'yes' : 'no']));
                }
            });
            fclose($out);
        }, 'waitlist-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }
}
