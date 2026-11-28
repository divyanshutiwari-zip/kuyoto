<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class GiftCardResource extends Resource
{
    public static string $model = \App\Models\GiftCard::class;
    public static string $label = 'Gift cards';
    public static string $singular = 'Gift card';
    public static string $icon = 'fa-gift';
    public static string $permission = 'coupons';
    public static string $group = 'Money';
    public static array $searchable = ['code', 'recipient_email'];

    public function fields(): array
    {
        return [['name' => 'code', 'type' => 'text', 'label' => 'Code (blank = auto)', 'rules' => 'nullable|max:24|unique:gift_cards,code,{id}', 'col' => 'half', 'upper' => true],
            ['name' => 'amount', 'type' => 'money', 'label' => 'Value (₹)', 'rules' => 'required|numeric|min:1', 'col' => 'half'],
            ['name' => 'recipient_email', 'type' => 'email', 'label' => 'For (email, optional)', 'rules' => 'nullable|email|max:190', 'col' => 'half'],
            ['name' => 'expires_at', 'type' => 'datetime', 'label' => 'Expires', 'rules' => 'nullable|date', 'col' => 'half'],
            ['name' => 'message', 'type' => 'text', 'label' => 'Message', 'rules' => 'nullable|max:255'],
            ['name' => 'is_active', 'type' => 'bool', 'label' => 'Active', 'default' => true]];
    }

    public function columns(): array
    {
        return [['name' => 'code', 'label' => 'Code'], ['name' => 'amount', 'label' => 'Value', 'type' => 'money'], ['name' => 'recipient_email', 'label' => 'For'], ['name' => 'redeemed_at', 'label' => 'Used', 'type' => 'datetime'], ['name' => 'expires_at', 'label' => 'Expires', 'type' => 'datetime'], ['name' => 'is_active', 'label' => 'Active', 'type' => 'bool']];
    }

    /** Free cards issued here cost the platform (marketing) when redeemed. */
    public function saving(Model $m, array $data, Request $r): void
    {
        if (! $m->code) {
            $m->code = \App\Http\Controllers\Brand\MoneyController::code();
        }
    }
}
