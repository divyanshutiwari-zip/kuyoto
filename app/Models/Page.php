<?php

namespace App\Models;

use App\Models\Concerns\PageLogic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Page extends Model
{
    use SoftDeletes, PageLogic;

    protected $table = 'pages';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'is_system' => 'boolean',
            'show_in_sitemap' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function sections(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PageSection::class, 'page_id');
    }

    public function revisions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PageRevision::class, 'page_id');
    }
}
