<?php

namespace App\Domain\Ledger;

use App\Models\LedgerEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Double-entry ledger: every rupee traces. Each posting is balanced (Σdebit = Σcredit).
 * Accounts: gateway_clearing, brand_wallet, escrow_creator_payable, creator_wallet,
 * platform_revenue, gst_payable, tds_payable, ads_revenue, subscription_revenue, refunds.
 */
class Ledger
{
    /** @param array<int, array{0: string, 1: int, 2: int}> $lines [account, debit, credit] */
    public function post(array $lines, ?Model $ref = null, string $memo = ''): string
    {
        $lines = array_values(array_filter($lines, fn ($l) => $l[1] > 0 || $l[2] > 0));
        $dr = array_sum(array_column($lines, 1));
        $cr = array_sum(array_column($lines, 2));
        if ($dr !== $cr) {
            throw new InvalidArgumentException("Unbalanced ledger posting ({$dr} ≠ {$cr}): {$memo}");
        }
        $txn = (string) Str::ulid();
        DB::transaction(function () use ($lines, $ref, $memo, $txn) {
            foreach ($lines as [$acc, $d, $c]) {
                LedgerEntry::create(['txn_id' => $txn, 'account' => $acc, 'debit' => $d, 'credit' => $c,
                    'reference_type' => $ref ? class_basename($ref) : null, 'reference_id' => $ref?->getKey(), 'memo' => $memo]);
            }
        });

        return $txn;
    }

    public function balance(string $account): int
    {
        $r = LedgerEntry::where('account', $account)->selectRaw('COALESCE(SUM(credit),0) - COALESCE(SUM(debit),0) as b')->value('b');

        return (int) $r;
    }
}
