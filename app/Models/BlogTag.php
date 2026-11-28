<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class BlogTag extends Model
{

    protected $table = 'blog_tags';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [

        ];
    }

}
