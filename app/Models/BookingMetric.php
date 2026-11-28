<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingMetric extends Model
{
    protected $table = 'booking_metrics';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reported_at' => 'datetime'];
    }

    public function booking(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
