<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LinkConversion extends Model
{
    protected $table = 'link_conversions';

    protected $guarded = ['id'];

    public function link(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TrackedLink::class, 'tracked_link_id');
    }
}
