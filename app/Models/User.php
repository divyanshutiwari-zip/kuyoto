<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\UserLogic;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class User extends Authenticatable
{
    use Notifiable, SoftDeletes, HasPublicId, UserLogic;

    protected $table = 'users';

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token', 'interests', 'id'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'is_trusted' => 'boolean',
            'marketing_consent' => 'boolean',
            'last_active_at' => 'datetime',
            'password' => 'hashed',
            'interests' => 'array',
            'dashboard_prefs' => 'array',
            'interest_alert_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function city(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Location::class, 'city_id');
    }

    public function bookings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Booking::class, 'user_id');
    }

    public function campaigns(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Campaign::class, 'user_id');
    }

    public function shortlists(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Shortlist::class, 'user_id');
    }

    public function savedSearches(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SavedSearch::class, 'user_id');
    }
}
