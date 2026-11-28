<?php

namespace App\Models;

use App\Models\Concerns\ImmutableLogic;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class BookingFinancial extends Model
{
    use ImmutableLogic;

    protected $table = 'booking_financials';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'markup_percent' => 'float',
            'commission_percent' => 'float',
            'gst_percent' => 'float',
        ];
    }

    public function booking(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }
}
