<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\WaitlistLogic;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class WaitlistEntry extends Model
{
    use HasPublicId, WaitlistLogic;

    protected $table = 'waitlist';

    protected $guarded = ['id'];

    protected $hidden = ['id', 'ip', 'email', 'phone'];

    protected function casts(): array
    {
        return [
            'invited_at' => 'datetime',
            'consent' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function referrer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(WaitlistEntry::class, 'referred_by');
    }
}
