<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Registry;
use App\Domain\Analytics\Analytics;
use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\Appeal;
use App\Models\Booking;
use App\Models\BlogPost;
use App\Models\Dispute;
use App\Models\Influencer;
use App\Models\Location;
use App\Models\Page;
use App\Models\Payout;
use App\Models\Report;
use App\Models\SponsoredPostOrder;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Verification;
use App\Models\WaitlistEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __construct(private readonly Analytics $analytics) {}

    public function index(Request $r)
    {
        $range = in_array($r->query('range'), ['7', '30', '90', '365'], true) ? (int) $r->query('range') : 30;
        $to = now();
        $from = now()->subDays($range)->startOfDay();
        $prevFrom = (clone $from)->subDays($range);

        return Inertia::render('Admin/Dashboard', [
            'range' => $range,
            'kpis' => $this->analytics->kpis($from, $to),
            'previous' => $this->analytics->kpis($prevFrom, $from),
            'series' => ['gmv' => $this->analytics->series('gmv', $range > 90 ? 90 : $range), 'signups' => $this->analytics->series('signups', $range > 90 ? 90 : $range)],
            'queues' => $this->queues(),
            'cityHeat' => $this->analytics->cityHeat(12),
            'topEarners' => $this->analytics->topEarners(8),
            'categoryRevenue' => $this->analytics->categoryRevenue(),
            'recentBookings' => Booking::with(['user:id,name,business_name', 'influencer:id,name,username'])->latest()->limit(8)->get()
                ->map(fn ($b) => ['id' => $b->public_id, 'title' => $b->title, 'state' => $b->state, 'brand' => $b->user?->business_name ?: $b->user?->name, 'creator' => $b->influencer?->name, 'amount' => $b->quoted_rate, 'at' => $b->created_at?->diffForHumans()]),
            'waitlist' => ['total' => WaitlistEntry::count(), 'today' => WaitlistEntry::where('created_at', '>=', now()->startOfDay())->count()],
        ]);
    }

    private function queues(): array
    {
        return [
            ['key' => 'verifications', 'label' => 'Verifications', 'icon' => 'fa-id-card', 'count' => Verification::where('status', 'pending')->count(), 'route' => 'admin.verifications', 'can' => 'verification.view'],
            ['key' => 'appeals', 'label' => 'Appeals', 'icon' => 'fa-scale-balanced', 'count' => Appeal::where('status', 'open')->count(), 'route' => 'admin.trust', 'can' => 'trust.view'],
            ['key' => 'reports', 'label' => 'Reports', 'icon' => 'fa-flag', 'count' => Report::where('status', 'open')->count(), 'route' => 'admin.trust', 'can' => 'trust.view'],
            ['key' => 'disputes', 'label' => 'Disputes', 'icon' => 'fa-gavel', 'count' => Dispute::whereIn('status', ['open', 'under_review'])->count(), 'route' => 'admin.disputes', 'can' => 'disputes.view'],
            ['key' => 'payouts', 'label' => 'Payouts', 'icon' => 'fa-money-bill-transfer', 'count' => Payout::where('status', 'requested')->count(), 'route' => 'admin.finance.payouts', 'can' => 'finance.view'],
            ['key' => 'ads', 'label' => 'Ads to review', 'icon' => 'fa-rectangle-ad', 'count' => Ad::where('status', 'in_review')->count(), 'route' => 'admin.ads', 'can' => 'ads.view'],
            ['key' => 'sponsored', 'label' => 'Sponsored posts', 'icon' => 'fa-newspaper', 'count' => SponsoredPostOrder::where('status', 'in_review')->count(), 'route' => 'admin.sponsored', 'can' => 'ads.view'],
            ['key' => 'tickets', 'label' => 'Support tickets', 'icon' => 'fa-headset', 'count' => SupportTicket::whereIn('status', ['open', 'awaiting_admin'])->count(), 'route' => 'admin.support', 'can' => 'support.view'],
            ['key' => 'towns', 'label' => 'Suggested towns', 'icon' => 'fa-location-dot', 'count' => Location::where('is_approved', false)->count(), 'route' => 'admin.r.index', 'params' => ['resource' => 'location', 'f_is_approved' => '0'], 'can' => 'catalog.edit'],
        ];
    }

    public function analytics(Request $r)
    {
        $from = Carbon::parse($r->query('from', now()->subDays(30)->toDateString()))->startOfDay();
        $to = Carbon::parse($r->query('to', now()->toDateString()))->endOfDay();
        $days = max(1, min(365, $from->diffInDays($to) + 1));

        return Inertia::render('Admin/Analytics', [
            'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'kpis' => $this->analytics->kpis($from, $to),
            'series' => collect(['gmv', 'signups', 'bookings', 'revenue'])->mapWithKeys(fn ($m) => [$m => rescue(fn () => $this->analytics->series($m, (int) $days), [], false)]),
            'funnel' => $this->funnel($from, $to),
            'sources' => $this->sources($from, $to), 'wizard' => $this->wizard($from, $to),
            'cityHeat' => $this->analytics->cityHeat(30), 'categoryRevenue' => $this->analytics->categoryRevenue(), 'topEarners' => $this->analytics->topEarners(20),
        ]);
    }

    /** v1.7: where signups and booking requests come from (first-touch UTM / referrer). */
    private function sources($from, $to): array
    {
        $rows = \App\Models\AnalyticsEvent::whereIn('name', ['auth.register', 'booking.request'])->whereBetween('created_at', [$from, $to])->latest('id')->limit(20000)->get(['name', 'props']);
        $out = [];
        foreach ($rows as $e) {
            $p = is_array($e->props) ? $e->props : (json_decode((string) $e->props, true) ?: []);
            $s = (string) ($p['src']['s'] ?? 'unknown');
            $out[$s] ??= ['source' => $s, 'medium' => $p['src']['m'] ?? null, 'signups' => 0, 'bookings' => 0];
            $out[$s][$e->name === 'auth.register' ? 'signups' : 'bookings']++;
        }
        usort($out, fn ($a, $b) => ($b['signups'] + $b['bookings']) <=> ($a['signups'] + $a['bookings']));

        return array_slice(array_values($out), 0, 12);
    }

    /** v1.7: how many people reach each step of the booking sheet. */
    private function wizard($from, $to): array
    {
        $rows = \App\Models\AnalyticsEvent::where('name', 'wizard.step')->whereBetween('created_at', [$from, $to])->limit(50000)->get(['props', 'session_hash']);
        $steps = [0 => [], 1 => [], 2 => [], 3 => []];
        foreach ($rows as $e) {
            $p = is_array($e->props) ? $e->props : (json_decode((string) $e->props, true) ?: []);
            $st = (int) ($p['step'] ?? 0);
            if (isset($steps[$st])) {
                $steps[$st][$e->session_hash.'|'.($p['creator'] ?? '')] = 1;
            }
        }
        $labels = ['Package', 'Brief', 'Where & when', 'Review'];
        $list = array_map(fn ($i) => ['label' => $labels[$i], 'value' => count($steps[$i])], array_keys($steps));
        $list[] = ['label' => 'Sent', 'value' => \App\Models\AnalyticsEvent::where('name', 'booking.request')->whereBetween('created_at', [$from, $to])->count()];

        return $list;
    }

    private function funnel(Carbon $from, Carbon $to): array
    {
        $ev = fn (string $n) => \App\Models\AnalyticsEvent::where('name', $n)->whereBetween('created_at', [$from, $to])->count();

        return [
            ['label' => 'Profile views', 'value' => $ev('profile.view')], ['label' => 'Booking requests', 'value' => Booking::whereBetween('created_at', [$from, $to])->count()],
            ['label' => 'Accepted', 'value' => Booking::whereBetween('created_at', [$from, $to])->whereNotIn('state', ['requested', 'rejected', 'expired'])->count()],
            ['label' => 'Paid', 'value' => Booking::whereBetween('paid_at', [$from, $to])->count()], ['label' => 'Completed', 'value' => Booking::whereBetween('completed_at', [$from, $to])->count()],
        ];
    }

    /** Cmd+K global search across people, bookings, pages, settings and admin screens. */
    public function search(Request $r)
    {
        $q = trim((string) $r->query('q'));
        $a = $r->user('admin');
        $out = [];
        if (mb_strlen($q) >= 2) {
            $like = '%'.addcslashes($q, '%_').'%';
            if ($a->allows('creators.view')) {
                foreach (Influencer::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('username', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like))->limit(6)->get(['public_id', 'name', 'username']) as $i) {
                    $out[] = ['group' => 'Creators', 'label' => $i->name, 'hint' => '@'.$i->username, 'url' => route('admin.creators.show', $i->public_id), 'icon' => 'fa-star'];
                }
            }
            if ($a->allows('brands.view')) {
                foreach (User::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('business_name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like))->limit(6)->get(['public_id', 'name', 'business_name', 'email']) as $u) {
                    $out[] = ['group' => 'Brands', 'label' => $u->business_name ?: $u->name, 'hint' => $u->email, 'url' => route('admin.brands.show', $u->public_id), 'icon' => 'fa-store'];
                }
            }
            if ($a->allows('bookings.view')) {
                foreach (Booking::where('public_id', 'like', $like)->orWhere('title', 'like', $like)->limit(5)->get(['public_id', 'title', 'state']) as $b) {
                    $out[] = ['group' => 'Bookings', 'label' => $b->title, 'hint' => $b->state, 'url' => route('admin.bookings.show', $b->public_id), 'icon' => 'fa-calendar-check'];
                }
            }
            if ($a->allows('cms.view')) {
                foreach (Page::where('slug', 'like', $like)->orWhere('title', 'like', $like)->limit(5)->get(['id', 'slug', 'title']) as $p) {
                    $out[] = ['group' => 'Pages', 'label' => $p->t('title'), 'hint' => '/'.$p->slug, 'url' => route('admin.cms.builder', $p->id), 'icon' => 'fa-file-lines'];
                }
            }
            if ($a->allows('settings.view')) {
                foreach (\App\Models\Setting::where('label', 'like', $like)->orWhere('key', 'like', $like)->limit(6)->get(['group', 'key', 'label']) as $s) {
                    $out[] = ['group' => 'Settings', 'label' => $s->label, 'hint' => $s->group.'.'.$s->key, 'url' => route('admin.settings', $s->group).'#'.$s->key, 'icon' => 'fa-sliders'];
                }
            }
            foreach (Registry::nav($a) as $n) {
                if (stripos($n['label'], $q) !== false) {
                    $out[] = ['group' => 'Screens', 'label' => $n['label'], 'hint' => $n['group'], 'url' => route('admin.r.index', $n['slug']), 'icon' => $n['icon']];
                }
            }
        }

        return response()->json(['results' => $out]);
    }

    /** Async options for relation pickers. */
    public function lookup(Request $r, string $type)
    {
        $q = trim((string) $r->query('q'));
        $like = '%'.addcslashes($q, '%_').'%';
        $id = $r->query('id');
        $rows = match ($type) {
            'creators' => Influencer::when($id, fn ($w) => $w->whereKey($id), fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', $like)->orWhere('username', 'like', $like)))->limit(20)->get(['id', 'name', 'username'])->map(fn ($m) => ['value' => $m->id, 'label' => $m->name.' (@'.$m->username.')']),
            'brands' => User::when($id, fn ($w) => $w->whereKey($id), fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', $like)->orWhere('business_name', 'like', $like)->orWhere('email', 'like', $like)))->limit(20)->get(['id', 'name', 'business_name'])->map(fn ($m) => ['value' => $m->id, 'label' => $m->business_name ?: $m->name]),
            'locations' => Location::with('parent:id,name')->when($id, fn ($w) => $w->whereKey($id), fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', $like)->orWhere('pincode', 'like', $like)))->limit(20)->get(['id', 'name', 'type', 'parent_id'])->map(fn ($m) => ['value' => $m->id, 'label' => $m->name.($m->parent ? ', '.$m->parent->name : '').' · '.$m->type]),
            'pages' => Page::when($id, fn ($w) => $w->whereKey($id), fn ($w) => $w->where('slug', 'like', $like))->limit(20)->get(['id', 'slug', 'title'])->map(fn ($m) => ['value' => $m->id, 'label' => $m->t('title').' (/'.$m->slug.')']),
            'posts' => BlogPost::when($id, fn ($w) => $w->whereKey($id), fn ($w) => $w->where('slug', 'like', $like))->limit(20)->get(['id', 'slug', 'title'])->map(fn ($m) => ['value' => $m->id, 'label' => $m->t('title')]),
        };

        return response()->json(['options' => $rows->values()]);
    }
}
