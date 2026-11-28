<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#111}h1{font-size:20px;margin:0}table{width:100%;border-collapse:collapse;margin-top:16px}
th,td{padding:8px;border-bottom:1px solid #ddd;text-align:left}td.r,th.r{text-align:right}.muted{color:#666}.tot td{font-weight:bold;border-top:2px solid #111}
</style></head><body>
<table style="margin:0"><tr><td><h1>{{ $inv->seller_name }}</h1><div class="muted">{!! nl2br(e($address)) !!}</div>@if($inv->seller_gstin)<div>GSTIN: {{ $inv->seller_gstin }}</div>@endif</td>
<td class="r"><h1>TAX INVOICE</h1><div>{{ $inv->number }}</div><div class="muted">{{ $inv->issued_at->format('d M Y') }}</div></td></tr></table>
<p><strong>Billed to:</strong> {{ $inv->buyer_name }} @if($inv->buyer_gstin)<br>GSTIN: {{ $inv->buyer_gstin }}@endif</p>
<table><thead><tr><th>Description</th><th class="r">Amount</th><th class="r">GST</th></tr></thead><tbody>
@foreach($inv->lines as $l)<tr><td>{{ $l['label'] }}</td><td class="r">{{ rupees((int) $l['amount'], true) }}</td><td class="r">{{ rupees((int) $l['tax'], true) }}</td></tr>@endforeach
<tr class="tot"><td>Total</td><td class="r" colspan="2">{{ rupees($inv->total, true) }}</td></tr></tbody></table>
<p class="muted">{{ $footer }}</p>
</body></html>
