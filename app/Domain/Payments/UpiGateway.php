<?php

namespace App\Domain\Payments;

use App\Models\Payment;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Self-hosted "UPI Gateway" (github.com/mynkdev-21/upi-gateway) installed on the owner's own domain.
 * The payer is sent to its hosted pay page (QR + UPI apps); money lands directly in the owner's UPI/bank,
 * so no gateway commission. We learn about the payment three ways, all ending in the same idempotent settle:
 *   1. signed webhook (order.paid)   2. the payer coming back to our return URL   3. a scheduled status check.
 *
 * Address is set in Superadmin → Settings → Payments; the API key/secret and webhook secret live only in .env.
 * Refunds cannot be sent back through UPI by software, so a refund is credited to the payer's Kuyoto wallet
 * (or left for the owner to send by hand — see payments.upi_refund_mode).
 */
class UpiGateway implements PaymentGateway
{
    /** Status of the last order we looked up: pending | paid | expired | review | failed. */
    public ?string $lastStatus = null;

    public function name(): string
    {
        return 'upigateway';
    }

    public function base(): string
    {
        return rtrim((string) (setting('payments.upi_gateway_url') ?: config('services.upigateway.url')), '/');
    }

    public function configured(): bool
    {
        return $this->base() !== '' && config('services.upigateway.key') && config('services.upigateway.secret');
    }

    public function sandbox(): bool
    {
        return str_starts_with((string) config('services.upigateway.key'), 'test_');
    }

    private function http()
    {
        if (! $this->configured()) {
            throw new RuntimeException('UPI Gateway is not set up: add its address in Settings → Payments and UPI_GATEWAY_KEY / UPI_GATEWAY_SECRET in .env');
        }
        if (app()->isProduction() && ! str_starts_with($this->base(), 'https://')) {
            throw new RuntimeException('UPI Gateway address must start with https://');
        }

        return Http::withHeaders(['X-Api-Key' => config('services.upigateway.key'), 'X-Api-Secret' => config('services.upigateway.secret')])->timeout(15)->acceptJson()->asJson();
    }

    public function createOrder(Payment $payment, array $customer): array
    {
        $max = (int) setting('payments.upi_max_amount', 10000000);
        if ($payment->amount > $max) {
            throw new RuntimeException('UPI can take up to '.rupees($max).' in one payment. '.__('ui.payments.upi_too_big', ['max' => rupees($max)]));
        }
        $body = array_filter([
            'amount' => number_format($payment->amount / 100, 2, '.', ''),
            'client_order_id' => $payment->public_id,
            'customer_name' => Str::limit((string) ($customer['name'] ?? ''), 100, '') ?: null,
            'customer_email' => filter_var($customer['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null,
            'customer_mobile' => preg_replace('/\D/', '', (string) ($customer['phone'] ?? '')) ?: null,
            'note' => Str::limit(preg_replace('/[^A-Za-z0-9 ]/', '', config('app.name').' '.$payment->public_id), 50, ''),
        ]);
        $back = route('payments.return', $payment);
        $withBack = str_starts_with($back, 'https://') && setting('payments.upi_send_redirect', true) ? $body + ['redirect_url' => $back] : $body;
        try {
            $res = $this->http()->post($this->base().'/api/v1/orders', $withBack)->throw();
        } catch (RequestException $e) {
            // Our site is not yet in the gateway's "allowed redirect domains": still take the payment, just without auto-return.
            if ($e->response->status() !== 422 || ! isset($withBack['redirect_url']) || ! $e->response->json('errors.redirect_url')) {
                throw new RuntimeException('UPI Gateway refused the order: '.Str::limit((string) ($e->response->json('message') ?: $e->getMessage()), 160));
            }
            $res = $this->http()->post($this->base().'/api/v1/orders', $body)->throw();
        }
        $o = (array) $res->json('data');
        if (empty($o['order_id']) || empty($o['payment_url'])) {
            throw new RuntimeException('UPI Gateway sent an unexpected answer.');
        }
        $payment->update(['gateway_order_id' => $o['order_id'], 'method' => 'upi']);

        return ['driver' => 'upigateway', 'url' => $o['payment_url'], 'order_id' => $o['order_id'], 'upi_intent' => $o['upi_intent'] ?? null, 'expires_at' => $o['expires_at'] ?? null, 'test' => (bool) ($o['test'] ?? false)];
    }

    /** Never trusts the browser: asks the gateway server for the order and checks it is ours, paid, and for the right amount. */
    public function verifyCheckout(Payment $payment, array $payload): ?string
    {
        $this->lastStatus = null;
        if (! $payment->gateway_order_id) {
            return null;
        }
        $o = (array) $this->http()->get($this->base().'/api/v1/orders/'.rawurlencode($payment->gateway_order_id))->throw()->json('data');
        $this->lastStatus = (string) ($o['status'] ?? '');

        return $this->paidRef($payment, $o);
    }

    private function paidRef(Payment $payment, array $o): ?string
    {
        if (($o['status'] ?? '') !== 'paid' || ($o['client_order_id'] ?? null) !== $payment->public_id || (int) round(((float) ($o['amount'] ?? 0)) * 100) !== (int) $payment->amount) {
            return null;
        }
        if (app()->isProduction() && ! empty($o['test'])) {
            return null; // a sandbox order can never pay for something real
        }

        return (string) (($o['utr'] ?? null) ?: $o['order_id']);
    }

    /** Header: X-Signature: t=<unix>,v1=<hmac sha256 of "t.body">, valid for five minutes. */
    public function parseWebhook(Request $request): ?array
    {
        $secret = (string) config('services.upigateway.webhook_secret');
        if ($secret === '' || ! preg_match('/^t=(\d+),v1=([a-f0-9]{64})$/', (string) $request->header('X-Signature'), $m) || abs(time() - (int) $m[1]) > 300
            || ! hash_equals(hash_hmac('sha256', $m[1].'.'.$request->getContent(), $secret), $m[2])) {
            return null;
        }
        $d = $request->json()->all();
        $o = (array) ($d['data'] ?? []);
        if (empty($d['event_id']) || empty($o['order_id'])) {
            return null;
        }
        $type = match ($d['event'] ?? '') {
            'order.paid' => 'paid', 'order.expired', 'order.failed', 'order.timeout' => 'failed', default => 'info',
        };
        if ($type === 'paid') {
            $p = Payment::where('gateway', 'upigateway')->where('gateway_order_id', $o['order_id'])->first();
            if (! $p || ! $this->paidRef($p, $o)) {
                $type = 'info'; // wrong amount / not ours / sandbox in production: record it, settle nothing
            }
        }

        return ['event_id' => (string) $d['event_id'], 'type' => $type, 'order_id' => (string) $o['order_id'], 'payment_id' => (string) (($o['utr'] ?? null) ?: $o['order_id']), 'amount' => (int) round(((float) ($o['amount'] ?? 0)) * 100)];
    }

    public function refund(Payment $payment, int $amount, string $reason): string
    {
        return (setting('payments.upi_refund_mode', 'wallet') === 'wallet' ? 'wallet-credit-' : 'manual-upi-').$payment->public_id.'-'.time();
    }
}
