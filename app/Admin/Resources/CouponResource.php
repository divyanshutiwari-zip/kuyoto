<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CouponResource extends Resource
{
    public static string $model = Coupon::class;
    public static string $label = 'Coupons';
    public static string $singular = 'Coupon';
    public static string $icon = 'fa-ticket';
    public static string $permission = 'growth';
    public static string $group = 'Growth';
    public static array $searchable = ['code', 'description'];

    public function fields(): array
    {
        return [
            ['name' => 'code', 'type' => 'text', 'label' => 'Code', 'rules' => 'required|alpha_dash|max:30|unique:coupons,code,{id}', 'col' => 'third', 'upper' => true],
            ['name' => 'type', 'type' => 'select', 'label' => 'Type', 'rules' => 'required|in:percent,flat', 'options' => self::enum(['percent' => 'Percent off', 'flat' => 'Flat ₹ off']), 'col' => 'third'],
            ['name' => 'value', 'type' => 'number', 'label' => 'Value', 'rules' => 'required|integer|min:1', 'col' => 'third', 'help' => 'Percent: whole number (10 = 10%). Flat: in paise (10000 = ₹100).'],
            ['name' => 'description', 'type' => 'text', 'label' => 'Description (internal)', 'rules' => 'nullable|max:200'],
            ['name' => 'max_discount', 'type' => 'money', 'label' => 'Max discount (₹)', 'rules' => 'nullable|numeric|min:0', 'col' => 'third'],
            ['name' => 'min_amount', 'type' => 'money', 'label' => 'Minimum order (₹)', 'rules' => 'nullable|numeric|min:0', 'col' => 'third'],
            ['name' => 'applies_to', 'type' => 'select', 'label' => 'Applies to', 'rules' => 'required|in:booking,plan,ad,sponsored,any', 'options' => self::enum(['booking', 'plan', 'ad', 'sponsored', 'any']), 'col' => 'third'],
            ['name' => 'audience', 'type' => 'select', 'label' => 'Who can use', 'rules' => 'required|in:all,brand,creator', 'options' => self::enum(['all', 'brand', 'creator']), 'col' => 'third'],
            ['name' => 'usage_limit', 'type' => 'number', 'label' => 'Total uses (blank = unlimited)', 'rules' => 'nullable|integer|min:1', 'col' => 'third'],
            ['name' => 'per_user_limit', 'type' => 'number', 'label' => 'Uses per account', 'rules' => 'required|integer|min:1', 'default' => 1, 'col' => 'third'],
            ['name' => 'starts_at', 'type' => 'datetime', 'label' => 'Starts', 'rules' => 'nullable|date', 'col' => 'half'],
            ['name' => 'ends_at', 'type' => 'datetime', 'label' => 'Ends', 'rules' => 'nullable|date|after:starts_at', 'col' => 'half'],
            ['name' => 'first_order_only', 'type' => 'bool', 'label' => 'First order only', 'col' => 'half'],
            ['name' => 'is_active', 'type' => 'bool', 'label' => 'Active', 'default' => true, 'col' => 'half'],
        ];
    }

    public function columns(): array
    {
        return [['name' => 'code', 'label' => 'Code', 'type' => 'code'], ['name' => 'deal', 'label' => 'Deal', 'value' => fn ($m) => $m->type === 'percent' ? $m->value.'%' : rupees($m->value)],
            ['name' => 'applies_to', 'label' => 'On', 'type' => 'badge'], ['name' => 'used', 'label' => 'Used', 'value' => fn ($m) => $m->used_count.($m->usage_limit ? ' / '.$m->usage_limit : '')],
            ['name' => 'ends_at', 'label' => 'Ends', 'type' => 'date'], ['name' => 'is_active', 'label' => 'Active', 'type' => 'bool']];
    }

    public function saving(Model $m, array $data, Request $r): void
    {
        $m->code = strtoupper((string) $m->code);
    }
}
