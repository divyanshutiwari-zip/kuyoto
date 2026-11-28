<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Comment extends Model
{

    protected $table = 'comments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [

        ];
    }

    public function blogPost(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(BlogPost::class, 'blog_post_id');
    }
}
