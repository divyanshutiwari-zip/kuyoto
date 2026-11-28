<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class CommissionRule extends Model
{

    protected $table = 'commission_rules';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'brand_markup_percent' => 'float',
            'influencer_commission_percent' => 'float',
            'gst_percent' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function influencer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Influencer::class, 'influencer_id');
    }

    public function city(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Location::class, 'city_id');
    }

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
}
