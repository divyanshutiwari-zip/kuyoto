<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Retainer extends Model
{
    use \App\Models\Concerns\HasPublicId;

    protected $table = 'retainers';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['auto_pay' => 'boolean', 'next_run_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function influencer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Influencer::class);
    }

    public function rateCard(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(RateCard::class);
    }
}
