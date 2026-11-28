<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PaymentResource extends Resource
{
    public static string $model = \App\Models\Payment::class;
    public static string $label = 'Payments';
    public static string $singular = 'Payment';
    public static string $icon = 'fa-credit-card';
    public static string $permission = 'finance';
    public static ?string $editAbility = 'finance.act';
    public static string $group = 'Money';
    public static array $searchable = ['public_id', 'gateway_order_id', 'gateway_payment_id'];
    public static bool $readOnly = true;

    public function fields(): array
    {
        return [['name' => 'public_id', 'type' => 'readonly', 'label' => 'ID'], ['name' => 'gateway', 'type' => 'readonly', 'label' => 'Gateway'],
            ['name' => 'amount_fmt', 'type' => 'readonly', 'label' => 'Amount', 'value' => fn ($m) => rupees($m->amount, true)],
            ['name' => 'for', 'type' => 'readonly', 'label' => 'For', 'value' => fn ($m) => $m->payable_type.' #'.$m->payable_id],
            ['name' => 'by', 'type' => 'readonly', 'label' => 'Paid by', 'value' => fn ($m) => $m->payer_type.' #'.$m->payer_id],
            ['name' => 'gateway_order_id', 'type' => 'readonly', 'label' => 'Gateway order'], ['name' => 'gateway_payment_id', 'type' => 'readonly', 'label' => 'Gateway payment'],
            ['name' => 'status', 'type' => 'readonly', 'label' => 'Status'], ['name' => 'method', 'type' => 'readonly', 'label' => 'Method']];
    }

    public function columns(): array
    {
        return [['name' => 'public_id', 'label' => 'ID', 'type' => 'code'], ['name' => 'payable_type', 'label' => 'For', 'type' => 'badge'], ['name' => 'amount', 'label' => 'Amount', 'type' => 'money'],
            ['name' => 'gateway', 'label' => 'Gateway'], ['name' => 'status', 'label' => 'Status', 'type' => 'badge'], ['name' => 'created_at', 'label' => 'When', 'type' => 'datetime']];
    }

    public function filters(): array
    {
        return [['name' => 'status', 'label' => 'Status', 'options' => self::enum(['created', 'paid', 'failed', 'refunded', 'partially_refunded'])],
            ['name' => 'payable_type', 'label' => 'For', 'options' => self::enum(['booking', 'ad', 'subscription', 'wallet', 'sponsored_order'])], ['name' => 'gateway', 'label' => 'Gateway', 'options' => self::enum(['upigateway', 'razorpay', 'cashfree', 'fake', 'wallet'])]];
    }

    public function actions(): array
    {
        return [['key' => 'refund', 'label' => 'Full refund', 'icon' => 'fa-rotate-left', 'tone' => 'danger', 'confirm' => 'Refund the full amount to the payer?', 'when' => fn ($m) => $m->status === 'paid']];
    }

    public function runAction(string $key, Model $m, Request $r): ?string
    {
        app(\App\Domain\Payments\PaymentService::class)->refund($m, $m->amount, 'Admin refund', $r->user('admin'));

        return 'Refund started.';
    }
}
