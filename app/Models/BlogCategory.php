<?php

namespace App\Models;

use App\Models\Concerns\TranslatableLogic;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class BlogCategory extends Model
{
    use TranslatableLogic;

    protected $table = 'blog_categories';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'name' => 'array',
        ];
    }

}
