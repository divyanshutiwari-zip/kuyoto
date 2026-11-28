<?php

namespace App\Models;

use App\Models\Concerns\PortfolioLogic;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Portfolio extends Model
{
    use PortfolioLogic;

    protected $table = 'portfolios';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_showcased' => 'boolean',
        ];
    }

    public function influencer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Influencer::class, 'influencer_id');
    }
}
