<?php

namespace App\Http\Controllers\Creator;

use App\Domain\Growth\Levels;
use App\Http\Controllers\Controller;
use App\Models\AvailabilityBlock;
use App\Models\Booking;
use App\Models\CreatorLink;
use App\Models\WalletTransaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Creator add-ons: link-in-bio, calendar, auto-reply, level, income certificate. Each one has its own feature flag. */
class GrowthController extends Controller
{
    // ---------- Link in bio ----------
    public function links(Request $r)
    {
        $c = $r->user('influencer');

        return Inertia::render('App/Creator/Links', [
            'links' => CreatorLink::where('influencer_id', $c->id)->orderBy('sort')->get(['id', 'label', 'url', 'icon', 'clicks', 'is_active']),
            'url' => route('bio.show', $c->username), 'max' => (int) setting('addons.bio_max_links', 12),
        ]);
    }

    public function saveLink(Request $r)
    {
        $c = $r->user('influencer');
        $d = $r->validate(['id' => 'nullable|integer', 'label' => 'required|string|max:80', 'url' => 'required|url|starts_with:https://,http://|max:255', 'icon' => 'nullable|string|max:40', 'is_active' => 'boolean']);
        $data = ['label' => strip_tags($d['label']), 'url' => $d['url'], 'icon' => $d['icon'] ?? null, 'is_active' => (bool) ($d['is_active'] ?? true)];
        if (! empty($d['id'])) {
            CreatorLink::where('influencer_id', $c->id)->findOrFail($d['id'])->update($data);
        } else {
            abort_if(CreatorLink::where('influencer_id', $c->id)->count() >= (int) setting('addons.bio_max_links', 12), 422, __('ui.plan.limit_reached'));
            CreatorLink::create($data + ['influencer_id' => $c->id, 'sort' => (int) CreatorLink::where('influencer_id', $c->id)->max('sort') + 1]);
        }

        return $this->ok(__('ui.common.saved'));
    }

    public function sortLinks(Request $r)
    {
        foreach (array_values((array) $r->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids']) as $i => $id) {
            CreatorLink::where('influencer_id', $r->user('influencer')->id)->whereKey($id)->update(['sort' => $i]);
        }

        return $this->ok(__('ui.common.saved'));
    }

    public function removeLink(Request $r, int $link)
    {
        CreatorLink::where('influencer_id', $r->user('influencer')->id)->findOrFail($link)->delete();

        return $this->ok(__('ui.common.deleted'));
    }

    // ---------- Calendar ----------
    public function calendar(Request $r)
    {
        $c = $r->user('influencer');
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $r->query('month')) ? \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $r->query('month').'-01')->startOfMonth() : now()->startOfMonth();
        $from = $month->copy()->subDays(7);
        $to = $month->copy()->endOfMonth()->addDays(7);

