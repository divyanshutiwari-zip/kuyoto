<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class PlanEntitlement extends Model
{

    protected $table = 'plan_entitlements';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [

        ];
    }

    public function plan(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }
}
