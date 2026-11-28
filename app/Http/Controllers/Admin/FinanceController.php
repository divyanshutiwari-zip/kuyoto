<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Ledger\Ledger;
use App\Domain\Ledger\Wallets;
use App\Domain\Payouts\Payouts;
use App\Domain\Pricing\Pricing;
use App\Http\Controllers\Controller;
use App\Models\Influencer;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Refund;
use App\Models\TdsRecord;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/** Money overview: ledger balances, payouts queue, refunds, TDS export, live price calculator. */
class FinanceController extends Controller
{
    public const ACCOUNTS = ['gateway_clearing' => 'Gateway clearing', 'escrow_creator_payable' => 'Creator escrow (held)', 'creator_wallet' => 'Creator wallets (payable)', 'brand_wallet' => 'Brand wallet credit',
        'platform_revenue' => 'Platform revenue', 'ads_revenue' => 'Ads revenue', 'subscription_revenue' => 'Subscription revenue', 'content_revenue' => 'Sponsored content revenue',
        'gst_payable' => 'GST payable', 'tds_payable' => 'TDS payable', 'payouts_paid' => 'Payouts paid', 'discounts' => 'Coupons / discounts'];

    public function index(Request $r, Ledger $ledger)
    {
        $month = now()->startOfMonth();

        return Inertia::render('Admin/Finance/Index', [
            'balances' => collect(self::ACCOUNTS)->map(fn ($label, $acc) => ['account' => $acc, 'label' => $label, 'balance' => $ledger->balance($acc)])->values(),
            'month' => [
                'collected' => (int) Payment::where('status', 'paid')->where('paid_at', '>=', $month)->sum('amount'),
                'refunded' => (int) Refund::where('created_at', '>=', $month)->sum('amount'),
                'payouts' => (int) Payout::where('status', 'paid')->where('paid_at', '>=', $month)->sum('net_amount'),
                'revenue' => (int) LedgerEntry::whereIn('account', ['platform_revenue', 'ads_revenue', 'subscription_revenue', 'content_revenue'])->where('created_at', '>=', $month)->selectRaw('COALESCE(SUM(credit-debit),0) v')->value('v'),
            ],
            'revenueSplit' => LedgerEntry::whereIn('account', ['platform_revenue', 'ads_revenue', 'subscription_revenue', 'content_revenue'])->where('created_at', '>=', now()->subDays(90))
                ->selectRaw('account, COALESCE(SUM(credit-debit),0) v')->groupBy('account')->pluck('v', 'account'),
            'pendingPayouts' => ['count' => Payout::where('status', 'requested')->count(), 'amount' => (int) Payout::where('status', 'requested')->sum('net_amount')],
            'dues' => ['count' => Influencer::where('commission_due', '>', 0)->count(), 'amount' => (int) Influencer::sum('commission_due')],
            'refunds' => Refund::latest()->limit(10)->get()->map(fn ($x) => ['amount' => $x->amount, 'reason' => $x->reason, 'status' => $x->status, 'at' => $x->created_at?->toDateString()]),
        ]);
    }

