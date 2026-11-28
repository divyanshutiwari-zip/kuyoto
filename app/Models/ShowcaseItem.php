<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** One piece of Kuyoto's own proof: a reel review, a client review, a case study, a client brand logo or a campaign photo. */
class ShowcaseItem extends Model
{
    public const TYPES = ['reel' => 'Reel / video review', 'review' => 'Client review (quote)', 'case_study' => 'Case study', 'brand' => 'Client brand (logo)', 'photo' => 'Campaign photo'];

    public const PLACES = ['home' => 'Homepage', 'work' => 'Our work page', 'login' => 'Login / register', 'for_brands' => 'For brands page', 'for_creators' => 'For creators page'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['gallery' => 'array', 'metrics' => 'array', 'places' => 'array', 'is_featured' => 'boolean', 'done_on' => 'date', 'rating' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $m) {
            $m->public_id ??= (string) Str::ulid();
        });
        static::saving(function (self $m) {
            if ($m->type === 'case_study' && ! $m->slug) {
                $base = Str::slug(Str::limit((string) ($m->title ?: $m->brand_name ?: 'case-study'), 80, '')) ?: 'case-study';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->where('id', '!=', $m->id ?? 0)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $m->slug = $slug;
            }
        });
    }

    public function influencer()
    {
        return $this->belongsTo(Influencer::class);
    }

    public function scopeLive(Builder $q): Builder
    {
        return $q->where('status', 'published');
    }

    public function scopeFor(Builder $q, string $place): Builder
    {
        return $q->where(fn ($w) => $w->whereNull('places')->orWhereJsonContains('places', $place));
    }

    public function card(): array
    {
        $embed = $this->reel_url ? app(\App\Domain\Media\LinkPreview::class)->embedUrl($this->reel_url) : null;

        return [
            'id' => $this->public_id, 'type' => $this->type, 'title' => $this->title, 'slug' => $this->slug, 'url' => $this->type === 'case_study' && $this->slug ? url('/work/'.$this->slug) : null,
            'brand' => $this->brand_name, 'brand_logo' => media_url($this->brand_logo), 'brand_url' => $this->brand_url,
            'creator' => $this->creator_name ?: $this->influencer?->name, 'creator_username' => $this->influencer?->username, 'creator_photo' => $this->influencer?->facePhotoUrl(),
            'city' => $this->city, 'category' => $this->category, 'cover' => media_url($this->cover), 'gallery' => array_values(array_filter(array_map('media_url', (array) $this->gallery))),
            'reel' => $this->reel_url, 'embed' => $embed, 'platform' => $this->reel_url ? (str_contains($this->reel_url, 'youtu') ? 'youtube' : (str_contains($this->reel_url, 'instagram') ? 'instagram' : 'link')) : null,
            'quote' => $this->quote, 'person' => $this->person_name, 'role' => $this->person_role, 'person_photo' => media_url($this->person_photo), 'rating' => $this->rating,
            'metrics' => array_values(array_filter((array) $this->metrics, fn ($m) => ! empty($m['value']))), 'featured' => $this->is_featured, 'date' => $this->done_on?->format('M Y'),
        ];
    }
}
