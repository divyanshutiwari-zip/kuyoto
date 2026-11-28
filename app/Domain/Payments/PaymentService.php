<?php

namespace App\Domain\Payments;

use App\Domain\Ads\AdService;
use App\Domain\Booking\BookingService;
use App\Domain\Growth\Subscriptions;
use App\Domain\Ledger\Ledger;
use App\Domain\Ledger\Wallets;
use App\Models\Ad;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\SponsoredPostOrder;
use App\Models\Subscription;
use App\Models\Wallet;
use App\Models\WebhookEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Creates gateway orders for any payable and settles them idempotently (checkout or webhook). */
class PaymentService
{
    public function __construct(private readonly Gateways $gateways)
    {
    }

    public function start(Model $payable, Model $payer, int $amount): array
    {
        if ($amount <= 0) {
            throw new RuntimeException('Nothing to pay.');
        }
        $gw = $this->gateways->driver();
        $p = Payment::create(['payable_type' => $payable->getMorphClass(), 'payable_id' => $payable->getKey(), 'payer_type' => $payer->getMorphClass(), 'payer_id' => $payer->getKey(),
            'gateway' => $gw->name(), 'amount' => $amount, 'status' => 'created']);
        try {
            $props = $gw->createOrder($p, ['id' => $payer->public_id ?? $payer->getKey(), 'name' => $payer->business_name ?? $payer->name, 'email' => $payer->email, 'phone' => $payer->phone]);
        } catch (\Throwable $e) {
            // Gateway down / not set up / over its limit: no half-made payment, and the payer sees a plain message instead of an error page.
            $p->update(['status' => 'failed', 'raw' => ['error' => mb_substr($e->getMessage(), 0, 300)]]);
            \Illuminate\Support\Facades\Log::error('Payment could not start ['.$gw->name().']: '.$e->getMessage());
            throw \Illuminate\Validation\ValidationException::withMessages(['payment' => $e instanceof RuntimeException && $gw instanceof UpiGateway && str_contains($e->getMessage(), 'UPI can take') ? $e->getMessage() : __('ui.payments.unavailable')]);
        }

        return ['payment' => $p->public_id, 'checkout' => $props];
    }

    /** Pay directly from the payer's Kuyoto wallet. */
    public function payFromWallet(Model $payable, Model $payer, int $amount): Payment
    {
        return DB::transaction(function () use ($payable, $payer, $amount) {
            $p = Payment::create(['payable_type' => $payable->getMorphClass(), 'payable_id' => $payable->getKey(), 'payer_type' => $payer->getMorphClass(), 'payer_id' => $payer->getKey(),
                'gateway' => 'wallet', 'amount' => $amount, 'status' => 'created']);
            app(Wallets::class)->debit($payer, $amount, 'payment', $p);
            $this->settle($p, 'wallet_'.$p->public_id, 'wallet');

            return $p;
        });
    }

    public function confirm(Payment $p, array $payload): bool
    {
        if ($p->status === 'paid') {
            return true;
        }
        $gw = $this->gateways->driver($p->gateway);
        $pid = $gw->verifyCheckout($p, $payload);
        if (! $pid && $gw instanceof UpiGateway) {
            // UPI is not instant like a card: "pending" or "under review" must stay open for the webhook / next check.
            if (in_array($gw->lastStatus, ['expired', 'failed'], true) && $p->status === 'created') {
                $p->update(['status' => 'failed']);
            }

            return false;
        }
        if (! $pid) {
            $p->update(['status' => 'failed', 'raw' => ['client' => array_intersect_key($payload, array_flip(['razorpay_payment_id', 'error']))]]);

            return false;
        }
        $this->settle($p, $pid);

        return true;
    }

    public function webhook(string $gateway, \Illuminate\Http\Request $request): bool
    {
        $e = $this->gateways->driver($gateway)->parseWebhook($request);
        if (! $e) {
            return false;
        }
        $event = WebhookEvent::firstOrCreate(['event_id' => $gateway.':'.$e['event_id']], ['gateway' => $gateway, 'type' => $e['type'], 'payload' => $request->json()->all()]);
        if ($event->processed_at) {
            return true; // idempotent replay
        }
        $p = Payment::where('gateway_order_id', $e['order_id'])->first();
        if ($p) {
            match ($e['type']) {
                'paid' => $this->settle($p, (string) $e['payment_id']),
                'failed' => $p->status === 'created' ? $p->update(['status' => 'failed']) : null,
                default => null,
            };
        }
        $event->update(['status' => $p ? 'processed' : 'unmatched', 'processed_at' => now()]);

        return true;
    }

