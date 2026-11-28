<?php

namespace App\Domain\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Cashfree PG (2023-08-01 API) + Easy Split vendors for settlement. */
class CashfreeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'cashfree';
    }

    private function base(): string
    {
        return config('services.cashfree.env') === 'production' ? 'https://api.cashfree.com/pg' : 'https://sandbox.cashfree.com/pg';
    }

    private function http()
    {
        if (! config('services.cashfree.app_id') || ! config('services.cashfree.secret')) {
            throw new RuntimeException('Cashfree keys missing in .env');
        }

        return Http::withHeaders(['x-client-id' => config('services.cashfree.app_id'), 'x-client-secret' => config('services.cashfree.secret'), 'x-api-version' => '2023-08-01'])->timeout(15)->acceptJson();
    }

    public function createOrder(Payment $payment, array $customer): array
    {
        $r = $this->http()->post($this->base().'/orders', [
            'order_id' => $payment->public_id, 'order_amount' => round($payment->amount / 100, 2), 'order_currency' => 'INR',
            'customer_details' => ['customer_id' => (string) ($customer['id'] ?? $payment->payer_id), 'customer_phone' => $customer['phone'] ?: '9999999999', 'customer_email' => $customer['email'] ?? null, 'customer_name' => $customer['name'] ?? null],
            'order_meta' => ['return_url' => route('payments.return', $payment).'?order_id={order_id}'],
        ])->throw()->json();
        $payment->update(['gateway_order_id' => $r['order_id']]);

        return ['driver' => 'cashfree', 'session' => $r['payment_session_id'], 'order_id' => $r['order_id'], 'mode' => config('services.cashfree.env') === 'production' ? 'production' : 'sandbox'];
    }

    public function verifyCheckout(Payment $payment, array $payload): ?string
    {
        // Cashfree: never trust the client — confirm order status server-side.
        $o = $this->http()->get($this->base().'/orders/'.$payment->gateway_order_id)->throw()->json();
        if (($o['order_status'] ?? '') !== 'PAID') {
            return null;
        }
        $p = $this->http()->get($this->base().'/orders/'.$payment->gateway_order_id.'/payments')->json();

        return (string) (collect($p)->firstWhere('payment_status', 'SUCCESS')['cf_payment_id'] ?? $payment->gateway_order_id);
    }

    public function parseWebhook(Request $request): ?array
    {
        $secret = (string) config('services.cashfree.webhook_secret') ?: (string) config('services.cashfree.secret');
        $sig = base64_encode(hash_hmac('sha256', $request->header('x-webhook-timestamp').$request->getContent(), $secret, true));
        if (! hash_equals($sig, (string) $request->header('x-webhook-signature'))) {
            return null;
        }
        $d = $request->json()->all();
        $type = match ($d['type'] ?? '') {
            'PAYMENT_SUCCESS_WEBHOOK' => 'paid', 'PAYMENT_FAILED_WEBHOOK' => 'failed', 'REFUND_STATUS_WEBHOOK' => 'refunded', default => null,
        };

        return $type ? ['event_id' => md5($request->header('x-webhook-timestamp').$request->getContent()), 'type' => $type,
            'order_id' => data_get($d, 'data.order.order_id'), 'payment_id' => (string) data_get($d, 'data.payment.cf_payment_id'), 'amount' => (int) round(((float) data_get($d, 'data.payment.payment_amount', 0)) * 100)] : null;
    }

    public function refund(Payment $payment, int $amount, string $reason): string
    {
        $id = 'rf_'.substr($payment->public_id, -10).'_'.time();
        $this->http()->post($this->base().'/orders/'.$payment->gateway_order_id.'/refunds', ['refund_amount' => round($amount / 100, 2), 'refund_id' => $id, 'refund_note' => $reason])->throw();

        return $id;
    }
}
