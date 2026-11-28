<?php

namespace App\Models;

use App\Models\Concerns\TranslatableLogic;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Form extends Model
{
    use TranslatableLogic;

    protected $table = 'forms';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'fields' => 'array',
            'success_message' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function submissions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FormSubmission::class, 'form_id');
    }
}
