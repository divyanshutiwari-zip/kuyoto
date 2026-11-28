<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class EventTicketResource extends Resource
{
    public static string $model = \App\Models\EventTicket::class;
    public static string $label = 'Event tickets';
    public static string $singular = 'Ticket';
    public static string $icon = 'fa-qrcode';
    public static string $permission = 'cms';
    public static string $group = 'Growth';
    public static array $searchable = ['public_id'];
    public static bool $readOnly = true;
    public static bool $canCreate = false;
    public static bool $canDelete = false;

    public function fields(): array
    {
        return [['name' => 'public_id', 'type' => 'readonly', 'label' => 'Ticket code'], ['name' => 'qty', 'type' => 'readonly', 'label' => 'Qty'], ['name' => 'status', 'type' => 'readonly', 'label' => 'Status']];
    }

    public function columns(): array
    {
        return [['name' => 'public_id', 'label' => 'Ticket code'], ['name' => 'event.title', 'label' => 'Event'], ['name' => 'qty', 'label' => 'Qty', 'type' => 'number'], ['name' => 'amount', 'label' => 'Paid', 'type' => 'money'], ['name' => 'status', 'label' => 'Status', 'type' => 'badge'], ['name' => 'checked_in_at', 'label' => 'Checked in', 'type' => 'datetime']];
    }

    public function with(): array
    {
        return ['event'];
    }

    public function actions(): array
    {
        return [['key' => 'checkin', 'label' => 'Check in', 'icon' => 'fa-circle-check']];
    }

    public function runAction(string $key, Model $m, Request $r): ?string
    {
        if ($key === 'checkin' && $m->status === 'paid') {
            $m->update(['status' => 'checked_in', 'checked_in_at' => now()]);

            return 'Checked in.';
        }

        return 'Ticket is not valid for entry (status: '.$m->status.').';
    }
}
