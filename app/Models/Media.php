<?php

namespace App\Models;

use App\Models\Concerns\MediaLogic;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Media extends Model
{
    use MediaLogic;

    protected $table = 'media';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'alt' => 'array',
        ];
    }

}
