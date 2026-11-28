<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class SavedSearch extends Model
{

    protected $table = 'saved_searches';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'query' => 'array',
            'alert' => 'boolean',
            'last_alerted_at' => 'datetime',
        ];
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
