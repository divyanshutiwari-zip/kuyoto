<?php

namespace App\Domain\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Razorpay Orders + Checkout + Webhooks (+ Route transfers for split settlement). */
class RazorpayGateway implements PaymentGateway
{
    private const API = 'https://api.razorpay.com/v1';

    public function name(): string
    {
        return 'razorpay';
    }

    private function http()
    {
        $k = config('services.razorpay.key');
        $s = config('services.razorpay.secret');
        if (! $k || ! $s) {
            throw new RuntimeException('Razorpay keys missing in .env');
        }

        return Http::withBasicAuth($k, $s)->timeout(15)->acceptJson();
    }

    public function createOrder(Payment $payment, array $customer): array
    {
        $r = $this->http()->post(self::API.'/orders', ['amount' => $payment->amount, 'currency' => 'INR', 'receipt' => $payment->public_id,
            'notes' => ['payment' => $payment->public_id, 'type' => class_basename($payment->payable_type)]])->throw()->json();
        $payment->update(['gateway_order_id' => $r['id']]);

        return ['driver' => 'razorpay', 'key' => config('services.razorpay.key'), 'order_id' => $r['id'], 'amount' => $payment->amount, 'currency' => 'INR',
            'name' => (string) setting('site.name', 'Kuyoto'), 'prefill' => ['name' => $customer['name'] ?? '', 'email' => $customer['email'] ?? '', 'contact' => $customer['phone'] ?? '']];
    }

    public function verifyCheckout(Payment $payment, array $payload): ?string
    {
        $pid = (string) ($payload['razorpay_payment_id'] ?? '');
        $sig = hash_hmac('sha256', $payment->gateway_order_id.'|'.$pid, (string) config('services.razorpay.secret'));

        return $pid !== '' && hash_equals($sig, (string) ($payload['razorpay_signature'] ?? '')) ? $pid : null;
    }

    public function parseWebhook(Request $request): ?array
    {
        $secret = (string) config('services.razorpay.webhook_secret');
        if ($secret === '' || ! hash_equals(hash_hmac('sha256', $request->getContent(), $secret), (string) $request->header('X-Razorpay-Signature'))) {
            return null;
        }
        $d = $request->json()->all();
        $ent = data_get($d, 'payload.payment.entity', []);
        $type = match ($d['event'] ?? '') {
            'payment.captured', 'order.paid' => 'paid',
            'payment.failed' => 'failed',
            'refund.processed' => 'refunded',
            default => null,
        };

        return $type ? ['event_id' => (string) $request->header('X-Razorpay-Event-Id', md5($request->getContent())), 'type' => $type,
            'order_id' => $ent['order_id'] ?? data_get($d, 'payload.order.entity.id'), 'payment_id' => $ent['id'] ?? null, 'amount' => (int) ($ent['amount'] ?? 0)] : null;
    }

    public function refund(Payment $payment, int $amount, string $reason): string
    {
        return (string) $this->http()->post(self::API."/payments/{$payment->gateway_payment_id}/refund", ['amount' => $amount, 'notes' => ['reason' => $reason]])->throw()->json('id');
    }

    /** Route: move creator share to their linked account, held until release. */
    public function transfer(Payment $payment, string $linkedAccount, int $amount, bool $onHold = true): string
    {
        return (string) $this->http()->post(self::API."/payments/{$payment->gateway_payment_id}/transfers", ['transfers' => [[
            'account' => $linkedAccount, 'amount' => $amount, 'currency' => 'INR', 'on_hold' => $onHold ? 1 : 0,
        ]]])->throw()->json('items.0.id');
    }
}
