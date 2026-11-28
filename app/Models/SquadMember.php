<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SquadMember extends Model
{
    protected $table = 'squad_members';

    protected $guarded = ['id'];

    public function squad(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Squad::class);
    }

    public function influencer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Influencer::class);
    }
}
