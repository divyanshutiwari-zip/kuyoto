<?php

namespace App\Domain\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Local/testing gateway: no network, signature = HMAC with APP_KEY. Disabled in production. */
class FakeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function createOrder(Payment $payment, array $customer): array
    {
        $order = 'fake_order_'.Str::random(14);
        $payment->update(['gateway_order_id' => $order]);

        return ['driver' => 'fake', 'order_id' => $order, 'amount' => $payment->amount, 'signature' => $this->sign($order)];
    }

    public function verifyCheckout(Payment $payment, array $payload): ?string
    {
        return hash_equals($this->sign($payment->gateway_order_id), (string) ($payload['signature'] ?? '')) ? 'fake_pay_'.Str::random(12) : null;
    }

    public function parseWebhook(Request $request): ?array
    {
        $raw = $request->getContent();
        if (! hash_equals(hash_hmac('sha256', $raw, (string) config('app.key')), (string) $request->header('X-Fake-Signature'))) {
            return null;
        }
        $d = json_decode($raw, true) ?? [];

        return ['event_id' => $d['id'] ?? Str::uuid()->toString(), 'type' => $d['type'] ?? 'paid', 'order_id' => $d['order_id'] ?? null, 'payment_id' => $d['payment_id'] ?? null, 'amount' => (int) ($d['amount'] ?? 0)];
    }

    public function refund(Payment $payment, int $amount, string $reason): string
    {
        return 'fake_refund_'.Str::random(10);
    }

    public function sign(string $order): string
    {
        return hash_hmac('sha256', $order, (string) config('app.key'));
    }
}
