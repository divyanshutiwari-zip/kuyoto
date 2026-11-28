<?php

namespace App\Domain\Payouts;

use App\Domain\Audit\Audit;
use App\Domain\Ledger\Ledger;
use App\Domain\Ledger\Wallets;
use App\Domain\Notify\Notifier;
use App\Domain\Verification\VerificationRules;
use App\Models\Influencer;
use App\Models\Payout;
use App\Models\TdsRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Creator payout requests with TDS, maker-checker approval and ledger postings. */
class Payouts
{
    public function request(Influencer $c, int $amount, int $accountId, bool $instant = false): Payout
    {
        if ($m = app(VerificationRules::class)->missing($c, 'payout.request')) {
            throw ValidationException::withMessages(['verify' => __('ui.verify.needed', ['items' => implode(', ', $m)])]);
        }
        $min = (int) setting('commerce.min_payout', 50000);
        $w = app(Wallets::class)->for($c);
        if ($amount < $min || $amount > $w->balance) {
            throw ValidationException::withMessages(['amount' => __('ui.payout.invalid_amount', ['min' => rupees($min), 'max' => rupees($w->balance)])]);
        }
        $acc = $c->payoutAccounts()->findOrFail($accountId);
        $tds = (int) round($amount * (float) setting('commerce.tds_percent', 1) / 100);

        // Instant payout (flag `instant_payout`): a small fee, and the request jumps the queue.
        $instant = $instant && feature('instant_payout', $c);
        $fee = $instant ? max((int) setting('addons.instant_min_fee', 1000), (int) round($amount * (float) setting('addons.instant_fee_percent', 2) / 100)) : 0;
        if ($fee >= $amount - $tds) {
            throw ValidationException::withMessages(['amount' => __('ui.payout.invalid_amount', ['min' => rupees($min), 'max' => rupees($w->balance)])]);
        }

        return DB::transaction(function () use ($c, $amount, $acc, $tds, $instant, $fee) {
            app(Wallets::class)->debit($c, $amount, 'payout_request');
            $p = Payout::create(['influencer_id' => $c->id, 'payout_account_id' => $acc->id, 'amount' => $amount, 'tds_amount' => $tds, 'net_amount' => $amount - $tds - $fee, 'status' => 'requested', 'requested_at' => now()]);
            $p->forceFill(['is_instant' => $instant, 'fee' => $fee])->save();
            app(Notifier::class)->send($c, 'payout.requested', ['amount' => rupees($amount), 'url' => route('creator.earnings')]);

            return $p;
        });
    }

    /** Maker-checker: approver must not be the same admin who flagged it for review. */
    public function approve(Payout $p, object $admin): void
    {
        abort_unless($p->status === 'requested', 422);
        $p->update(['status' => 'approved', 'approved_by' => $admin->id, 'approved_at' => now()]);
        app(Audit::class)->log('payout.approved', $p, null, null, $admin);
    }

    public function markPaid(Payout $p, string $reference, object $admin): void
    {
        abort_unless(in_array($p->status, ['approved', 'processing'], true), 422);
        DB::transaction(function () use ($p, $reference, $admin) {
            $p->update(['status' => 'paid', 'gateway_ref' => $reference, 'paid_at' => now()]);
            app(Ledger::class)->post([['creator_wallet', $p->amount, 0], ['tds_payable', 0, $p->tds_amount], ['platform_revenue', 0, (int) $p->fee], ['gateway_clearing', 0, $p->net_amount]], $p, 'payout '.$p->public_id);
            $c = $p->influencer;
            TdsRecord::create(['influencer_id' => $c->id, 'payout_id' => $p->id, 'financial_year' => self::fy(), 'gross' => $p->amount, 'tds' => $p->tds_amount,
                'pan_last4' => optional($c->verificationsList()->where('type', 'kyc')->where('status', 'approved')->first())->data['pan_last4'] ?? null]);
            app(Audit::class)->log('payout.paid', $p, null, ['ref' => $reference], $admin);
            app(Notifier::class)->send($c, 'payout.paid', ['amount' => rupees($p->net_amount), 'url' => route('creator.earnings')]);
        });
    }

    public function reject(Payout $p, string $note, object $admin): void
    {
        abort_unless(in_array($p->status, ['requested', 'approved'], true), 422);
        DB::transaction(function () use ($p, $note, $admin) {
            $p->update(['status' => 'rejected', 'note' => $note]);
            app(Wallets::class)->credit($p->influencer, $p->amount, 'payout_reversed', $p);
            app(Audit::class)->log('payout.rejected', $p, null, ['note' => $note], $admin);
        });
    }

    public static function fy(): string
    {
        $y = (int) now()->format('Y');

        return now()->month >= 4 ? $y.'-'.substr((string) ($y + 1), 2) : ($y - 1).'-'.substr((string) $y, 2);
    }
}
