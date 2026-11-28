<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Affiliate extends Model
{
    use HasPublicId;

    protected $table = 'affiliates';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'commission_value' => 'float',
            'payout_details' => 'encrypted:array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function clicks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AffiliateClick::class, 'affiliate_id');
    }

    public function conversions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AffiliateConversion::class, 'affiliate_id');
    }
}
