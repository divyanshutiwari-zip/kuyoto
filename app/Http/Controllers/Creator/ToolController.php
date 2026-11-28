<?php

namespace App\Http\Controllers\Creator;

use App\Domain\Ai\AiService;
use App\Domain\Growth\Subscriptions;
use App\Domain\Settings\Entitlements;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\MediaKit;
use App\Models\MgmtContentItem;
use App\Models\MgmtDeal;
use App\Models\MgmtInvoice;
use App\Models\MgmtLedgerItem;
use App\Models\MgmtTask;
use App\Models\Plan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Creator management tool (paid, 14-day trial): content calendar, deal pipeline (incl. outside deals),
 * GST invoices to any client, income/expense ledger, tasks & reminders, media kit, AI captions, analytics.
 */
class ToolController extends Controller
{
    private const MODELS = ['content' => MgmtContentItem::class, 'deals' => MgmtDeal::class, 'invoices' => MgmtInvoice::class, 'ledger' => MgmtLedgerItem::class, 'tasks' => MgmtTask::class];

    private function access(Request $r): void
    {
        $c = $r->user('influencer');
        $ent = app(Entitlements::class);
        if (! feature('management_tool') || (! $ent->allows($c, 'tool.access') && ! $ent->inTrial($c))) {
            abort(redirect()->route('creator.tool')->with('error', __('ui.tool.locked')));
        }
    }

    public function index(Request $r)
    {
        $c = $r->user('influencer');
        $ent = app(Entitlements::class);
        $has = $ent->allows($c, 'tool.access') || $ent->inTrial($c);
        $trialPlan = Plan::where('slug', setting('tool.trial_plan', 'creator-pro'))->where('is_active', true)->first();

        return Inertia::render('App/Creator/Tool/Index', [
            'access' => $has && feature('management_tool'), 'trial' => $ent->inTrial($c), 'trialDays' => $trialPlan?->trial_days ?? 14,
            'canTrial' => $trialPlan && $trialPlan->trial_days > 0 && ! $c->subscriptions()->where('status', '!=', 'past_due')->exists(),
            'stats' => $has ? ['content' => MgmtContentItem::where('influencer_id', $c->id)->where('status', '!=', 'posted')->count(), 'deals' => MgmtDeal::where('influencer_id', $c->id)->whereNotIn('stage', ['won', 'lost'])->sum('value'),
                'unpaid' => MgmtInvoice::where('influencer_id', $c->id)->whereIn('status', ['sent', 'overdue'])->sum('total'), 'tasks' => MgmtTask::where('influencer_id', $c->id)->whereNull('done_at')->count(),
                'month_income' => MgmtLedgerItem::where('influencer_id', $c->id)->where('kind', 'income')->where('occurred_on', '>=', now()->startOfMonth())->sum('amount')] : null,
            'modules' => ['content', 'deals', 'invoices', 'ledger', 'tasks', 'mediakit', 'ai', 'analytics'],
        ]);
    }

    public function trial(Request $r, Subscriptions $subs)
    {
        $c = $r->user('influencer');
        $plan = Plan::where('slug', setting('tool.trial_plan', 'creator-pro'))->where('is_active', true)->firstOrFail();
        abort_if($c->subscriptions()->where('status', '!=', 'past_due')->exists(), 422, __('ui.tool.trial_used'));
        $subs->startTrial($c, $plan);

        return redirect()->route('creator.tool')->with('success', __('ui.tool.trial_started', ['days' => $plan->trial_days]));
    }

