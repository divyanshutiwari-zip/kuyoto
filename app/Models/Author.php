<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Author extends Model
{

    protected $table = 'authors';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [

        ];
    }

}
