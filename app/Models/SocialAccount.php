<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class SocialAccount extends Model
{

    protected $table = 'social_accounts';

    protected $guarded = ['id'];

    protected $hidden = ['handle', 'url', 'proof_path'];

    protected function casts(): array
    {
        return [
            'engagement_rate' => 'float',
            'verified_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    public function influencer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Influencer::class, 'influencer_id');
    }
}
