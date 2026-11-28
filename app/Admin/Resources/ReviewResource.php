<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ReviewResource extends Resource
{
    public static string $model = \App\Models\Review::class;
    public static string $label = 'Reviews';
    public static string $singular = 'Review';
    public static string $icon = 'fa-star';
    public static string $permission = 'reviews';
    public static string $group = 'Trust & safety';
    public static array $searchable = ['comment', 'reply'];
    public static bool $canCreate = false;

    public function fields(): array
    {
        return [['name' => 'rating', 'type' => 'number', 'label' => 'Rating', 'rules' => 'required|integer|between:1,5', 'col' => 'third'],
            ['name' => 'status', 'type' => 'select', 'label' => 'Status', 'rules' => 'required|in:visible,hidden', 'options' => self::enum(['visible', 'hidden']), 'col' => 'third'],
            ['name' => 'comment', 'type' => 'textarea', 'label' => 'Comment', 'rules' => 'nullable|max:2000'], ['name' => 'reply', 'type' => 'textarea', 'label' => 'Reply', 'rules' => 'nullable|max:2000']];
    }

    public function columns(): array
    {
        return [['name' => 'rating', 'label' => 'Rating', 'type' => 'rating'], ['name' => 'comment', 'label' => 'Comment', 'type' => 'excerpt'], ['name' => 'reviewer_type', 'label' => 'From', 'type' => 'badge'],
            ['name' => 'booking', 'label' => 'Booking', 'value' => fn ($m) => $m->booking?->public_id], ['name' => 'status', 'label' => 'Status', 'type' => 'badge'], ['name' => 'created_at', 'label' => 'When', 'type' => 'date']];
    }

    public function with(): array
    {
        return ['booking:id,public_id'];
    }

    public function filters(): array
    {
        return [['name' => 'status', 'label' => 'Status', 'options' => self::enum(['visible', 'hidden'])], ['name' => 'rating', 'label' => 'Rating', 'options' => self::enum([1 => '1 star', 2 => '2 stars', 3 => '3 stars', 4 => '4 stars', 5 => '5 stars'])]];
    }

    public function saved(Model $m, array $data, Request $r): void
    {
        if ($m->reviewee_type === 'creator' && ($i = \App\Models\Influencer::find($m->reviewee_id))) {
            $agg = \App\Models\Review::where('reviewee_type', 'creator')->where('reviewee_id', $i->id)->where('status', 'visible');
            $i->update(['rating' => round((float) $agg->avg('rating'), 2), 'reviews_count' => $agg->count()]);
        }
    }
}
