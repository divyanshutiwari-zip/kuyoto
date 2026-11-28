<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class DisputeEvidence extends Model
{

    protected $table = 'dispute_evidence';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [

        ];
    }

    public function dispute(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Dispute::class, 'dispute_id');
    }
}
