<?php

namespace App\Domain\Ledger;

use App\Models\Wallet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Wallets
{
    public function for(Model $owner): Wallet
    {
        return Wallet::firstOrCreate(['owner_type' => $owner->getMorphClass(), 'owner_id' => $owner->getKey()]);
    }

    public function credit(Model $owner, int $amount, string $reason, ?Model $ref = null, bool $pending = false): Wallet
    {
        return DB::transaction(function () use ($owner, $amount, $reason, $ref, $pending) {
            $w = Wallet::whereKey($this->for($owner)->id)->lockForUpdate()->first();
            $pending ? $w->increment('pending', $amount) : $w->increment('balance', $amount);
            $w->refresh();
            $w->transactions()->create(['type' => 'credit', 'amount' => $amount, 'balance_after' => $w->balance, 'reason' => $pending ? $reason.'_pending' : $reason,
                'reference_type' => $ref ? class_basename($ref) : null, 'reference_id' => $ref?->getKey()]);

            return $w;
        });
    }

    public function debit(Model $owner, int $amount, string $reason, ?Model $ref = null): Wallet
    {
        return DB::transaction(function () use ($owner, $amount, $reason, $ref) {
            $w = Wallet::whereKey($this->for($owner)->id)->lockForUpdate()->first();
            if ($w->balance < $amount) {
                throw new RuntimeException(__('ui.wallet.insufficient'));
            }
            $w->decrement('balance', $amount);
            $w->refresh();
            $w->transactions()->create(['type' => 'debit', 'amount' => $amount, 'balance_after' => $w->balance, 'reason' => $reason,
                'reference_type' => $ref ? class_basename($ref) : null, 'reference_id' => $ref?->getKey()]);

            return $w;
        });
    }

    /** Pending → available (creator earnings released after approval). */
    public function release(Model $owner, int $amount, ?Model $ref = null): Wallet
    {
        return DB::transaction(function () use ($owner, $amount, $ref) {
            $w = Wallet::whereKey($this->for($owner)->id)->lockForUpdate()->first();
            $move = min($amount, $w->pending);
            $w->decrement('pending', $move);
            $w->increment('balance', $move);
            $w->refresh();
            $w->transactions()->create(['type' => 'credit', 'amount' => $move, 'balance_after' => $w->balance, 'reason' => 'earning_released',
                'reference_type' => $ref ? class_basename($ref) : null, 'reference_id' => $ref?->getKey()]);

            return $w;
        });
    }

    public function dropPending(Model $owner, int $amount, ?Model $ref = null): void
    {
        DB::transaction(function () use ($owner, $amount, $ref) {
            $w = Wallet::whereKey($this->for($owner)->id)->lockForUpdate()->first();
            $w->decrement('pending', min($amount, $w->pending));
            $w->transactions()->create(['type' => 'debit', 'amount' => $amount, 'balance_after' => $w->balance, 'reason' => 'earning_reversed',
                'reference_type' => $ref ? class_basename($ref) : null, 'reference_id' => $ref?->getKey()]);
        });
    }
}
