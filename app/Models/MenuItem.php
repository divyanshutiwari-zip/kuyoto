<?php

namespace App\Models;

use App\Models\Concerns\TranslatableLogic;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class MenuItem extends Model
{
    use TranslatableLogic;

    protected $table = 'menu_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'label' => 'array',
            'new_tab' => 'boolean',
            'is_visible' => 'boolean',
        ];
    }

    public function menu(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }
}
