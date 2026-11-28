<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class AudienceInsight extends Model
{

    protected $table = 'audience_insights';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'top_cities' => 'array',
            'age_split' => 'array',
            'gender_split' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    public function influencer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Influencer::class, 'influencer_id');
    }
}
