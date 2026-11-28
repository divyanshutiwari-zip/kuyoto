<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class SeoMeta extends Model
{

    protected $table = 'seo_meta';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'noindex' => 'boolean',
        ];
    }

    public function seoable(): \Illuminate\Database\Eloquent\Relations\MorphTo
    {
        return $this->morphTo();
    }
}
