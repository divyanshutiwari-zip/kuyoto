<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class InvoiceResource extends Resource
{
    public static string $model = \App\Models\Invoice::class;
    public static string $label = 'GST invoices';
    public static string $singular = 'Invoice';
    public static string $icon = 'fa-file-invoice';
    public static string $permission = 'finance';
    public static ?string $editAbility = 'finance.act';
    public static string $group = 'Money';
    public static array $searchable = ['number', 'buyer_name', 'buyer_gstin'];
    public static bool $readOnly = true;

    public function fields(): array
    {
        return [['name' => 'number', 'type' => 'readonly', 'label' => 'Number'], ['name' => 'buyer_name', 'type' => 'readonly', 'label' => 'Buyer'], ['name' => 'buyer_gstin', 'type' => 'readonly', 'label' => 'Buyer GSTIN'],
            ['name' => 'lines_fmt', 'type' => 'readonly', 'label' => 'Lines', 'value' => fn ($m) => collect($m->lines)->map(fn ($l) => ($l['label'] ?? '').' — '.rupees((int) ($l['amount'] ?? 0), true))->implode("\n")],
            ['name' => 'total_fmt', 'type' => 'readonly', 'label' => 'Total', 'value' => fn ($m) => rupees($m->total, true)]];
    }

    public function columns(): array
    {
        return [['name' => 'number', 'label' => 'Number', 'type' => 'code'], ['name' => 'buyer_name', 'label' => 'Buyer'], ['name' => 'subtotal', 'label' => 'Subtotal', 'type' => 'money'], ['name' => 'tax', 'label' => 'GST', 'type' => 'money'],
            ['name' => 'total', 'label' => 'Total', 'type' => 'money'], ['name' => 'issued_at', 'label' => 'Issued', 'type' => 'date']];
    }
}
