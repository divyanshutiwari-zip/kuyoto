<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralContest extends Model
{
    protected $table = 'referral_contests';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'prizes' => 'array', 'is_active' => 'boolean'];
    }
}
