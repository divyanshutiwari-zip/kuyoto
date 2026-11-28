<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\AdSlot;

class AdSlotResource extends Resource
{
    public static string $model = AdSlot::class;
    public static string $label = 'Ad slots & pricing';
    public static string $singular = 'Ad slot';
    public static string $icon = 'fa-rectangle-ad';
    public static string $permission = 'ads';
    public static string $group = 'Growth';
    public static string $sort = 'sort';
    public static string $dir = 'asc';

    public function fields(): array
    {
        return [
            ['name' => 'key', 'type' => 'text', 'label' => 'Key', 'rules' => 'required|alpha_dash|max:40|unique:ad_slots,key,{id}', 'col' => 'third', 'help' => 'Referenced by the CMS “Ad slot” section'],
            ['name' => 'name', 'type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120', 'col' => 'third'],
            ['name' => 'placement', 'type' => 'select', 'label' => 'Placement', 'rules' => 'required|max:40', 'col' => 'third',
                'options' => self::enum(['home_banner' => 'Homepage banner', 'directory_inline' => 'Directory (between cards)', 'directory_top' => 'Directory top', 'profile_sidebar' => 'Creator profile', 'blog_inline' => 'Blog article', 'dashboard_card' => 'Dashboard card', 'featured_creator' => 'Featured creator boost'])],
            ['name' => 'size_hint', 'type' => 'text', 'label' => 'Image size hint', 'rules' => 'nullable|max:40', 'col' => 'third', 'help' => 'e.g. 1200×300'],
            ['name' => 'pricing_model', 'type' => 'select', 'label' => 'Pricing', 'rules' => 'required|in:fixed_day,cpc,cpm', 'options' => self::enum(['fixed_day' => 'Per day', 'cpc' => 'Per click', 'cpm' => 'Per 1000 views']), 'col' => 'third'],
            ['name' => 'price', 'type' => 'money', 'label' => 'Price (₹)', 'rules' => 'required|numeric|min:0', 'col' => 'third'],
            ['name' => 'max_active', 'type' => 'number', 'label' => 'Max ads running at once', 'rules' => 'required|integer|min:1|max:50', 'col' => 'third'],
            ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'rules' => 'nullable|integer', 'col' => 'third'],
            ['name' => 'is_active', 'type' => 'bool', 'label' => 'Open for booking', 'default' => true, 'col' => 'third'],
        ];
    }

    public function columns(): array
    {
        return [['name' => 'name', 'label' => 'Slot'], ['name' => 'key', 'label' => 'Key', 'type' => 'code'], ['name' => 'placement', 'label' => 'Where', 'type' => 'badge'],
            ['name' => 'pricing_model', 'label' => 'Model'], ['name' => 'price', 'label' => 'Price', 'type' => 'money'], ['name' => 'max_active', 'label' => 'Max'], ['name' => 'is_active', 'label' => 'Open', 'type' => 'bool']];
    }
}
