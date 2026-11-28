<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Appeal extends Model
{

    protected $table = 'appeals';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'email_admin' => 'boolean',
            'decided_at' => 'datetime',
        ];
    }

    public function strike(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Strike::class, 'strike_id');
    }

    public function influencer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Influencer::class, 'influencer_id');
    }

    public function decidedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Admin::class, 'decided_by');
    }
}
