<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Offer;
use App\Models\Theme;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class OfferResource extends Resource
{
    public static string $model = Offer::class;
    public static string $label = 'Offers & festive banners';
    public static string $singular = 'Offer';
    public static string $icon = 'fa-gift';
    public static string $permission = 'growth';
    public static string $group = 'Growth';
    public static array $searchable = ['name', 'code'];

    public function fields(): array
    {
        return [
            ['name' => 'name', 'type' => 'text', 'label' => 'Internal name', 'rules' => 'required|max:120'],
            ['name' => 'banner_text', 'type' => 'trans', 'label' => 'Top banner text', 'rules' => 'required|string|max:200'],
            ['name' => 'link', 'type' => 'url', 'label' => 'Link', 'rules' => 'nullable|max:255', 'col' => 'half'],
            ['name' => 'code', 'type' => 'text', 'label' => 'Coupon code to show', 'rules' => 'nullable|max:30', 'col' => 'half'],
            ['name' => 'audience', 'type' => 'select', 'label' => 'Show to', 'rules' => 'required|in:all,brand,creator,guest', 'options' => self::enum(['all', 'brand', 'creator', 'guest']), 'col' => 'half'],
            ['name' => 'theme_id', 'type' => 'select', 'label' => 'Switch theme while running (festive)', 'rules' => 'nullable|exists:themes,id', 'options' => self::options(Theme::class), 'col' => 'half'],
            ['name' => 'starts_at', 'type' => 'datetime', 'label' => 'Starts', 'rules' => 'required|date', 'col' => 'half'],
            ['name' => 'ends_at', 'type' => 'datetime', 'label' => 'Ends', 'rules' => 'required|date|after:starts_at', 'col' => 'half'],
            ['name' => 'is_active', 'type' => 'bool', 'label' => 'Active', 'default' => true],
        ];
    }

    public function columns(): array
    {
        return [['name' => 'name', 'label' => 'Offer'], ['name' => 'banner_text', 'label' => 'Banner', 'type' => 'trans'], ['name' => 'code', 'label' => 'Code', 'type' => 'code'],
            ['name' => 'starts_at', 'label' => 'From', 'type' => 'date'], ['name' => 'ends_at', 'label' => 'To', 'type' => 'date'], ['name' => 'is_active', 'label' => 'Active', 'type' => 'bool']];
    }

    public function saved(Model $m, array $data, Request $r): void
    {
        \Illuminate\Support\Facades\Cache::increment('cms.version');
    }
}
