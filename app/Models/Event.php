<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $table = 'events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_published' => 'boolean'];
    }

    public function city(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Location::class, 'city_id');
    }

    public function tickets(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EventTicket::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function seatsLeft(): ?int
    {
        return $this->capacity === null ? null : max(0, (int) $this->capacity - (int) $this->tickets()->whereIn('status', ['paid', 'checked_in'])->sum('qty'));
    }
}
