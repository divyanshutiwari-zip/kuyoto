<?php

namespace App\Http\Controllers\Creator;

use App\Domain\Ledger\Wallets;
use App\Domain\Payments\PaymentService;
use App\Domain\Payouts\Payouts;
use App\Domain\Verification\VerificationRules;
use App\Http\Controllers\Controller;
use App\Models\PayoutAccount;
use App\Models\Payout;
use App\Models\TdsRecord;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Earnings: available vs held, payout requests (TDS shown), bank/UPI accounts, offline-commission dues. */
class EarningsController extends Controller
{
    public function index(Request $r, Wallets $wallets)
    {
        $c = $r->user('influencer');
        $w = $wallets->for($c);

        return Inertia::render('App/Creator/Earnings', [
            'wallet' => ['available' => $w->balance, 'pending' => $w->pending, 'dues' => (int) $c->commission_due],
            'series' => WalletTransaction::where('wallet_id', $w->id)->where('reason', 'earning_released')->where('created_at', '>=', now()->subMonths(11)->startOfMonth())
                ->selectRaw(sql_month('created_at').' m, SUM(amount) v')->groupBy('m')->pluck('v', 'm'),
            'transactions' => $w->transactions()->latest()->paginate(20)->through(fn ($t) => ['type' => $t->type, 'amount' => $t->amount, 'reason' => $t->reason, 'balance' => $t->balance_after, 'at' => $t->created_at?->toDayDateTimeString()]),
            'payouts' => Payout::where('influencer_id', $c->id)->latest('requested_at')->limit(20)->get()->map(fn ($p) => ['id' => $p->public_id, 'amount' => $p->amount, 'tds' => $p->tds_amount, 'net' => $p->net_amount, 'status' => $p->status, 'ref' => $p->gateway_ref, 'note' => $p->note, 'at' => $p->requested_at?->toDateString()]),
            'accounts' => PayoutAccount::where('influencer_id', $c->id)->get()->map(fn ($a) => ['id' => $a->id, 'type' => $a->type, 'name' => $a->account_name, 'last4' => $a->last_four, 'ifsc' => $a->ifsc, 'default' => $a->is_default, 'verified' => (bool) $a->verified_at]),
            'addons' => ['instant' => feature('instant_payout', $c) ? ['percent' => (float) setting('addons.instant_fee_percent', 2), 'min' => (int) setting('addons.instant_min_fee', 1000)] : null, 'certificate' => feature('income_certificate', $c)],
            'rules' => ['min' => (int) setting('payments.min_payout', 50000), 'tds' => (float) setting('commerce.tds_percent', 1), 'hold_days' => (int) setting('payments.payout_hold_days', 0), 'cycle' => setting('payments.payout_cycle', 'on_request')],
            'needs' => app(VerificationRules::class)->missing($c, 'payout.request'),
            'tds' => TdsRecord::where('influencer_id', $c->id)->selectRaw('financial_year, SUM(gross) gross, SUM(tds) tds')->groupBy('financial_year')->get(),
        ]);
    }

    public function payout(Request $r, Payouts $payouts)
    {
        $c = $r->user('influencer');
        $d = $r->validate(['amount' => 'required|numeric|min:'.((int) setting('payments.min_payout', 50000) / 100), 'account_id' => 'required|integer', 'instant' => 'boolean']);
        $this->own(PayoutAccount::where('influencer_id', $c->id)->whereKey($d['account_id'])->exists());
        $payouts->request($c, (int) round($d['amount'] * 100), (int) $d['account_id'], ! empty($d['instant']));

        return $this->ok(__('ui.earnings.requested'));
    }

    public function account(Request $r)
    {
        $c = $r->user('influencer');
        $d = $r->validate(['type' => 'required|in:bank,upi', 'account_name' => 'required|string|max:120', 'account_number' => 'nullable|required_if:type,bank|digits_between:9,18|confirmed',
            'ifsc' => ['nullable', 'required_if:type,bank', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'], 'upi_id' => ['nullable', 'required_if:type,upi', 'regex:/^[a-zA-Z0-9.\-_]{2,256}@[a-zA-Z]{2,64}$/']]);
        $num = $d['type'] === 'bank' ? $d['account_number'] : $d['upi_id'];
        $first = PayoutAccount::where('influencer_id', $c->id)->doesntExist();
        PayoutAccount::create(['influencer_id' => $c->id, 'type' => $d['type'], 'account_name' => strip_tags($d['account_name']), 'account_number' => $d['type'] === 'bank' ? $num : null,
            'ifsc' => $d['ifsc'] ?? null, 'upi_id' => $d['type'] === 'upi' ? $num : null, 'last_four' => substr((string) $num, -4), 'is_default' => $first]);
        if (! $c->verificationsList()->where('type', 'bank')->whereIn('status', ['pending', 'approved'])->exists()) {
            $c->verificationsList()->create(['type' => 'bank', 'status' => 'pending', 'data' => ['type' => $d['type'], 'name' => $d['account_name'], 'last4' => substr((string) $num, -4), 'ifsc' => $d['ifsc'] ?? null]]);
        }

        return $this->ok(__('ui.earnings.account_added'));
    }

    public function removeAccount(Request $r, PayoutAccount $account)
    {
        $this->own($account->influencer_id === $r->user('influencer')->id);
        abort_if(Payout::where('payout_account_id', $account->id)->whereIn('status', ['requested', 'approved'])->exists(), 422, __('ui.earnings.account_in_use'));
        $account->delete();

        return $this->ok(__('ui.common.deleted'));
    }

    /** Offline-booking commission dues (D: unpaid_dues_lock). */
    public function payDues(Request $r, PaymentService $payments, Wallets $wallets)
    {
        $c = $r->user('influencer');
        abort_unless($c->commission_due > 0, 422);
        $res = $payments->start($wallets->for($c), $c, (int) $c->commission_due);

        return response()->json($res + ['fake_url' => ($res['checkout']['driver'] ?? '') === 'fake' ? route('payments.fake', $res['payment']) : null]);
    }
}
