<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingDraft extends Model
{
    protected $table = 'booking_drafts';

    protected $guarded = ['id'];

    public function booking(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
