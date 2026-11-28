<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class PushSubscription extends Model
{

    protected $table = 'push_subscriptions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'keys' => 'array',
        ];
    }

    public function subscriber(): \Illuminate\Database\Eloquent\Relations\MorphTo
    {
        return $this->morphTo();
    }
}
