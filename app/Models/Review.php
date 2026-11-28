<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Review extends Model
{

    protected $table = 'reviews';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'replied_at' => 'datetime',
        ];
    }

    public function booking(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }
}
