<?php

namespace App\Models;

use App\Models\Concerns\BookingLogic;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Booking extends Model
{
    use HasPublicId, BookingLogic;

    protected $table = 'bookings';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::addGlobalScope('held_hidden_from_creator', function ($q) {
            if (app()->bound('kuyoto.creator_view')) {
                $q->whereNull($q->getModel()->getTable().'.held_for_review_at');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'deliverables' => 'array',
            'due_date' => 'date',
            'offline' => 'boolean',
            'is_barter' => 'boolean',
            'draft_required' => 'boolean',
            'checkin_at' => 'datetime',
            'sign_meta' => 'array',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'venue_captured_at' => 'datetime',
            'held_for_review_at' => 'datetime',
            'risk_reasons' => 'array',
            'delivered_at' => 'datetime',
            'auto_approve_at' => 'datetime',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function influencer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Influencer::class, 'influencer_id');
    }

    public function campaign(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'campaign_id');
    }

    public function rateCard(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(RateCard::class, 'rate_card_id');
    }

    public function events(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BookingEvent::class, 'booking_id');
    }

    public function deliverableItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Deliverable::class, 'booking_id');
    }

    public function reviews(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Review::class, 'booking_id');
    }
}
