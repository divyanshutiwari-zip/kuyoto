<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Domain\Pricing\Pricing;
use App\Models\Category;
use App\Models\CommissionRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CommissionRuleResource extends Resource
{
    public static string $model = CommissionRule::class;
    public static string $label = 'Commission rules';
    public static string $singular = 'Commission rule';
    public static string $icon = 'fa-percent';
    public static string $permission = 'pricing';
    public static string $group = 'Money';

    public function fields(): array
    {
        return [
            ['name' => 'scope', 'type' => 'select', 'label' => 'Applies to', 'rules' => 'required|in:influencer,city,category', 'options' => self::enum(['influencer' => 'One creator (highest priority)', 'category' => 'A category', 'city' => 'A city']),
                'help' => 'Priority: creator → category → city → global settings (Settings → Commerce).'],
            ['name' => 'influencer_id', 'type' => 'relation', 'label' => 'Creator', 'endpoint' => 'creators', 'rules' => 'nullable|required_if:scope,influencer|exists:influencers,id', 'show_if' => ['scope', 'influencer']],
            ['name' => 'city_id', 'type' => 'relation', 'label' => 'City', 'endpoint' => 'locations', 'rules' => 'nullable|required_if:scope,city|exists:locations,id', 'show_if' => ['scope', 'city']],
            ['name' => 'category_id', 'type' => 'select', 'label' => 'Category', 'options' => self::options(Category::class), 'rules' => 'nullable|required_if:scope,category|exists:categories,id', 'show_if' => ['scope', 'category']],
            ['name' => 'brand_markup_percent', 'type' => 'percent', 'label' => 'Brand markup %', 'rules' => 'nullable|numeric|between:0,100', 'col' => 'half', 'help' => 'Blank = inherit'],
            ['name' => 'influencer_commission_percent', 'type' => 'percent', 'label' => 'Creator commission %', 'rules' => 'nullable|numeric|between:0,100', 'col' => 'half'],
            ['name' => 'platform_fee_flat', 'type' => 'money', 'label' => 'Platform fee (₹, flat)', 'rules' => 'nullable|numeric|min:0', 'col' => 'half'],
            ['name' => 'gst_percent', 'type' => 'percent', 'label' => 'GST % on fees', 'rules' => 'nullable|numeric|between:0,28', 'col' => 'half'],
            ['name' => 'is_active', 'type' => 'bool', 'label' => 'Active', 'default' => true],
        ];
    }

    public function columns(): array
    {
        return [['name' => 'scope', 'label' => 'Scope', 'type' => 'badge'],
            ['name' => 'target', 'label' => 'Target', 'value' => fn ($m) => $m->influencer?->name ?? $m->city?->name ?? $m->category?->name ?? '—'],
            ['name' => 'brand_markup_percent', 'label' => 'Markup %'], ['name' => 'influencer_commission_percent', 'label' => 'Commission %'],
            ['name' => 'platform_fee_flat', 'label' => 'Fee', 'type' => 'money'], ['name' => 'is_active', 'label' => 'Active', 'type' => 'bool']];
    }

    public function with(): array
    {
        return ['influencer:id,name', 'city:id,name', 'category:id,name'];
    }

    public function saved(Model $m, array $data, Request $r): void
    {
        app(Pricing::class)->flush();
    }
}
