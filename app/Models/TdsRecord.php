<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class TdsRecord extends Model
{

    protected $table = 'tds_records';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [

        ];
    }

    public function influencer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Influencer::class, 'influencer_id');
    }

    public function payout(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Payout::class, 'payout_id');
    }
}