    public function payouts(Request $r)
    {
        $status = in_array($r->query('status'), ['requested', 'approved', 'paid', 'rejected'], true) ? $r->query('status') : 'requested';

        return Inertia::render('Admin/Finance/Payouts', [
            'status' => $status,
            'items' => Payout::with(['influencer:id,public_id,name,username', 'payoutAccount'])->where('status', $status)->oldest('requested_at')->paginate(30)->withQueryString()
                ->through(fn ($p) => ['id' => $p->public_id, 'creator' => $p->influencer?->only('public_id', 'name', 'username'), 'amount' => $p->amount, 'tds' => $p->tds_amount, 'net' => $p->net_amount,
                    'account' => $p->payoutAccount ? ['type' => $p->payoutAccount->type, 'name' => $p->payoutAccount->account_name, 'last4' => $p->payoutAccount->last_four, 'ifsc' => $p->payoutAccount->ifsc] : null,
                    'requested' => $p->requested_at?->diffForHumans(), 'ref' => $p->gateway_ref, 'note' => $p->note]),
            'counts' => Payout::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function payout(Request $r, Payout $payout, string $action, Payouts $payouts)
    {
        $admin = $r->user('admin');
        match ($action) {
            'approve' => $payouts->approve($payout, $admin),
            'paid' => $payouts->markPaid($payout, (string) $r->validate(['reference' => 'required|string|max:120'])['reference'], $admin),
            'reject' => $payouts->reject($payout, (string) $r->validate(['note' => 'required|string|max:255'])['note'], $admin),
        };

        return $this->ok('Payout '.$action.'.');
    }

    public function ledger(Request $r)
    {
        $q = LedgerEntry::query()->when($r->query('account'), fn ($w, $a) => $w->where('account', $a))->when($r->query('txn'), fn ($w, $t) => $w->where('txn_id', $t));

        return Inertia::render('Admin/Finance/Ledger', ['items' => $q->latest('id')->paginate(60)->withQueryString()
            ->through(fn ($e) => $e->only('id', 'txn_id', 'account', 'debit', 'credit', 'reference_type', 'reference_id', 'memo') + ['at' => $e->created_at?->toDayDateTimeString()]),
            'accounts' => self::ACCOUNTS, 'filters' => $r->only('account', 'txn')]);
    }

    public function tds(Request $r)
    {
        $fy = (string) $r->query('fy', Payouts::fy());
        app(Audit::class)->log('finance.tds.export', null, null, ['fy' => $fy]);

        return response()->streamDownload(function () use ($fy) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Creator', 'Username', 'PAN (last 4)', 'Financial year', 'Gross (₹)', 'TDS (₹)']);
            TdsRecord::with('influencer:id,name,username')->where('financial_year', $fy)->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $t) {
                    fputcsv($out, [$t->influencer?->name, $t->influencer?->username, $t->pan_last4, $t->financial_year, number_format($t->gross / 100, 2, '.', ''), number_format($t->tds / 100, 2, '.', '')]);
                }
            });
            fclose($out);
        }, "tds-$fy.csv", ['Content-Type' => 'text/csv']);
    }

    /** Live "what does the brand pay / what does the creator get" calculator using current rules. */
    public function calculator(Request $r, Pricing $pricing)
    {
        $rate = (int) round(((float) $r->query('rate', 1000)) * 100);
        $creator = $r->query('creator') ? Influencer::find($r->query('creator')) : null;
        $b = $pricing->breakdown(max(0, $rate), $creator, (int) round(((float) $r->query('extras', 0)) * 100));

        return response()->json(['breakdown' => $b->snapshot(), 'service_fee' => $b->serviceFee()]);
    }

    public function adjust(Request $r, Wallets $wallets)
    {
        $d = $r->validate(['owner_type' => 'required|in:user,influencer', 'owner_id' => 'required|integer', 'direction' => 'required|in:credit,debit', 'amount' => 'required|numeric|min:1|max:1000000', 'reason' => 'required|string|max:120']);
        $owner = $d['owner_type'] === 'user' ? User::findOrFail($d['owner_id']) : Influencer::findOrFail($d['owner_id']);
        $amount = (int) round($d['amount'] * 100);
        DB::transaction(function () use ($wallets, $owner, $amount, $d) {
            $acc = $owner instanceof User ? 'brand_wallet' : 'creator_wallet';
            $d['direction'] === 'credit'
                ? (app(Ledger::class)->post([['discounts', $amount, 0], [$acc, 0, $amount]], null, 'admin adjust: '.$d['reason']) && $wallets->credit($owner, $amount, 'admin_adjust'))
                : (app(Ledger::class)->post([[$acc, $amount, 0], ['discounts', 0, $amount]], null, 'admin adjust: '.$d['reason']) && $wallets->debit($owner, $amount, 'admin_adjust'));
        });
        app(Audit::class)->log('finance.wallet.adjust', $owner, null, $d);

        return $this->ok('Wallet adjusted.');
    }
}
