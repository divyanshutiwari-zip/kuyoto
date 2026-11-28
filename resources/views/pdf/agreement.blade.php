<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Collaboration agreement</title>
<style>
body{font-family:DejaVu Sans,sans-serif;font-size:11.5px;color:#111;margin:32px;line-height:1.55}
h1{font-size:19px;margin:0 0 2px}h2{font-size:13px;margin:16px 0 4px}.muted{color:#666}
table{width:100%;border-collapse:collapse;margin-top:8px}td{padding:6px 8px;border:1px solid #e5e5e5;vertical-align:top}td.k{width:32%;background:#f7f7f7}
</style></head><body>
<h1>Collaboration agreement</h1>
<div class="muted">Booking #{{ $b->public_id }} · generated {{ now()->format('d M Y, H:i') }}</div>
<h2>1. Parties</h2>
<table><tr><td class="k">Brand</td><td>{{ $b->user->business_name ?: $b->user->name }}@if($b->user->gstin) · GSTIN {{ $b->user->gstin }}@endif</td></tr>
<tr><td class="k">Creator</td><td>{{ $b->influencer->name }} (@{{ $b->influencer->username }})@if($b->influencer->city), {{ $b->influencer->city->name }}@endif</td></tr>
<tr><td class="k">Platform</td><td>{{ $site }} — facilitates the booking, holds payment and releases it as described below. Not a party to the creative work.</td></tr></table>
<h2>2. Work</h2>
<table><tr><td class="k">Title</td><td>{{ $b->title }}</td></tr>
<tr><td class="k">Deliverables</td><td>@forelse($b->deliverables ?? [] as $d){{ $d['qty'] ?? 1 }} × {{ __('ui.deliverable.'.($d['type'] ?? 'post')) }}@if(!$loop->last), @endif @empty As described in the brief @endforelse</td></tr>
<tr><td class="k">Brief</td><td>{!! nl2br(e($b->brief)) !!}</td></tr>
<tr><td class="k">Due date</td><td>{{ $b->due_date?->format('d M Y') ?? 'As agreed in chat' }}</td></tr>
<tr><td class="k">Usage rights</td><td>{{ $b->usage_rights_days }} days from delivery, for the Brand’s own channels and ads unless agreed otherwise in writing.</td></tr>
@if($b->draft_required)<tr><td class="k">Draft approval</td><td>The Creator shares a draft for the Brand’s approval before posting.</td></tr>@endif</table>
<h2>3. Consideration</h2>
<table>
@if($b->is_barter)<tr><td class="k">Barter</td><td>{{ $b->barter_offer }}@if($b->barter_value) (approx. value ₹{{ number_format($b->barter_value/100) }})@endif. No money is paid to the Creator through the platform.</td></tr>
@elseif($viewer === 'brand')<tr><td class="k">Total paid by Brand</td><td>₹{{ number_format(($f->brand_pays_total ?? 0)/100, 2) }} (all-inclusive; GST invoice issued separately)</td></tr>
@else<tr><td class="k">Creator rate</td><td>₹{{ number_format(($f->influencer_rate ?? 0)/100, 2) }}</td></tr><tr><td class="k">Net payout to Creator</td><td>₹{{ number_format(($f->influencer_net_payout ?? 0)/100, 2) }} (after platform commission, before TDS)</td></tr>@endif
@if(!$b->is_barter)<tr><td class="k">Payment</td><td>Held by the platform’s payment partner from the date of payment and released to the Creator when the Brand approves the delivery, or automatically after the approval window.</td></tr>@endif
</table>
<h2>4. Terms</h2>
<p>{!! nl2br(e($b->terms_snapshot ?: 'The Creator will deliver original content matching the brief by the due date and confirms they hold the rights to everything delivered. The Brand will review within the approval window. Both sides keep all communication and payment on the platform.')) !!}</p>
@if($b->cancellation_policy_snapshot)<h2>5. Cancellation</h2><p>{!! nl2br(e($b->cancellation_policy_snapshot)) !!}</p>@endif
<h2>Electronic acceptance record</h2>
<table><tr><td class="k">Requested by Brand</td><td>{{ $b->created_at?->format('d M Y, H:i') }}</td></tr>
<tr><td class="k">Accepted by Creator</td><td>{{ $accepted?->format('d M Y, H:i') ?? '—' }}</td></tr>
<tr><td class="k">{{ $b->is_barter ? 'Confirmed by Brand' : 'Paid by Brand' }}</td><td>{{ $paid?->format('d M Y, H:i') ?? $b->paid_at?->format('d M Y, H:i') ?? '—' }}</td></tr></table>
<p class="muted" style="margin-top:18px">Both parties accepted these terms electronically on {{ $site }} by taking the actions recorded above. This record is generated from platform logs.</p>
</body></html>