        return Inertia::render('App/Creator/Calendar', [
            'month' => $month->format('Y-m'),
            'bookings' => Booking::with('user:id,name,business_name')->where('influencer_id', $c->id)->whereNotNull('due_date')->whereBetween('due_date', [$from, $to])
                ->whereNotIn('state', ['cancelled', 'rejected', 'expired', 'refunded'])->get()
                ->map(fn ($b) => ['id' => $b->public_id, 'title' => $b->title, 'brand' => $b->user?->business_name ?: $b->user?->name, 'date' => $b->due_date->toDateString(), 'state' => $b->state]),
            'blocks' => AvailabilityBlock::where('influencer_id', $c->id)->where('ends_on', '>=', $from)->where('starts_on', '<=', $to)->get()
                ->map(fn ($x) => ['id' => $x->id, 'from' => $x->starts_on->toDateString(), 'to' => $x->ends_on->toDateString(), 'reason' => $x->reason]),
            'feed' => route('calendar.ics', [$c->username, self::feedToken($c)]),
        ]);
    }

    public static function feedToken(object $c): string
    {
        return substr(hash_hmac('sha256', 'cal:'.$c->id.':'.$c->password, (string) config('app.key')), 0, 32);
    }

    // ---------- Auto-reply + saved replies ----------
    public function replies(Request $r)
    {
        $c = $r->user('influencer');
        $d = $r->validate(['auto_reply' => 'nullable|string|max:500', 'quick_replies' => 'nullable|array|max:8', 'quick_replies.*' => 'string|max:300']);
        $prefs = (array) $c->dashboard_prefs;
        $prefs['auto_reply'] = isset($d['auto_reply']) ? trim(strip_tags($d['auto_reply'])) : '';
        $prefs['quick_replies'] = array_values(array_filter(array_map(fn ($x) => trim(strip_tags($x)), $d['quick_replies'] ?? [])));
        $mod = app(\App\Domain\Moderation\Moderation::class);
        foreach ([$prefs['auto_reply'], ...$prefs['quick_replies']] as $text) {
            if ($text !== '' && $mod->findings($text)) {
                return $this->fail(__('ui.moderation.contact_found'));
            }
        }
        $c->forceFill(['dashboard_prefs' => $prefs])->save();

        return $this->ok(__('ui.common.saved'));
    }

    // ---------- Barter ----------
    public function barter(Request $r)
    {
        $r->user('influencer')->forceFill(['accepts_barter' => (bool) $r->validate(['accepts' => 'required|boolean'])['accepts']])->save();

        return $this->ok(__('ui.common.saved'));
    }

    // ---------- Tracked sales links ----------
    public function trackedLinks(Request $r)
    {
        $rows = \App\Models\TrackedLink::with('user:id,name,business_name')->withCount('conversions')->withSum('conversions as sales', 'amount')
            ->withSum(['conversions as due' => fn ($q) => $q->where('status', 'due')], 'commission')->withSum(['conversions as paid' => fn ($q) => $q->where('status', 'paid')], 'commission')
            ->where('influencer_id', $r->user('influencer')->id)->latest()->get();

        return Inertia::render('App/TrackedLinks', ['area' => 'creator', 'creators' => [], 'default_percent' => 0,
            'links' => $rows->map(fn ($l) => ['id' => $l->id, 'url' => route('track.go', $l->code), 'target' => $l->target_url, 'percent' => (float) $l->commission_percent, 'clicks' => (int) $l->clicks, 'orders' => (int) $l->conversions_count,
                'sales' => (int) $l->sales, 'due' => (int) $l->due, 'paid' => (int) $l->paid, 'active' => (bool) $l->is_active, 'brand' => $l->user?->business_name ?: $l->user?->name])]);
    }

    // ---------- Level ----------
    public function level(Request $r, Levels $levels)
    {
        $c = $r->user('influencer');
        $levels->recompute($c);

        return Inertia::render('App/Creator/Level', $levels->progress($c->fresh()) + ['commission' => app(\App\Domain\Pricing\Pricing::class)->rule($c)->commissionPercent]);
    }

    // ---------- Income certificate ----------
    public function certificate(Request $r)
    {
        $c = $r->user('influencer');
        $fy = preg_match('/^(\d{4})-\d{2}$/', (string) $r->query('fy'), $m) ? (int) $m[1] : (now()->month >= 4 ? now()->year : now()->year - 1);
        $from = \Illuminate\Support\Carbon::create($fy, 4, 1)->startOfDay();
        $to = $from->copy()->addYear()->subSecond();
        $wallet = app(\App\Domain\Ledger\Wallets::class)->for($c);
        $rows = WalletTransaction::where('wallet_id', $wallet->id)->where('reason', 'earning_released')->whereBetween('created_at', [$from, $to])
            ->selectRaw(sql_month('created_at').' m, SUM(amount) v, COUNT(*) n')->groupBy('m')->orderBy('m')->get();
        $tds = (int) \App\Models\TdsRecord::where('influencer_id', $c->id)->where('financial_year', $fy.'-'.substr((string) ($fy + 1), 2))->sum('tds');
        $data = ['creator' => $c, 'fy' => $fy.'-'.substr((string) ($fy + 1), 2), 'from' => $from, 'to' => $to, 'rows' => $rows, 'total' => (int) $rows->sum('v'), 'count' => (int) $rows->sum('n'), 'tds' => $tds,
            'number' => 'KY-INC-'.$fy.'-'.str_pad((string) $c->id, 6, '0', STR_PAD_LEFT), 'site' => setting('site.legal_name', setting('site.name', 'Kuyoto'))];
        if ($r->attributes->get('api') && ! $r->boolean('pdf')) {
            return response()->json(['ok' => true, 'data' => ['fy' => $data['fy'], 'total' => $data['total'], 'bookings' => $data['count'], 'tds' => $tds, 'months' => $rows]]);
        }

        return Pdf::loadView('pdf.income-certificate', $data)->download('income-certificate-'.$data['fy'].'.pdf');
    }
}
