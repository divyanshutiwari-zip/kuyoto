<?php

namespace App\Models;

use App\Models\Concerns\TranslatableLogic;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class SponsoredPostPackage extends Model
{
    use TranslatableLogic;

    protected $table = 'sponsored_post_packages';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'requires_approval' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

}