    private function rules(string $res): array
    {
        return match ($res) {
            'content' => ['title' => 'required|string|max:140', 'platform' => 'nullable|string|max:20', 'format' => 'nullable|string|max:20', 'status' => 'required|in:idea,scripting,shooting,editing,scheduled,posted',
                'due_at' => 'nullable|date', 'notes' => 'nullable|string|max:3000', 'link' => 'nullable|url|max:255'],
            'deals' => ['brand_name' => 'required|string|max:120', 'value' => 'nullable|numeric|min:0', 'stage' => 'required|in:lead,pitched,negotiating,won,lost,delivered,paid', 'source' => 'nullable|in:kuyoto,outside',
                'next_follow_up' => 'nullable|date', 'notes' => 'nullable|string|max:3000'],
            'invoices' => ['client_name' => 'required|string|max:120', 'client_gstin' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'], 'client_address' => 'nullable|string|max:500',
                'items' => 'required|array|min:1|max:30', 'items.*.label' => 'required|string|max:160', 'items.*.qty' => 'required|numeric|min:0.01', 'items.*.rate' => 'required|numeric|min:0',
                'tax_percent' => 'nullable|numeric|min:0|max:28', 'status' => 'required|in:draft,sent,paid,overdue,cancelled', 'due_date' => 'nullable|date'],
            'ledger' => ['kind' => 'required|in:income,expense', 'category' => 'required|string|max:40', 'amount' => 'required|numeric|min:0.01', 'occurred_on' => 'required|date', 'note' => 'nullable|string|max:255'],
            'tasks' => ['title' => 'required|string|max:160', 'due_at' => 'nullable|date', 'remind' => 'boolean', 'done' => 'boolean'],
        };
    }

    private function present(string $res, $m): array
    {
        return match ($res) {
            'deals' => [...$m->toArray(), 'value' => $m->value / 100],
            'invoices' => [...$m->toArray(), 'subtotal' => $m->subtotal, 'tax' => $m->tax, 'total' => $m->total, 'items' => collect($m->items)->map(fn ($i) => [...$i, 'rate' => ($i['rate'] ?? 0) / 100])->all()],
            'ledger' => [...$m->toArray(), 'amount' => $m->amount / 100, 'occurred_on' => $m->occurred_on?->toDateString()],
            default => $m->toArray(),
        };
    }

    public function list(Request $r, string $resource)
    {
        $this->access($r);
        $c = $r->user('influencer');
        $q = (self::MODELS[$resource])::where('influencer_id', $c->id);
        $q = match ($resource) {
            'content' => $q->orderByRaw('due_at IS NULL')->orderBy('due_at'),
            'tasks' => $q->orderByRaw('done_at IS NOT NULL')->orderByRaw('due_at IS NULL')->orderBy('due_at'),
            'ledger' => $q->orderByDesc('occurred_on'),
            default => $q->latest(),
        };
        $extra = match ($resource) {
            'deals' => ['kuyoto' => Booking::where('influencer_id', $c->id)->whereNotIn('state', ['rejected', 'expired', 'cancelled'])->with('user:id,business_name')->latest()->limit(50)->get()
                ->map(fn ($b) => ['id' => $b->public_id, 'brand' => $b->user?->business_name, 'title' => $b->title, 'state' => $b->state, 'value' => $b->quoted_rate / 100])],
            'ledger' => ['totals' => MgmtLedgerItem::where('influencer_id', $c->id)->where('occurred_on', '>=', now()->startOfYear())->selectRaw('kind, SUM(amount) v')->groupBy('kind')->pluck('v', 'kind'),
                'categories' => (array) setting('tool.ledger_categories', ['Brand deal', 'Kuyoto payout', 'Affiliate', 'Equipment', 'Travel', 'Editing', 'Ads', 'Other'])],
            'invoices' => ['seller' => ['name' => $c->name, 'gstin' => $c->verificationsList()->where('type', 'gst')->where('status', 'approved')->first()?->data['gstin'] ?? null]],
            default => [],
        };

        return Inertia::render('App/Creator/Tool/'.Str::studly($resource), ['items' => $q->limit(500)->get()->map(fn ($m) => $this->present($resource, $m)), 'resource' => $resource] + $extra);
    }

