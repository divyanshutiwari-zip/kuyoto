<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class SponsoredPostOrder extends Model
{
    use HasPublicId;

    protected $table = 'sponsored_post_orders';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [

        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function sponsoredPostPackage(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(SponsoredPostPackage::class, 'sponsored_post_package_id');
    }

    public function buyer(): \Illuminate\Database\Eloquent\Relations\MorphTo
    {
        return $this->morphTo();
    }

    public function payment(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    public function blogPost(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(BlogPost::class, 'blog_post_id');
    }
}
