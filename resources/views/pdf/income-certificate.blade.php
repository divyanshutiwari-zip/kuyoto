<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Income certificate {{ $fy }}</title>
<style>
body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#111;margin:34px}
h1{font-size:20px;margin:0 0 4px}.muted{color:#666}.right{text-align:right}
table{width:100%;border-collapse:collapse;margin-top:14px}th,td{padding:8px;border-bottom:1px solid #e5e5e5;text-align:left}th{background:#f5f5f5;font-size:11px;text-transform:uppercase}
.grand td{font-weight:bold;font-size:14px;border-top:2px solid #111}.box{border:1px solid #ddd;padding:12px;margin-top:18px}
</style></head><body>
<h1>Income certificate</h1>
<div class="muted">No. {{ $number }} · Financial year {{ $fy }} ({{ $from->format('d M Y') }} – {{ $to->format('d M Y') }})</div>
<div class="box">This is to certify that <strong>{{ $creator->name }}</strong> (@{{ $creator->username }}@if($creator->city), {{ $creator->city->name }}@endif) received the following payments for creator services through {{ $site }} during the period above.</div>
<table><thead><tr><th>Month</th><th class="right">Bookings</th><th class="right">Amount received</th></tr></thead><tbody>
@forelse($rows as $r)<tr><td>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $r->m)->format('F Y') }}</td><td class="right">{{ $r->n }}</td><td class="right">₹{{ number_format($r->v/100, 2) }}</td></tr>
@empty<tr><td colspan="3" class="muted">No payments in this period.</td></tr>@endforelse
<tr class="grand"><td>Total</td><td class="right">{{ $count }}</td><td class="right">₹{{ number_format($total/100, 2) }}</td></tr>
</tbody></table>
@if($tds > 0)<p>TDS deducted (Sec. 194-O): ₹{{ number_format($tds/100, 2) }}</p>@endif
<p class="muted" style="margin-top:36px">Amounts are net of platform commission and before TDS. This is a system-generated statement from {{ $site }} records, issued on {{ now()->format('d M Y') }}. It is not a tax document; use Form 26AS / your CA for tax filing.</p>
</body></html>
