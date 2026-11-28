<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\InfluencerLogic;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Influencer extends Authenticatable
{
    use Notifiable, SoftDeletes, HasPublicId, InfluencerLogic;

    protected $table = 'influencers';

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token', 'interests', 'id', 'email', 'phone', 'commission_due', 'date_of_birth'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'is_trusted' => 'boolean',
            'date_of_birth' => 'date',
            'avg_engagement' => 'float',
            'rating' => 'float',
            'completion_rate' => 'float',
            'hidden_until' => 'datetime',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
            'is_featured' => 'boolean',
            'featured_until' => 'datetime',
            'vacation_mode' => 'boolean',
            'vacation_until' => 'date',
            'dashboard_prefs' => 'array',
            'interests' => 'array',
            'interest_alert_at' => 'datetime',
            'last_active_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function city(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Location::class, 'city_id');
    }

    public function socialAccounts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SocialAccount::class, 'influencer_id');
    }

    public function portfolios(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Portfolio::class, 'influencer_id');
    }

    public function rateCards(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RateCard::class, 'influencer_id');
    }

    public function rateExtras(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RateCardExtra::class, 'influencer_id');
    }

    public function availabilityBlocks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AvailabilityBlock::class, 'influencer_id');
    }

    public function bookings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Booking::class, 'influencer_id');
    }

    public function strikes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Strike::class, 'influencer_id');
    }

    public function payoutAccounts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PayoutAccount::class, 'influencer_id');
    }

    public function payouts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payout::class, 'influencer_id');
    }

    public function contentItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MgmtContentItem::class, 'influencer_id');
    }

    public function deals(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MgmtDeal::class, 'influencer_id');
    }

    public function mgmtInvoices(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MgmtInvoice::class, 'influencer_id');
    }

    public function ledgerItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MgmtLedgerItem::class, 'influencer_id');
    }

    public function tasks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MgmtTask::class, 'influencer_id');
    }

    public function applications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CampaignApplication::class, 'influencer_id');
    }

    public function categories(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_influencer')->withPivot('is_primary');
    }

    public function workCities(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'influencer_cities');
    }
}
