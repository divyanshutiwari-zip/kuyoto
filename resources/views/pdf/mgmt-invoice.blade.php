<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $inv->number }}</title>
<style>
body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#111;margin:28px}
h1{font-size:22px;margin:0 0 4px}.muted{color:#666}.row{width:100%;margin-bottom:18px}.right{text-align:right}
table{width:100%;border-collapse:collapse;margin-top:12px}th,td{padding:8px;border-bottom:1px solid #e5e5e5;text-align:left}th{background:#f5f5f5;font-size:11px;text-transform:uppercase}
.tot td{border:none;padding:4px 8px}.grand td{font-weight:bold;font-size:14px;border-top:2px solid #111}
</style></head><body>
<table class="row" style="margin:0"><tr>
<td style="border:none;padding:0"><h1>TAX INVOICE</h1><div class="muted">{{ $inv->number }}</div></td>
<td style="border:none;padding:0" class="right"><strong>{{ $creator->name }}</strong><br>@if($gstin)GSTIN: {{ $gstin }}<br>@endif {{ $creator->city?->name }}</td>
</tr></table>
<table class="row"><tr>
<td style="border:none;padding:0;vertical-align:top"><div class="muted">Billed to</div><strong>{{ $inv->client_name }}</strong><br>@if($inv->client_gstin)GSTIN: {{ $inv->client_gstin }}<br>@endif{!! nl2br(e($inv->client_address)) !!}</td>
<td style="border:none;padding:0;vertical-align:top" class="right"><div class="muted">Date</div>{{ $inv->created_at?->format('d M Y') }}@if($inv->due_date)<br><span class="muted">Due</span> {{ $inv->due_date->format('d M Y') }}@endif</td>
</tr></table>
<table><thead><tr><th>Item</th><th class="right">Qty</th><th class="right">Rate</th><th class="right">Amount</th></tr></thead><tbody>
@foreach($inv->items as $i)<tr><td>{{ $i['label'] }}</td><td class="right">{{ $i['qty'] }}</td><td class="right">₹{{ number_format(($i['rate'] ?? 0)/100, 2) }}</td><td class="right">₹{{ number_format(($i['amount'] ?? 0)/100, 2) }}</td></tr>@endforeach
</tbody></table>
<table style="width:45%;margin-left:55%">
<tr class="tot"><td>Subtotal</td><td class="right">₹{{ number_format($inv->subtotal/100, 2) }}</td></tr>
@if($inv->tax_percent > 0)<tr class="tot"><td>GST {{ rtrim(rtrim(number_format($inv->tax_percent, 2), '0'), '.') }}%</td><td class="right">₹{{ number_format($inv->tax/100, 2) }}</td></tr>@endif
<tr class="grand"><td>Total</td><td class="right">₹{{ number_format($inv->total/100, 2) }}</td></tr>
</table>
<p class="muted" style="margin-top:40px">Generated with {{ setting('site.name', 'Kuyoto') }} creator tools.</p>
</body></html>
