<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Theme extends Model
{

    protected $table = 'themes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tokens_light' => 'array',
            'tokens_dark' => 'array',
            'tokens_shared' => 'array',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

}
