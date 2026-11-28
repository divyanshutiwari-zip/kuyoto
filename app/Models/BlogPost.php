<?php

namespace App\Models;

use App\Models\Concerns\BlogPostLogic;
use App\Models\Concerns\TranslatableLogic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class BlogPost extends Model
{
    use SoftDeletes, TranslatableLogic, BlogPostLogic;

    protected $table = 'blog_posts';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'excerpt' => 'array',
            'body' => 'array',
            'published_at' => 'datetime',
            'is_sponsored' => 'boolean',
            'allow_comments' => 'boolean',
        ];
    }

    public function author(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Author::class, 'author_id');
    }

    public function blogCategory(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    public function comments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Comment::class, 'blog_post_id');
    }

    public function tags(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(BlogTag::class, 'blog_post_tag');
    }
}