    /** Idempotent: row lock + status check, then hand off to the payable's domain service. */
    public function settle(Payment $p, string $gatewayPaymentId, ?string $method = null): void
    {
        DB::transaction(function () use ($p, $gatewayPaymentId, $method) {
            $p = Payment::whereKey($p->id)->lockForUpdate()->first();
            if ($p->status === 'paid') {
                return;
            }
            $p->update(['status' => 'paid', 'gateway_payment_id' => $gatewayPaymentId, 'paid_at' => now(), 'method' => $method ?? $p->method]);
            $source = $p->gateway === 'wallet' ? 'brand_wallet' : 'gateway_clearing';
            $payable = $p->payable;
            match (true) {
                $payable instanceof Booking => app(BookingService::class)->markPaid($payable, $p, $source),
                $payable instanceof Ad => app(AdService::class)->markPaid($payable, $p, $source),
                $payable instanceof Subscription => app(Subscriptions::class)->markPaid($payable, $p, $source),
                $payable instanceof SponsoredPostOrder => $this->sponsoredPaid($payable, $p, $source),
                $payable instanceof Wallet => $this->topupPaid($payable, $p),
                $payable instanceof \App\Models\EventTicket => $this->ticketPaid($payable, $p, $source),
                default => null,
            };
        });
    }

    private function ticketPaid(\App\Models\EventTicket $t, Payment $p, string $source): void
    {
        $gst = (int) round($p->amount - $p->amount / (1 + (float) setting('commerce.gst_percent', 18) / 100));
        app(Ledger::class)->post([[$source, $p->amount, 0], ['platform_revenue', 0, $p->amount - $gst], ['gst_payable', 0, $gst]], $p, 'event ticket '.$t->public_id);
        \App\Http\Controllers\Shared\EventController::confirm($t);
    }

    private function topupPaid(Wallet $w, Payment $p): void
    {
        $owner = $w->owner;
        if ($owner instanceof \App\Models\Influencer) {
            // Creator paying offline-booking commission dues.
            app(Ledger::class)->post([['gateway_clearing', $p->amount, 0], ['platform_revenue', 0, $p->amount]], $p, 'commission dues');
            $owner->forceFill(['commission_due' => max(0, (int) $owner->commission_due - $p->amount)])->save();

            return;
        }
        app(Ledger::class)->post([['gateway_clearing', $p->amount, 0], ['brand_wallet', 0, $p->amount]], $p, 'wallet top-up');
        app(Wallets::class)->credit($w->owner, $p->amount, 'topup', $p);
    }

    private function sponsoredPaid(SponsoredPostOrder $o, Payment $p, string $source): void
    {
        app(Ledger::class)->post([[$source, $p->amount, 0], ['content_revenue', 0, $p->amount]], $p, 'sponsored post');
        $o->update(['status' => 'in_review', 'payment_id' => $p->id]);
    }

    public function refund(Payment $p, int $amount, string $reason, ?object $admin = null): Refund
    {
        $amount = min($amount, $p->amount);
        $ref = $p->gateway === 'wallet' ? 'wallet' : $this->gateways->driver($p->gateway)->refund($p, $amount, $reason);
        if ($p->gateway === 'wallet' || str_starts_with($ref, 'wallet-credit-')) {
            app(Wallets::class)->credit($p->payer, $amount, 'refund', $p);
        }
        $p->update(['status' => $amount >= $p->amount ? 'refunded' : 'partially_refunded']);

        return Refund::create(['payment_id' => $p->id, 'amount' => $amount, 'reason' => $reason, 'status' => str_starts_with($ref, 'manual-upi-') ? 'pending' : 'processed', 'gateway_refund_id' => $ref, 'approved_by' => $admin?->getKey(), 'processed_at' => now()]);
    }

    /** Safety net for UPI: re-check open payments so a missed webhook or a closed browser never loses a payment. */
    public function pollUpi(int $limit = 200): array
    {
        $paid = $closed = 0;
        $gw = app(UpiGateway::class);
        if (! $gw->configured()) {
            return [0, 0];
        }
        Payment::where('gateway', 'upigateway')->where('status', 'created')->whereNotNull('gateway_order_id')->where('created_at', '>', now()->subHours(48))->orderBy('id')->limit($limit)->get()
            ->each(function (Payment $p) use (&$paid, &$closed) {
                try {
                    $this->confirm($p, []) ? $paid++ : ($p->fresh()->status === 'failed' ? $closed++ : null);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('UPI status check failed for '.$p->public_id.': '.$e->getMessage());
                }
            });

        return [$paid, $closed];
    }
}
