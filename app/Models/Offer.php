<?php

namespace App\Models;

use App\Models\Concerns\OfferLogic;
use App\Models\Concerns\TranslatableLogic;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Offer extends Model
{
    use TranslatableLogic, OfferLogic;

    protected $table = 'offers';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'banner_text' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

}
