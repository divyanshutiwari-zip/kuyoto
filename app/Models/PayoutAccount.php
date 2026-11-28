<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class PayoutAccount extends Model
{

    protected $table = 'payout_accounts';

    protected $guarded = ['id'];

    protected $hidden = ['account_number', 'upi_id'];

    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'upi_id' => 'encrypted',
            'verified_at' => 'datetime',
            'is_default' => 'boolean',
        ];
    }

    public function influencer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Influencer::class, 'influencer_id');
    }
}