    private function fillData(string $res, array $d, $c, $existing = null): array
    {
        $d = array_map(fn ($v) => is_string($v) ? strip_tags($v) : $v, $d);

        return match ($res) {
            'deals' => [...$d, 'value' => (int) round(((float) ($d['value'] ?? 0)) * 100), 'source' => $d['source'] ?? 'outside'],
            'ledger' => [...$d, 'amount' => (int) round($d['amount'] * 100)],
            'tasks' => ['title' => $d['title'], 'due_at' => $d['due_at'] ?? null, 'remind' => (bool) ($d['remind'] ?? false), 'done_at' => ! empty($d['done']) ? ($existing?->done_at ?? now()) : null],
            'invoices' => (function () use ($d, $c, $existing) {
                $items = collect($d['items'])->map(fn ($i) => ['label' => $i['label'], 'qty' => (float) $i['qty'], 'rate' => (int) round($i['rate'] * 100), 'amount' => (int) round($i['qty'] * $i['rate'] * 100)])->all();
                $sub = (int) collect($items)->sum('amount');
                $tax = (int) round($sub * (float) ($d['tax_percent'] ?? 0) / 100);
                $number = $existing?->number ?? (strtoupper(substr(preg_replace('/[^a-z]/i', '', $c->username), 0, 4)).'-'.now()->format('ym').'-'.str_pad((string) (MgmtInvoice::where('influencer_id', $c->id)->count() + 1), 3, '0', STR_PAD_LEFT));

                return ['client_name' => $d['client_name'], 'client_gstin' => $d['client_gstin'] ?? null, 'client_address' => $d['client_address'] ?? null, 'items' => $items, 'subtotal' => $sub,
                    'tax_percent' => (float) ($d['tax_percent'] ?? 0), 'tax' => $tax, 'total' => $sub + $tax, 'status' => $d['status'], 'due_date' => $d['due_date'] ?? null, 'number' => $number,
                    'paid_at' => $d['status'] === 'paid' ? ($existing?->paid_at ?? now()) : null];
            })(),
            default => $d,
        };
    }

    public function store(Request $r, string $resource)
    {
        $this->access($r);
        $c = $r->user('influencer');
        $d = $r->validate($this->rules($resource));
        $m = (self::MODELS[$resource])::create(['influencer_id' => $c->id] + $this->fillData($resource, $d, $c));
        if ($resource === 'invoices' && $m->status === 'paid') {
            MgmtLedgerItem::create(['influencer_id' => $c->id, 'kind' => 'income', 'category' => 'Brand deal', 'amount' => $m->total, 'occurred_on' => now()->toDateString(), 'note' => 'Invoice '.$m->number]);
        }

        return $this->ok(__('ui.common.saved'));
    }

    public function update(Request $r, string $resource, int $id)
    {
        $this->access($r);
        $c = $r->user('influencer');
        $m = (self::MODELS[$resource])::where('influencer_id', $c->id)->findOrFail($id);
        $wasPaid = $resource === 'invoices' && $m->status === 'paid';
        $d = $r->validate($resource === 'tasks' && $r->has('done') && ! $r->has('title') ? ['done' => 'boolean'] : $this->rules($resource));
        if ($resource === 'tasks' && ! isset($d['title'])) {
            $m->update(['done_at' => ! empty($d['done']) ? now() : null]);
        } else {
            $m->update($this->fillData($resource, $d, $c, $m));
        }
        if ($resource === 'invoices' && ! $wasPaid && $m->status === 'paid') {
            MgmtLedgerItem::create(['influencer_id' => $c->id, 'kind' => 'income', 'category' => 'Brand deal', 'amount' => $m->total, 'occurred_on' => now()->toDateString(), 'note' => 'Invoice '.$m->number]);
        }

        return $this->ok(__('ui.common.saved'));
    }

    public function destroy(Request $r, string $resource, int $id)
    {
        $this->access($r);
        (self::MODELS[$resource])::where('influencer_id', $r->user('influencer')->id)->findOrFail($id)->delete();

        return $this->ok(__('ui.common.deleted'));
    }

