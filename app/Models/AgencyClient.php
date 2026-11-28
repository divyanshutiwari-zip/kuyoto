<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgencyClient extends Model
{
    protected $table = 'agency_clients';

    protected $guarded = ['id'];

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
