<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Verification extends Model
{

    protected $table = 'verifications';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'data' => 'encrypted:array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function verifiable(): \Illuminate\Database\Eloquent\Relations\MorphTo
    {
        return $this->morphTo();
    }

    public function reviewedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }
}
