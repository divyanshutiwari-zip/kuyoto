<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ReferralResource extends Resource
{
    public static string $model = \App\Models\Referral::class;
    public static string $label = 'Referrals';
    public static string $singular = 'Referral';
    public static string $icon = 'fa-user-plus';
    public static string $permission = 'growth';
    public static string $group = 'Growth';
    public static array $searchable = ['code'];
    public static bool $readOnly = true;

    public function fields(): array
    {
        return [['name' => 'code', 'type' => 'readonly', 'label' => 'Code'], ['name' => 'status', 'type' => 'readonly', 'label' => 'Status']];
    }

    public function columns(): array
    {
        return [['name' => 'code', 'label' => 'Code', 'type' => 'code'], ['name' => 'referrer', 'label' => 'Referrer', 'value' => fn ($m) => $m->referrer_type.' #'.$m->referrer_id],
            ['name' => 'referred', 'label' => 'Joined', 'value' => fn ($m) => $m->referred_type.' #'.$m->referred_id], ['name' => 'status', 'label' => 'Status', 'type' => 'badge'],
            ['name' => 'reward', 'label' => 'Reward', 'type' => 'money'], ['name' => 'created_at', 'label' => 'When', 'type' => 'date']];
    }

    public function filters(): array
    {
        return [['name' => 'status', 'label' => 'Status', 'options' => self::enum(['pending', 'qualified', 'rewarded', 'rejected'])]];
    }
}
