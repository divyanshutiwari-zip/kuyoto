<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ReferralContestResource extends Resource
{
    public static string $model = \App\Models\ReferralContest::class;
    public static string $label = 'Referral contests';
    public static string $singular = 'Contest';
    public static string $icon = 'fa-trophy';
    public static string $permission = 'coupons';
    public static string $group = 'Growth';
    public static array $searchable = ['name'];

    public function fields(): array
    {
        return [['name' => 'name', 'type' => 'text', 'label' => 'Contest name', 'rules' => 'required|max:120'],
            ['name' => 'audience', 'type' => 'select', 'label' => 'For', 'rules' => 'required|in:all,creator,brand', 'options' => self::enum(['all' => 'Everyone', 'creator' => 'Creators', 'brand' => 'Brands']), 'col' => 'third'],
            ['name' => 'starts_at', 'type' => 'datetime', 'label' => 'Starts', 'rules' => 'required|date', 'col' => 'third'],
            ['name' => 'ends_at', 'type' => 'datetime', 'label' => 'Ends', 'rules' => 'required|date|after:starts_at', 'col' => 'third'],
            ['name' => 'prizes', 'type' => 'tags', 'label' => 'Prizes (1st, 2nd, 3rd…)', 'rules' => 'nullable|array'],
            ['name' => 'is_active', 'type' => 'bool', 'label' => 'Active', 'default' => true]];
    }

    public function columns(): array
    {
        return [['name' => 'name', 'label' => 'Name'], ['name' => 'audience', 'label' => 'For', 'type' => 'badge'], ['name' => 'starts_at', 'label' => 'Starts', 'type' => 'datetime'], ['name' => 'ends_at', 'label' => 'Ends', 'type' => 'datetime'], ['name' => 'is_active', 'label' => 'Active', 'type' => 'bool']];
    }
}
