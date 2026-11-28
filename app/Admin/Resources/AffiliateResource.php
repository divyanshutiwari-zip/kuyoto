<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Affiliate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AffiliateResource extends Resource
{
    public static string $model = Affiliate::class;
    public static string $label = 'Affiliates';
    public static string $singular = 'Affiliate';
    public static string $icon = 'fa-handshake';
    public static string $permission = 'growth';
    public static string $group = 'Growth';
    public static array $searchable = ['name', 'email', 'code'];

    public function fields(): array
    {
        return [
            ['name' => 'name', 'type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120', 'col' => 'half'],
            ['name' => 'email', 'type' => 'email', 'label' => 'Email', 'rules' => 'required|email|unique:affiliates,email,{id}', 'col' => 'half'],
            ['name' => 'phone', 'type' => 'text', 'label' => 'Phone', 'rules' => 'nullable|max:20', 'col' => 'third'],
            ['name' => 'code', 'type' => 'text', 'label' => 'Tracking code (?aff=)', 'rules' => 'required|alpha_dash|max:20|unique:affiliates,code,{id}', 'col' => 'third'],
            ['name' => 'status', 'type' => 'select', 'label' => 'Status', 'rules' => 'required|in:pending,active,paused,rejected', 'options' => self::enum(['pending', 'active', 'paused', 'rejected']), 'col' => 'third'],
            ['name' => 'commission_type', 'type' => 'select', 'label' => 'Commission type', 'rules' => 'required|in:percent,flat', 'options' => self::enum(['percent' => 'Percent of platform revenue', 'flat' => 'Flat per signup/booking']), 'col' => 'half'],
            ['name' => 'commission_value', 'type' => 'number', 'label' => 'Commission value', 'rules' => 'required|numeric|min:0', 'col' => 'half', 'help' => 'Percent (e.g. 10) or paise for flat'],
            ['name' => 'website', 'type' => 'url', 'label' => 'Website / channel', 'rules' => 'nullable|max:255'],
            ['name' => 'notes', 'type' => 'textarea', 'label' => 'Notes', 'rules' => 'nullable|max:2000'],
        ];
    }

    public function columns(): array
    {
        return [['name' => 'name', 'label' => 'Name'], ['name' => 'code', 'label' => 'Code', 'type' => 'code'], ['name' => 'status', 'label' => 'Status', 'type' => 'badge'],
            ['name' => 'clicks_count', 'label' => 'Clicks', 'type' => 'number'], ['name' => 'conversions_count', 'label' => 'Conversions', 'type' => 'number'], ['name' => 'balance', 'label' => 'Owed', 'type' => 'money']];
    }

    public function query(\Illuminate\Database\Eloquent\Builder $q, Request $r): \Illuminate\Database\Eloquent\Builder
    {
        return $q->withCount(['clicks', 'conversions']);
    }

    public function filters(): array
    {
        return [['name' => 'status', 'label' => 'Status', 'options' => self::enum(['pending', 'active', 'paused', 'rejected'])]];
    }

    public function actions(): array
    {
        return [['key' => 'approve', 'label' => 'Approve', 'icon' => 'fa-check', 'tone' => 'success', 'when' => fn ($m) => $m->status === 'pending'],
            ['key' => 'settle', 'label' => 'Mark balance paid', 'icon' => 'fa-indian-rupee-sign', 'confirm' => 'Mark the full balance as paid out?', 'when' => fn ($m) => $m->balance > 0]];
    }

    public function runAction(string $key, Model $m, Request $r): ?string
    {
        if ($key === 'approve') {
            $m->update(['status' => 'active']);

            return 'Affiliate approved.';
        }
        if ($key === 'settle') {
            app(\App\Domain\Audit\Audit::class)->log('affiliate.settled', $m, ['balance' => $m->balance], ['balance' => 0]);
            $m->update(['balance' => 0]);

            return 'Balance settled.';
        }

        return null;
    }
}
