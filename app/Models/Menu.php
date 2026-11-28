<?php

namespace App\Models;

use App\Models\Concerns\TranslatableLogic;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Menu extends Model
{
    use TranslatableLogic;

    protected $table = 'menus';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'title' => 'array',
        ];
    }

    public function items(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MenuItem::class, 'menu_id');
    }
}
