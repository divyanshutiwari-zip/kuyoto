<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class MediaKit extends Model
{

    protected $table = 'media_kits';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'sections' => 'array',
            'is_public' => 'boolean',
        ];
    }

    public function influencer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Influencer::class, 'influencer_id');
    }
}
