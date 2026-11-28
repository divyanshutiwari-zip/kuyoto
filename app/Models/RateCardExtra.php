<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class RateCardExtra extends Model
{

    protected $table = 'rate_card_extras';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'percent' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function influencer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Influencer::class, 'influencer_id');
    }
}