    public function invoicePdf(Request $r, int $id)
    {
        $this->access($r);
        $c = $r->user('influencer');
        $inv = MgmtInvoice::where('influencer_id', $c->id)->findOrFail($id);
        $gst = $c->verificationsList()->where('type', 'gst')->where('status', 'approved')->first()?->data['gstin'] ?? null;

        return Pdf::loadView('pdf.mgmt-invoice', ['inv' => $inv, 'creator' => $c, 'gstin' => $gst])->download($inv->number.'.pdf');
    }

    public function mediaKit(Request $r)
    {
        $this->access($r);
        $c = $r->user('influencer');
        $kit = MediaKit::firstOrCreate(['influencer_id' => $c->id], ['slug' => Str::slug($c->username).'-'.Str::lower(Str::random(4)), 'headline' => $c->name.' — '.($c->city?->name ?? 'India'),
            'sections' => ['stats', 'audience', 'work', 'rates'], 'is_public' => true]);

        return Inertia::render('App/Creator/Tool/MediaKit', ['kit' => [...$kit->only('slug', 'headline', 'sections', 'accent', 'is_public', 'views'), 'url' => route('mediakit.show', $kit->slug)],
            'custom' => app(Entitlements::class)->allows($c, 'mediakit.custom') || app(Entitlements::class)->inTrial($c)]);
    }

    public function saveMediaKit(Request $r)
    {
        $this->access($r);
        $c = $r->user('influencer');
        $d = $r->validate(['headline' => 'required|string|max:140', 'sections' => 'required|array', 'sections.*' => 'in:stats,audience,work,rates,brands,testimonials', 'accent' => 'nullable|regex:/^#[0-9a-fA-F]{6}$/', 'is_public' => 'boolean']);
        MediaKit::where('influencer_id', $c->id)->update(['headline' => strip_tags($d['headline']), 'sections' => json_encode(array_values($d['sections'])), 'accent' => $d['accent'] ?? null, 'is_public' => (bool) ($d['is_public'] ?? true)]);

        return $this->ok(__('ui.common.saved'));
    }

    public function captions(Request $r, AiService $ai)
    {
        $this->access($r);
        $d = $r->validate(['topic' => 'required|string|min:3|max:200', 'language' => 'nullable|in:hinglish,hindi,english']);

        return response()->json($ai->captions($r->user('influencer'), strip_tags($d['topic']), $d['language'] ?? 'hinglish'));
    }

    public function analytics(Request $r)
    {
        $this->access($r);
        $c = $r->user('influencer');
        $from = now()->subMonths(11)->startOfMonth();

        return Inertia::render('App/Creator/Tool/Analytics', [
            'income' => MgmtLedgerItem::where('influencer_id', $c->id)->where('occurred_on', '>=', $from)->selectRaw(sql_month('occurred_on').' m, kind, SUM(amount) v')->groupBy('m', 'kind')->get(),
            'bookings' => Booking::where('influencer_id', $c->id)->where('created_at', '>=', $from)->selectRaw(sql_month('created_at')." m, COUNT(*) c, SUM(CASE WHEN state = 'completed' THEN 1 ELSE 0 END) done")->groupBy('m')->get(),
            'content' => MgmtContentItem::where('influencer_id', $c->id)->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
            'deals' => MgmtDeal::where('influencer_id', $c->id)->selectRaw('stage, COUNT(*) c, SUM(value) v')->groupBy('stage')->get(),
            'profile' => ['views' => (int) $c->profile_views, 'appearances' => (int) $c->search_appearances, 'conversion' => $c->profile_views ? round(Booking::where('influencer_id', $c->id)->count() / $c->profile_views * 100, 2) : 0,
                'rating' => (float) $c->rating, 'response' => $c->response_minutes],
        ]);
    }
}
