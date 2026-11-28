<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Refunds. With the UPI Gateway in "manual" refund mode, a refund waits here until the owner has sent the money by UPI. */
class RefundResource extends Resource
{
    public static string $model = \App\Models\Refund::class;
    public static string $label = 'Refunds';
    public static string $singular = 'Refund';
    public static string $icon = 'fa-rotate-left';
    public static string $permission = 'finance';
    public static ?string $editAbility = 'finance.act';
    public static string $group = 'Money';
    public static array $searchable = ['gateway_refund_id', 'reason'];
    public static bool $readOnly = true;

    public function with(): array
    {
        return ['payment.payer'];
    }

    public function fields(): array
    {
        return [['name' => 'amount_fmt', 'type' => 'readonly', 'label' => 'Amount', 'value' => fn ($m) => rupees($m->amount, true)],
            ['name' => 'to', 'type' => 'readonly', 'label' => 'Send to', 'value' => fn ($m) => trim(($m->payment?->payer?->business_name ?: $m->payment?->payer?->name).' · '.$m->payment?->payer?->phone.' · '.$m->payment?->payer?->email, ' ·')],
            ['name' => 'paid_ref', 'type' => 'readonly', 'label' => 'Original payment (UTR)', 'value' => fn ($m) => $m->payment?->gateway_payment_id],
            ['name' => 'reason', 'type' => 'readonly', 'label' => 'Reason'], ['name' => 'gateway_refund_id', 'type' => 'readonly', 'label' => 'Reference'], ['name' => 'status', 'type' => 'readonly', 'label' => 'Status']];
    }

    public function columns(): array
    {
        return [['name' => 'gateway_refund_id', 'label' => 'Reference', 'type' => 'code'], ['name' => 'amount', 'label' => 'Amount', 'type' => 'money'], ['name' => 'reason', 'label' => 'Reason'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'badge'], ['name' => 'created_at', 'label' => 'When', 'type' => 'datetime']];
    }

    public function filters(): array
    {
        return [['name' => 'status', 'label' => 'Status', 'options' => self::enum(['pending', 'processed'])]];
    }

    public function actions(): array
    {
        return [['key' => 'sent', 'label' => 'I have sent this money', 'icon' => 'fa-circle-check', 'confirm' => 'Mark this refund as sent by UPI?', 'when' => fn ($m) => $m->status === 'pending']];
    }

    public function runAction(string $key, Model $m, Request $r): ?string
    {
        if ($key !== 'sent' || $m->status !== 'pending') {
            return 'Nothing to do.';
        }
        $m->update(['status' => 'processed', 'processed_at' => now(), 'approved_by' => $r->user('admin')->id]);
        app(\App\Domain\Audit\Audit::class)->log('refund.sent_manually', $m);

        return 'Marked as sent.';
    }
}
