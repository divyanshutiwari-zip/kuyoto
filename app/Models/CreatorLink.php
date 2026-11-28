<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreatorLink extends Model
{
    protected $table = 'creator_links';

    protected $guarded = ['id'];

    public function influencer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Influencer::class);
    }
}
