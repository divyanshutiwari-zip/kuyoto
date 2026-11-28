<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class ShortlistItem extends Model
{

    protected $table = 'shortlist_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [

        ];
    }

    public function shortlist(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Shortlist::class, 'shortlist_id');
    }

    public function influencer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Influencer::class, 'influencer_id');
    }
}
